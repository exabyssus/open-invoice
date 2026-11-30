<?php

use App\Http\Controllers\AcceptInvitationController;
use App\Http\Controllers\AcceptInvitationRegisterController;
use App\Http\Controllers\ImpersonateController;
use App\Http\Controllers\McpAuthController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

// Download links of the old rekini system keep working on its address: /docs/<company folder>/<file>.pdf is one of the PDFs it issued
Route::get('/docs/{folder}/{file}', function (string $folder, string $file) {
    $path = "legacy-pdfs/$folder/$file";

    abort_unless(
        str_ends_with(strtolower($file), '.pdf')
            && ! in_array($folder, ['.', '..'], true)
            && ! in_array($file, ['.', '..'], true)
            && ! str_contains($folder.$file, "\0")
            && ! str_contains($folder.$file, '\\')
            && Storage::disk('private')->exists($path),
        404,
    );

    return Storage::disk('private')->response($path, null, ['Content-Type' => 'application/pdf'], 'inline');
});

// the first address of this app redirects to the main one (APP_URL), same path
Route::domain('manirekini.agw.lv')->get('/{any?}', fn (Request $request) => redirect(rtrim(config('app.url'), '/').$request->getRequestUri()))->where('any', '.*');

Route::get('/', function () {
    return redirect(\Filament\Facades\Filament::getUrl());
});

Route::get('/panel/invitation/{token}/accept', AcceptInvitationController::class)
    ->name('invitation.accept');

Route::get('/panel/invitation/{token}/register', [AcceptInvitationRegisterController::class, 'show'])
    ->name('invitation.register');

Route::post('/panel/invitation/{token}/register', [AcceptInvitationRegisterController::class, 'store']);

Route::middleware('auth')->group(function () {
    Route::get('/impersonate/{user}', [ImpersonateController::class, 'start'])->name('impersonate.start');
    Route::get('/impersonate-stop', [ImpersonateController::class, 'stop'])->name('impersonate.stop');

    // browser side of the MCP client login (routes/ai.php)
    Route::get('/mcp/authorize/{code}', [McpAuthController::class, 'show'])->name('mcp.authorize');
    Route::post('/mcp/authorize/{code}', [McpAuthController::class, 'decide'])->middleware('throttle:10,1');
});
