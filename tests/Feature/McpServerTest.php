<?php

use App\Mcp\InvoiceServer;
use App\Mcp\Tools\CreateInvoiceTool;
use App\Mcp\Tools\ListClientsTool;
use App\Models\Client;
use App\Models\Company;
use App\Models\Invoice;
use App\Models\User;
use Carbon\Carbon;
use Filament\Facades\Filament;

beforeEach(function () {
    $this->company->update(['number_style' => 'NUMBER_STYLE_ALL_TIME', 'number_prefix' => 'R-', 'number_suffix' => '', 'vat_number' => 'LV123']);
    $this->client = Client::factory()->create(['company_id' => $this->company->id, 'title' => 'Acme']);
    $this->other = Client::factory()->create(['company_id' => Company::factory()->create()->id, 'title' => 'Foreign']);
    Carbon::setTestNow('2026-11-30 10:00:00');
    auth()->logout();
    Filament::setTenant(null, true); // MCP requests have no panel tenant
});

afterEach(fn () => Carbon::setTestNow());

it('lists only clients of the user\'s companies', function () {
    InvoiceServer::actingAs($this->user)->tool(ListClientsTool::class)
        ->assertOk()
        ->assertSee('Acme')
        ->assertDontSee('Foreign');
});

it('creates an invoice with the company number and VAT', function () {
    InvoiceServer::actingAs($this->user)->tool(CreateInvoiceTool::class, [
        'client_id' => $this->client->id,
        'due_date' => '2026-12-14',
        'lines' => [
            ['title' => 'Development', 'quantity' => 1.5, 'price' => 100],
            ['title' => 'Hosting', 'quantity' => 1, 'price' => 20.5, 'unit' => 'MONTH', 'vat' => '0'],
        ],
    ])->assertOk()->assertSee(['R-1', '/edit']);

    $invoice = Invoice::withoutGlobalScopes()->with('lines')->sole();
    expect($invoice->company_id)->toBe($this->company->id)
        ->and($invoice->created_by)->toBe($this->user->id)
        ->and($invoice->date->toDateString())->toBe('2026-11-30')
        ->and($invoice->due_date->toDateString())->toBe('2026-12-14')
        ->and($invoice->is_paid)->toBeFalse()
        ->and($invoice->sent_at)->toBeNull()
        ->and($invoice->lines->pluck('price')->all())->toBe([10000, 2050])
        ->and($invoice->lines->pluck('vat')->all())->toBe([21, 0])
        ->and($invoice->lines->pluck('unit')->all())->toBe(['SERVICE', 'MONTH'])
        ->and($invoice->getTotalWithVatAndTax()->getAmount())->toBe('20200'); // 150 + 31.50 VAT + 20.50
});

it('refuses a client of another company', function () {
    InvoiceServer::actingAs($this->user)->tool(CreateInvoiceTool::class, [
        'client_id' => $this->other->id,
        'lines' => [['title' => 'X', 'quantity' => 1, 'price' => 1]],
    ])->assertHasErrors();

    expect(Invoice::withoutGlobalScopes()->count())->toBe(0);
});

it('needs a number when the company types them by hand', function () {
    $this->company->update(['number_style' => 'NUMBER_STYLE_NONE']);

    InvoiceServer::actingAs($this->user)->tool(CreateInvoiceTool::class, [
        'client_id' => $this->client->id,
        'lines' => [['title' => 'X', 'quantity' => 1, 'price' => 1]],
    ])->assertHasErrors();

    InvoiceServer::actingAs($this->user)->tool(CreateInvoiceTool::class, [
        'client_id' => $this->client->id,
        'invoice_number' => 'AGW-77',
        'lines' => [['title' => 'X', 'quantity' => 1, 'price' => 1]],
    ])->assertOk();

    expect(Invoice::withoutGlobalScopes()->sole()->invoice_number)->toBe('AGW-77');
});

it('rejects requests without a valid token', function () {
    auth()->forgetGuards();
    $call = ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list'];

    $this->postJson('/mcp', $call)->assertUnauthorized();

    $token = User::find($this->user->id)->createToken('mcp')->plainTextToken;
    $this->withToken($token)->postJson('/mcp', $call)->assertOk()->assertSee('create_invoice');
});
