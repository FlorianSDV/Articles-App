<?php

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

describe('guest health', function () {
    test('returns ok', function () {
        frontend()
            ->getJson('/api/health')
            ->assertOk()
            ->assertExactJson(['status' => 'ok']);
    });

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
            ->getJson('/api/health')
            ->assertForbidden()
            ->assertJsonPath('message', 'Already authenticated.');
    });
});

describe('authenticated health', function () {
    test('returns ok when a session is present', function () {
        User::factory()->create([
            'email' => 'ada@example.com',
        ]);

        $login = startFrontendSession()->postJson('/api/login', [
            'email' => 'ada@example.com',
            'password' => 'password',
        ]);

        $login->assertOk();

        carrySessionCookies($login)
            ->getJson('/api/health/authenticated')
            ->assertOk()
            ->assertExactJson(['status' => 'ok']);
    });

    test('returns 401 when no session is present', function () {
        frontend()
            ->getJson('/api/health/authenticated')
            ->assertUnauthorized()
            ->assertJsonPath('message', 'Unauthenticated.');
    });

    test('returns 401 when the session cookie has no origin', function () {
        User::factory()->create([
            'email' => 'ada@example.com',
        ]);

        $login = startFrontendSession()->postJson('/api/login', [
            'email' => 'ada@example.com',
            'password' => 'password',
        ]);

        $login->assertOk();

        $sessionName = config('session.cookie');

        app('auth')->forgetGuards();
        session()->flush();

        test()
            ->withCredentials()
            ->withoutHeaders(['Origin', 'Referer', 'X-XSRF-TOKEN'])
            ->withCookie($sessionName, $login->getCookie($sessionName)->getValue())
            ->getJson('/api/health/authenticated')
            ->assertUnauthorized();
    });
});
