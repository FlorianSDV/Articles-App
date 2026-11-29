<?php

use App\Models\Article;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

test('returns and stores sanitized html from store and index', function () {
    $body = '<p>Hello <strong>world</strong></p><script>alert(1)</script><a href="javascript:alert(1)" onclick="alert(1)">click</a><a href="https://example.com">site</a>';
    $safe = '<p>Hello <strong>world</strong></p><a rel="noopener noreferrer">click</a><a href="https://example.com" rel="noopener noreferrer">site</a>';

    User::factory()->create([
        'email' => 'ada@example.com',
    ]);

    $login = startFrontendSession()->postJson('/api/login', [
        'email' => 'ada@example.com',
        'password' => 'password',
    ]);

    $login->assertOk();

    carrySessionCookies($login)
        ->postJson('/api/articles', [
            'title' => 'On computation',
            'content' => $body,
        ])
        ->assertCreated()
        ->assertJsonPath('title', 'On computation')
        ->assertJsonPath('content', $safe);

    $article = Article::query()->where('title', 'On computation')->first();

    expect($article->content)->toBe($safe);

    frontend()
        ->getJson('/api/articles')
        ->assertOk()
        ->assertJsonPath('0.id', $article->id)
        ->assertJsonPath('0.content', $safe);

    expect($article->fresh()->content)->toBe($safe);
});
