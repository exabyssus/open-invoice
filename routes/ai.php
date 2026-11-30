<?php

use App\Mcp\InvoiceServer;
use Laravel\Mcp\Facades\Mcp;

// Bearer token from `php artisan mcp:token <email>` (Sanctum personal access token)
Mcp::web('/mcp', InvoiceServer::class)->middleware(['auth:sanctum', 'throttle:60,1']);
