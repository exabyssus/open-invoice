<?php

namespace App\Mcp\Tools;

use App\Filament\Resources\InvoiceResource;
use App\Models\Client;
use App\Models\Invoice;
use App\Services\GenerateInvoiceNumber;
use App\Support\Money;
use App\Units;
use App\Vat;
use Carbon\Carbon;
use Filament\Facades\Filament;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;

#[Name('create_invoice')]
#[Description('Creates an unpaid invoice for a client (find client_id with list_clients). The number comes from the company\'s numbering unless given. Prices are in EUR without VAT. The invoice is not sent.')]
class CreateInvoiceTool extends Tool
{
    public function handle(Request $request): Response|ResponseFactory
    {
        $units = array_map(fn (Units $u) => $u->name, Units::cases());
        $data = $request->validate([
            'client_id' => ['required', 'integer'],
            'invoice_number' => ['nullable', 'string', 'max:255'],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'due_date' => ['nullable', 'date_format:Y-m-d'],
            'comment' => ['nullable', 'string', 'max:5000'],
            'lines' => ['required', 'array', 'min:1', 'max:100'],
            'lines.*.title' => ['required', 'string', 'max:255'],
            'lines.*.quantity' => ['required', 'numeric', 'gt:0'],
            'lines.*.price' => ['required', 'numeric'],
            'lines.*.unit' => ['nullable', Rule::in($units)],
            'lines.*.vat' => ['nullable', Rule::in(array_column(Vat::cases(), 'value'))],
        ]);

        $client = Client::withoutGlobalScope('team')->with('company')->find($data['client_id']);
        if (! $client || ! $request->user()->canAccessTenant($client->company)) {
            return Response::error("Client {$data['client_id']} not found. Use list_clients.");
        }
        $company = $client->company;
        $date = Carbon::parse($data['date'] ?? 'today');
        if (isset($data['due_date']) && Carbon::parse($data['due_date'])->lt($date)) {
            return Response::error('due_date is before date.');
        }

        $before = Filament::getTenant();
        Filament::setTenant($company, isQuiet: true); // the invoice number count and model scopes need the tenant

        try {
            $number = ($data['invoice_number'] ?? null) ?: (new GenerateInvoiceNumber)($company, $client);
            if ($number === '') {
                return Response::error("$company->title types invoice numbers by hand: pass invoice_number.");
            }

            $invoice = DB::transaction(function () use ($data, $client, $company, $date, $number, $request) {
                $invoice = new Invoice([
                    'invoice_number' => $number,
                    'client_id' => $client->id,
                    'date' => $date,
                    'due_date' => isset($data['due_date']) ? Carbon::parse($data['due_date']) : null,
                    'is_advance' => false,
                    'is_paid' => false,
                    'dept_amount' => 0,
                    'comment' => $data['comment'] ?? '',
                    'currency' => 'EUR',
                    'language' => 'lv',
                ]);
                $invoice->forceFill(['company_id' => $company->id, 'created_by' => $request->user()->id])->save();
                $invoice->lines()->createMany(array_map(fn (array $line) => [
                    'title' => $line['title'],
                    'quantity' => (float) $line['quantity'],
                    'price' => (int) round((float) $line['price'] * 100),
                    'unit' => $line['unit'] ?? Units::SERVICE->name,
                    // same as the form: no VAT field when the company has no VAT number
                    'vat' => $company->vat_number !== null ? (int) ($line['vat'] ?? Vat::VAT_21->value) : null,
                ], $data['lines']));

                return $invoice;
            });

            return Response::structured([
                'invoice_id' => $invoice->id,
                'invoice_number' => $invoice->invoice_number,
                'company' => $company->title,
                'client' => $client->title,
                'date' => $invoice->date->toDateString(),
                'due_date' => $invoice->due_date?->toDateString(),
                'total_without_vat' => Money::defaultFormat($invoice->getTotal()),
                'vat' => Money::defaultFormat($invoice->getTotalVAT()),
                'total' => Money::defaultFormat($invoice->getTotalWithVatAndTax()),
                'url' => InvoiceResource::getUrl('edit', ['record' => $invoice], tenant: $company),
            ]);
        } finally {
            Filament::setTenant($before, isQuiet: true);
        }
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'client_id' => $schema->integer()->description('From list_clients')->required(),
            'invoice_number' => $schema->string()->description('Leave out to use the company\'s numbering'),
            'date' => $schema->string()->description('YYYY-MM-DD, default today'),
            'due_date' => $schema->string()->description('YYYY-MM-DD, optional'),
            'comment' => $schema->string()->description('Shown on the invoice'),
            'lines' => $schema->array()->min(1)->items($schema->object([
                'title' => $schema->string()->required(),
                'quantity' => $schema->number()->required(),
                'price' => $schema->number()->description('Unit price in EUR without VAT, e.g. 120.50')->required(),
                'unit' => $schema->string()->enum(array_map(fn (Units $u) => $u->name, Units::cases()))->description('Default SERVICE'),
                'vat' => $schema->string()->enum(array_column(Vat::cases(), 'value'))->description('VAT %, default 21; ignored when the company has no VAT number'),
            ]))->required(),
        ];
    }
}
