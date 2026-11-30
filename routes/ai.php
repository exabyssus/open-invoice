<?php

use App\Http\Controllers\McpAuthController;
use App\Mcp\InvoiceServer;
use Illuminate\Support\Facades\Route;
use Laravel\Mcp\Facades\Mcp;

// Bearer token from the browser flow below or `php artisan mcp:token <email>` (Sanctum personal access token)
Mcp::web('/mcp', InvoiceServer::class)->middleware(['auth:sanctum', 'throttle:60,1']);

// CLI side of the browser login (no session, no CSRF); the approval page is in routes/web.php
Route::middleware('throttle:30,1')->group(function () {
    Route::post('/mcp/auth', [McpAuthController::class, 'start']);
    Route::get('/mcp/auth/{device}', [McpAuthController::class, 'poll'])->name('mcp.auth.poll');
});
