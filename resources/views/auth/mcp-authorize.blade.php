<!DOCTYPE html>
<html lang="lv">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Authorize MCP client</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: system-ui, -apple-system, sans-serif; background: #f3f4f6; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 16px; }
        .card { background: white; border-radius: 12px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); padding: 2rem; width: 100%; max-width: 420px; }
        h1 { font-size: 1.25rem; font-weight: 600; margin-bottom: 0.5rem; }
        p { color: #374151; margin-bottom: 1rem; font-size: 0.9rem; }
        .subtitle { color: #6b7280; }
        .code { font: 600 1.5rem ui-monospace, monospace; letter-spacing: 0.15em; text-align: center; background: #f9fafb; border-radius: 8px; padding: 0.75rem; margin-bottom: 1rem; }
        .actions { display: flex; gap: 0.5rem; }
        button { flex: 1; padding: 0.625rem; border: none; border-radius: 8px; font-size: 0.875rem; font-weight: 500; cursor: pointer; background: #06b6d4; color: white; }
        button:hover { background: #0891b2; }
        button.deny { background: #e5e7eb; color: #374151; }
        button.deny:hover { background: #d1d5db; }
    </style>
</head>
<body>
    <div class="card">
        @isset($done)
            <h1>MCP client</h1>
            <p>{{ $done }}</p>
        @else
            <h1>Authorize MCP client</h1>
            <p class="subtitle">A client asked for access to Mani Rēķini as {{ auth()->user()->email }}: it can list your clients and create invoices in all your companies for {{ \App\Http\Controllers\McpAuthController::TOKEN_DAYS }} days.</p>
            <div class="code">{{ $code }}</div>
            <p>Approve only if you started this in your terminal and it shows the same code. Request from {{ $ip }}.</p>
            <form method="POST" action="{{ route('mcp.authorize', $code) }}" class="actions">
                @csrf
                <button type="submit" name="approve" value="0" class="deny">Deny</button>
                <button type="submit" name="approve" value="1">Approve</button>
            </form>
        @endisset
    </div>
</body>
</html>
