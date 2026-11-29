<?php

use App\Models\Article;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

test('returns every article for a guest', function () {
    $ada = User::factory()->create();
    $charles = User::factory()->create();

    $older = Article::factory()->for($ada)->create([
        'title' => 'On computation',
        'body' => 'The analytical engine weaves algebraic patterns.',
    ]);

    $newer = Article::factory()->for($charles)->create([
        'title' => 'On the difference engine',
        'body' => 'A machine for calculating tables.',
    ]);

    frontend()
        ->getJson('/api/articles')
        ->assertOk()
        ->assertJsonCount(2)
        ->assertJsonPath('0.id', $newer->id)
        ->assertJsonPath('0.title', 'On the difference engine')
        ->assertJsonPath('0.body', 'A machine for calculating tables.')
        ->assertJsonPath('0.user_id', $charles->id)
        ->assertJsonPath('1.id', $older->id)
        ->assertJsonPath('1.title', 'On computation')
        ->assertJsonPath('1.body', 'The analytical engine weaves algebraic patterns.')
        ->assertJsonPath('1.user_id', $ada->id);
});

test('returns every article for an authenticated user', function () {
    $ada = User::factory()->create([
        'email' => 'ada@example.com',
    ]);
    $charles = User::factory()->create();

    $older = Article::factory()->for($ada)->create([
        'title' => 'On computation',
        'body' => 'The analytical engine weaves algebraic patterns.',
    ]);

    $newer = Article::factory()->for($charles)->create([
        'title' => 'On the difference engine',
        'body' => 'A machine for calculating tables.',
    ]);

    $login = startFrontendSession()->postJson('/api/login', [
        'email' => 'ada@example.com',
        'password' => 'password',
    ]);

    $login->assertOk();

    carrySessionCookies($login)
        ->getJson('/api/articles')
        ->assertOk()
        ->assertJsonCount(2)
        ->assertJsonPath('0.id', $newer->id)
        ->assertJsonPath('0.title', 'On the difference engine')
        ->assertJsonPath('0.body', 'A machine for calculating tables.')
        ->assertJsonPath('0.user_id', $charles->id)
        ->assertJsonPath('1.id', $older->id)
        ->assertJsonPath('1.title', 'On computation')
        ->assertJsonPath('1.body', 'The analytical engine weaves algebraic patterns.')
        ->assertJsonPath('1.user_id', $ada->id);
});
