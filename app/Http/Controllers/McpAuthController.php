<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Device-style login for MCP clients: the CLI starts a request and gets a browser link,
 * the user approves it while logged in, the CLI polls and receives a 7-day token once.
 * The browser link has only the user code; the token is fetched with the device code, which never leaves the CLI.
 */
class McpAuthController extends Controller
{
    public const TOKEN_DAYS = 7;

    private const TTL = 600; // seconds a request waits for approval

    public function start(Request $request): JsonResponse
    {
        $device = Str::random(40);
        $code = strtoupper(Str::random(8));

        Cache::put("mcp-auth:$device", ['code' => $code, 'ip' => $request->ip(), 'status' => 'pending'], self::TTL);
        Cache::put("mcp-auth-code:$code", $device, self::TTL);

        return response()->json([
            'verification_url' => route('mcp.authorize', $code),
            'user_code' => $code,
            'poll_url' => route('mcp.auth.poll', $device),
            'expires_in' => self::TTL,
            'message' => "Open verification_url, check that it shows $code, approve, then poll poll_url for the token.",
        ]);
    }

    public function poll(string $device): JsonResponse
    {
        $auth = Cache::get("mcp-auth:$device");

        return match ($auth['status'] ?? null) {
            null => response()->json(['error' => 'expired'], 404),
            'pending' => response()->json(['status' => 'pending'], 202),
            'denied' => tap(response()->json(['error' => 'denied'], 403), fn () => Cache::forget("mcp-auth:$device")),
            // handed out once
            'approved' => tap(response()->json(['token' => $auth['token'], 'expires_at' => $auth['expires_at']]), fn () => Cache::forget("mcp-auth:$device")),
        };
    }

    public function show(string $code)
    {
        $device = Cache::get("mcp-auth-code:$code");
        abort_unless($device && ($auth = Cache::get("mcp-auth:$device")), 404);

        return view('auth.mcp-authorize', ['code' => $code, 'ip' => $auth['ip']]);
    }

    public function decide(Request $request, string $code)
    {
        $device = Cache::pull("mcp-auth-code:$code"); // one decision per code
        abort_unless($device && ($auth = Cache::get("mcp-auth:$device")), 404);

        if (! $request->boolean('approve')) {
            Cache::put("mcp-auth:$device", ['status' => 'denied'] + $auth, self::TTL);

            return view('auth.mcp-authorize', ['done' => 'Denied. No token was created.']);
        }

        $expires = now()->addDays(self::TOKEN_DAYS);
        $token = $request->user()->createToken("mcp (browser, {$auth['ip']})", ['*'], $expires)->plainTextToken;
        Cache::put("mcp-auth:$device", ['status' => 'approved', 'token' => $token, 'expires_at' => $expires->toIso8601String()] + $auth, self::TTL);

        return view('auth.mcp-authorize', ['done' => 'Approved. Go back to your terminal.']);
    }
}
