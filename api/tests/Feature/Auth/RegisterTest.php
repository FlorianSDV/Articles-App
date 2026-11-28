<?php

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(LazilyRefreshDatabase::class);

test('creates a user and starts a session', function () {
    $response = startFrontendSession()->postJson('/api/register', [
        'name' => 'Ada Lovelace',
        'email' => 'ada@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $response->assertCreated();
    $response->assertCookie(config('session.cookie'));
    $response->assertJsonPath('user.name', 'Ada Lovelace');
    $response->assertJsonPath('user.email', 'ada@example.com');
    $response->assertJsonMissingPath('token');
    $response->assertJsonMissingPath('user.password');

    $user = User::query()->where('email', 'ada@example.com')->first();

    $this->assertModelExists($user);
    expect($user->name)->toBe('Ada Lovelace');
    expect($user->email_verified_at)->toBeNull();
    expect(Hash::check('password', $user->password))->toBeTrue();

    carrySessionCookies($response)
        ->getJson('/api/health/authenticated')
        ->assertOk()
        ->assertExactJson(['status' => 'ok']);
});

test('returns 422 when the payload is empty', function () {
    startFrontendSession()
        ->postJson('/api/register', [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors([
            'name' => 'The name field is required.',
            'email' => 'The email field is required.',
            'password' => 'The password field is required.',
        ]);
});

test('returns 422 when the email is invalid', function () {
    startFrontendSession()
        ->postJson('/api/register', [
            'name' => 'Ada Lovelace',
            'email' => 'not-an-email',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors([
            'email' => 'The email field must be a valid email address.',
        ]);
});

test('returns 422 when the password is shorter than 8 characters', function () {
    startFrontendSession()
        ->postJson('/api/register', [
            'name' => 'Ada Lovelace',
            'email' => 'ada@example.com',
            'password' => 'short',
            'password_confirmation' => 'short',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors([
            'password' => 'The password field must be at least 8 characters.',
        ]);
});

test('returns 422 when the password confirmation does not match', function () {
    startFrontendSession()
        ->postJson('/api/register', [
            'name' => 'Ada Lovelace',
            'email' => 'ada@example.com',
            'password' => 'password',
            'password_confirmation' => 'different',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors([
            'password' => 'The password field confirmation does not match.',
        ]);
});

test('returns 422 when the email is already taken', function () {
    User::factory()->create([
        'email' => 'ada@example.com',
    ]);

    startFrontendSession()
        ->postJson('/api/register', [
            'name' => 'Ada Lovelace',
            'email' => 'ada@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors([
            'email' => 'The email has already been taken.',
        ]);
});

test('ignores email verified at on the payload', function () {
    startFrontendSession()
        ->postJson('/api/register', [
            'name' => 'Ada Lovelace',
            'email' => 'ada@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'email_verified_at' => now()->toIso8601String(),
        ])
        ->assertCreated();

    expect(User::query()->where('email', 'ada@example.com')->first()->email_verified_at)->toBeNull();
});

test('returns 403 when a session is present', function () {
    $registered = startFrontendSession()->postJson('/api/register', [
        'name' => 'Ada Lovelace',
        'email' => 'ada@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $registered->assertCreated();

    carrySessionCookies($registered)
        ->postJson('/api/register', [
            'name' => 'Grace Hopper',
            'email' => 'grace@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])
        ->assertForbidden()
        ->assertJsonPath('message', 'Already authenticated.');

    $this->assertDatabaseMissing('users', [
        'email' => 'grace@example.com',
    ]);
});
