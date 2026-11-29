<?php

use App\Models\Article;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

test('returns 401 when no session is present', function () {
    startFrontendSession()
        ->postJson('/api/articles', [
            'title' => 'On computation',
            'content' => 'The analytical engine weaves algebraic patterns.',
        ])
        ->assertUnauthorized()
        ->assertJsonPath('message', 'Unauthenticated.');

    expect(Article::query()->count())->toBe(0);
});

test('creates an article for the authenticated user', function () {
    $user = User::factory()->create([
        'name' => 'Ada Lovelace',
        'email' => 'ada@example.com',
    ]);

    $other = User::factory()->create();

    $login = startFrontendSession()->postJson('/api/login', [
        'email' => 'ada@example.com',
        'password' => 'password',
    ]);

    $login->assertOk();

    $response = carrySessionCookies($login)->postJson('/api/articles', [
        'title' => 'On computation',
        'content' => 'The analytical engine weaves algebraic patterns.',
        'user_id' => $other->id,
    ]);

    $response->assertCreated();
    $response->assertJsonPath('title', 'On computation');
    $response->assertJsonPath('content', 'The analytical engine weaves algebraic patterns.');
    $response->assertJsonPath('user_id', $user->id);
    $response->assertJsonPath('user.id', $user->id);
    $response->assertJsonPath('user.name', 'Ada Lovelace');
    $response->assertJsonMissingPath('user.email');

    $article = Article::query()->where('title', 'On computation')->first();

    $this->assertModelExists($article);
    expect($article->content)->toBe('The analytical engine weaves algebraic patterns.')
        ->and($article->user_id)->toBe($user->id);
});

test('returns 422 when the payload is empty', function () {
    User::factory()->create([
        'email' => 'ada@example.com',
    ]);

    $login = startFrontendSession()->postJson('/api/login', [
        'email' => 'ada@example.com',
        'password' => 'password',
    ]);

    $login->assertOk();

    carrySessionCookies($login)
        ->postJson('/api/articles', [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors([
            'title' => 'The title field is required.',
            'content' => 'The content field is required.',
        ]);

    expect(Article::query()->count())->toBe(0);
});

test('returns 422 when the title is longer than 255 characters', function () {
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
            'title' => str_repeat('a', 256),
            'content' => 'The analytical engine weaves algebraic patterns.',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors([
            'title' => 'The title field must not be greater than 255 characters.',
        ]);

    expect(Article::query()->count())->toBe(0);
});

test('returns 422 when the content is longer than 65535 characters', function () {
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
            'content' => str_repeat('a', 65536),
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors([
            'content' => 'The content field must not be greater than 65535 characters.',
        ]);

    expect(Article::query()->count())->toBe(0);
});

test('returns and stores sanitized html', function () {
    $body = '<p>Hello</p><script>alert(1)</script><a href="javascript:alert(1)" onclick="alert(1)">click</a><a href="https://example.com">site</a>';
    $safe = '<p>Hello</p><a rel="noopener noreferrer">click</a><a href="https://example.com" rel="noopener noreferrer">site</a>';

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
        ->assertJsonPath('content', $safe);

    expect(Article::query()->where('title', 'On computation')->value('content'))->toBe($safe);
});

test('returns 422 when the content has no visible text', function () {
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
            'content' => '<p></p>',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors([
            'content' => 'The content field is required.',
        ]);

    expect(Article::query()->count())->toBe(0);
});
