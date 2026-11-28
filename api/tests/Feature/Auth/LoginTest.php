<?php

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

test('starts a session for valid credentials', function () {
    User::factory()->create([
        'name' => 'Ada Lovelace',
        'email' => 'ada@example.com',
    ]);

    $response = startFrontendSession()->postJson('/api/login', [
        'email' => 'ada@example.com',
        'password' => 'password',
    ]);

    $response->assertOk();
    $response->assertCookie(config('session.cookie'));
    $response->assertJsonPath('user.name', 'Ada Lovelace');
    $response->assertJsonPath('user.email', 'ada@example.com');
    $response->assertJsonMissingPath('token');
    $response->assertJsonMissingPath('user.password');

    carrySessionCookies($response)
        ->getJson('/api/health/authenticated')
        ->assertOk()
        ->assertExactJson(['status' => 'ok']);
});

test('returns 419 when the CSRF token is missing', function () {
    // PreventRequestForgery skips CSRF checks while the app environment is testing.
    $this->app['env'] = 'local';

    frontend()
        ->postJson('/api/login', [
            'email' => 'ada@example.com',
            'password' => 'password',
        ])
        ->assertStatus(419)
        ->assertJsonPath('message', 'CSRF token mismatch.');
});

test('returns 422 when the payload is empty', function () {
    startFrontendSession()
        ->postJson('/api/login', [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors([
            'email' => 'The email field is required.',
            'password' => 'The password field is required.',
        ]);
});

test('returns 422 when the credentials are incorrect', function (string $email, string $password) {
    User::factory()->create([
        'email' => 'ada@example.com',
    ]);

    startFrontendSession()
        ->postJson('/api/login', [
            'email' => $email,
            'password' => $password,
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors([
            'email' => 'The provided credentials are incorrect.',
        ]);
})->with([
    'wrong password' => ['ada@example.com', 'wrong-password'],
    'unknown email' => ['missing@example.com', 'password'],
]);

test('returns 403 when a session is present', function () {
    User::factory()->create([
        'email' => 'ada@example.com',
    ]);

    $login = startFrontendSession()->postJson('/api/login', [
        'email' => 'ada@example.com',
        'password' => 'password',
    ]);

    $login->assertOk();

    carrySessionCookies($login)
        ->postJson('/api/login', [
            'email' => 'ada@example.com',
            'password' => 'password',
        ])
        ->assertForbidden()
        ->assertJsonPath('message', 'Already authenticated.');
});
