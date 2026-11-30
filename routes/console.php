<?php

use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// needs `php artisan schedule:run` every minute (Coolify scheduled task, infra/coolify/open-invoice.sh)
Schedule::command('invoices:run-schedules')->dailyAt('06:00')->withoutOverlapping();

// Bearer token for the MCP server at /mcp (routes/ai.php); acts as that user, in the companies they belong to
Artisan::command('mcp:token {email} {--name=mcp} {--days=7}', function (string $email) {
    $user = User::where('email', $email)->firstOrFail();
    $this->line($user->createToken($this->option('name'), ['*'], now()->addDays((int) $this->option('days')))->plainTextToken);
})->purpose('Create an MCP access token for a user (expires after --days)');

Schedule::command('sanctum:prune-expired --hours=24')->daily();
