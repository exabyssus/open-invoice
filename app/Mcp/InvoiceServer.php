<?php

namespace App\Mcp;

use App\Mcp\Tools\CreateInvoiceTool;
use App\Mcp\Tools\ListClientsTool;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;

#[Name('Mani Rēķini')]
#[Version('1.0.0')]
#[Instructions('Creates invoices in Mani Rēķini (rekini.agw.lv) for the companies the token owner belongs to. Call list_clients first to find the client_id, then create_invoice. Invoices are created unpaid and are not sent; the result has a link to review and send it in the app.')]
class InvoiceServer extends Server
{
    protected array $tools = [
        ListClientsTool::class,
        CreateInvoiceTool::class,
    ];
}
