<?php

namespace App\Mcp\Tools;

use App\Models\Client;
use Filament\Facades\Filament;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_clients')]
#[IsReadOnly]
#[Description('Lists the clients of every company you belong to, with the issuing company. Optional search filters by client name or code.')]
class ListClientsTool extends Tool
{
    public function handle(Request $request): ResponseFactory
    {
        $search = trim((string) $request->get('search', ''));
        $companyIds = $request->user()->getTenants(Filament::getDefaultPanel())->pluck('id');

        $clients = Client::withoutGlobalScope('team')
            ->with('company')
            ->whereIn('company_id', $companyIds)
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q->where('title', 'like', "%$search%")->orWhere('code', 'like', "%$search%")))
            ->orderBy('title')
            ->limit(100)
            ->get()
            ->map(fn (Client $c) => [
                'client_id' => $c->id,
                'title' => $c->title,
                'code' => $c->code,
                'email' => $c->email,
                'company_id' => $c->company_id,
                'company' => $c->company->title,
                'company_has_vat' => $c->company->vat_number !== null,
            ])->all();

        return Response::structured(['clients' => $clients]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'search' => $schema->string()->description('Part of the client name or code'),
        ];
    }
}
