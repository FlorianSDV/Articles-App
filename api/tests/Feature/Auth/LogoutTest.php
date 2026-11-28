<?php

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

test('invalidates the session', function () {
    User::factory()->create([
        'email' => 'ada@example.com',
    ]);

    $login = startFrontendSession()->postJson('/api/login', [
        'email' => 'ada@example.com',
        'password' => 'password',
    ]);

    $login->assertOk();

    $client = carrySessionCookies($login);

    $client->postJson('/api/logout')->assertNoContent();

    app('auth')->forgetGuards();

    $client->getJson('/api/health/authenticated')->assertUnauthorized();
});

test('returns 401 when no session is present', function () {
    startFrontendSession()
        ->postJson('/api/logout')
        ->assertUnauthorized()
        ->assertJsonPath('message', 'Unauthenticated.');
});
