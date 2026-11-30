<?php

use Carbon\Carbon;

$call = ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list'];

beforeEach(function () {
    Carbon::setTestNow('2026-11-30 10:00:00');
    auth()->logout();
});

afterEach(fn () => Carbon::setTestNow());

/** The CLI side: POST /mcp/auth, returns the JSON plus the device code from poll_url. */
function startMcpAuth($test): array
{
    $start = $test->postJson('/mcp/auth')->assertOk()->json();
    $start['poll'] = parse_url($start['poll_url'], PHP_URL_PATH);
    $start['authorize'] = parse_url($start['verification_url'], PHP_URL_PATH);

    return $start;
}

it('hands a 7-day token to the CLI once the user approves in the browser', function () use ($call) {
    $start = startMcpAuth($this);
    expect($start['authorize'])->toBe('/mcp/authorize/'.$start['user_code'])
        ->and($start['poll'])->not->toContain($start['user_code']);

    $this->getJson($start['poll'])->assertStatus(202)->assertJson(['status' => 'pending']);

    $this->get($start['authorize'])->assertRedirect(); // guest goes to the login first
    $this->actingAs($this->user)->get($start['authorize'])->assertOk()->assertSee($start['user_code']);
    $this->actingAs($this->user)->post($start['authorize'], ['approve' => '1'])->assertOk()->assertSee('Approved');

    $token = $this->getJson($start['poll'])->assertOk()->assertJson(['expires_at' => '2026-12-07T10:00:00+02:00'])->json('token');
    $this->getJson($start['poll'])->assertNotFound(); // only once

    auth()->forgetGuards();
    $this->withToken($token)->postJson('/mcp', $call)->assertOk()->assertSee('create_invoice');

    Carbon::setTestNow('2026-12-07 10:00:01');
    auth()->forgetGuards();
    $this->withToken($token)->postJson('/mcp', $call)->assertUnauthorized();
});

it('creates no token when the user denies', function () {
    $start = startMcpAuth($this);

    $this->actingAs($this->user)->post($start['authorize'], ['approve' => '0'])->assertOk()->assertSee('Denied');
    $this->actingAs($this->user)->post($start['authorize'], ['approve' => '1'])->assertNotFound(); // decided already

    $this->getJson($start['poll'])->assertForbidden();
    expect($this->user->tokens()->count())->toBe(0);
});

it('forgets requests nobody approved', function () {
    $start = startMcpAuth($this);
    Carbon::setTestNow('2026-11-30 10:10:01');

    $this->getJson($start['poll'])->assertNotFound();
    $this->actingAs($this->user)->get($start['authorize'])->assertNotFound();
});

it('makes 7-day tokens on the command line too', function () {
    $this->artisan('mcp:token', ['email' => $this->user->email])->assertSuccessful();

    expect($this->user->tokens()->sole()->expires_at->toDateTimeString())->toBe('2026-12-07 10:00:00');
});
