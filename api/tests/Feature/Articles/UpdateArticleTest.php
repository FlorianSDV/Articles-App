<?php

use App\Models\Article;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

test('returns 401 when no session is present', function () {
    $owner = User::factory()->create();

    $article = Article::factory()->for($owner)->create([
        'title' => 'On computation',
        'content' => 'The analytical engine weaves algebraic patterns.',
    ]);

    startFrontendSession()
        ->putJson('/api/articles/'.$article->id, [
            'title' => 'On the difference engine',
            'content' => 'A machine for calculating tables.',
        ])
        ->assertUnauthorized()
        ->assertJsonPath('message', 'Unauthenticated.');

    $article->refresh();

    expect($article->title)->toBe('On computation')
        ->and($article->content)->toBe('The analytical engine weaves algebraic patterns.')
        ->and($article->user_id)->toBe($owner->id);
});

test('updates an article for its owner', function () {
    $owner = User::factory()->create([
        'name' => 'Ada Lovelace',
        'email' => 'ada@example.com',
    ]);

    $other = User::factory()->create();

    $article = Article::factory()->for($owner)->create([
        'title' => 'On computation',
        'content' => 'The analytical engine weaves algebraic patterns.',
    ]);

    $login = startFrontendSession()->postJson('/api/login', [
        'email' => 'ada@example.com',
        'password' => 'password',
    ]);

    $login->assertOk();

    $response = carrySessionCookies($login)->putJson('/api/articles/'.$article->id, [
        'title' => 'On the difference engine',
        'content' => 'A machine for calculating tables.',
        'user_id' => $other->id,
    ]);

    $response->assertOk();
    $response->assertJsonPath('id', $article->id);
    $response->assertJsonPath('title', 'On the difference engine');
    $response->assertJsonPath('content', 'A machine for calculating tables.');
    $response->assertJsonPath('user_id', $owner->id);
    $response->assertJsonPath('user.id', $owner->id);
    $response->assertJsonPath('user.name', 'Ada Lovelace');
    $response->assertJsonMissingPath('user.email');

    $article->refresh();

    expect($article->title)->toBe('On the difference engine')
        ->and($article->content)->toBe('A machine for calculating tables.')
        ->and($article->user_id)->toBe($owner->id);
});

test('returns 403 when another user updates the article', function () {
    $owner = User::factory()->create();

    User::factory()->create([
        'email' => 'charles@example.com',
    ]);

    $article = Article::factory()->for($owner)->create([
        'title' => 'On computation',
        'content' => 'The analytical engine weaves algebraic patterns.',
    ]);

    $login = startFrontendSession()->postJson('/api/login', [
        'email' => 'charles@example.com',
        'password' => 'password',
    ]);

    $login->assertOk();

    carrySessionCookies($login)
        ->putJson('/api/articles/'.$article->id, [
            'title' => 'On the difference engine',
            'content' => 'A machine for calculating tables.',
        ])
        ->assertForbidden();

    $article->refresh();

    expect($article->title)->toBe('On computation')
        ->and($article->content)->toBe('The analytical engine weaves algebraic patterns.')
        ->and($article->user_id)->toBe($owner->id);
});

test('returns 422 when the payload is empty', function () {
    $owner = User::factory()->create([
        'email' => 'ada@example.com',
    ]);

    $article = Article::factory()->for($owner)->create([
        'title' => 'On computation',
        'content' => 'The analytical engine weaves algebraic patterns.',
    ]);

    $login = startFrontendSession()->postJson('/api/login', [
        'email' => 'ada@example.com',
        'password' => 'password',
    ]);

    $login->assertOk();

    carrySessionCookies($login)
        ->putJson('/api/articles/'.$article->id, [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors([
            'title' => 'The title field is required.',
            'content' => 'The content field is required.',
        ]);

    $article->refresh();

    expect($article->title)->toBe('On computation')
        ->and($article->content)->toBe('The analytical engine weaves algebraic patterns.')
        ->and($article->user_id)->toBe($owner->id);
});

test('returns 422 when the title is longer than 255 characters', function () {
    $owner = User::factory()->create([
        'email' => 'ada@example.com',
    ]);

    $article = Article::factory()->for($owner)->create([
        'title' => 'On computation',
        'content' => 'The analytical engine weaves algebraic patterns.',
    ]);

    $login = startFrontendSession()->postJson('/api/login', [
        'email' => 'ada@example.com',
        'password' => 'password',
    ]);

    $login->assertOk();

    carrySessionCookies($login)
        ->putJson('/api/articles/'.$article->id, [
            'title' => str_repeat('a', 256),
            'content' => 'The analytical engine weaves algebraic patterns.',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors([
            'title' => 'The title field must not be greater than 255 characters.',
        ]);

    $article->refresh();

    expect($article->title)->toBe('On computation')
        ->and($article->content)->toBe('The analytical engine weaves algebraic patterns.')
        ->and($article->user_id)->toBe($owner->id);
});

test('returns 422 when the content is longer than 65535 characters', function () {
    $owner = User::factory()->create([
        'email' => 'ada@example.com',
    ]);

    $article = Article::factory()->for($owner)->create([
        'title' => 'On computation',
        'content' => 'The analytical engine weaves algebraic patterns.',
    ]);

    $login = startFrontendSession()->postJson('/api/login', [
        'email' => 'ada@example.com',
        'password' => 'password',
    ]);

    $login->assertOk();

    carrySessionCookies($login)
        ->putJson('/api/articles/'.$article->id, [
            'title' => 'On computation',
            'content' => str_repeat('a', 65536),
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors([
            'content' => 'The content field must not be greater than 65535 characters.',
        ]);

    $article->refresh();

    expect($article->title)->toBe('On computation')
        ->and($article->content)->toBe('The analytical engine weaves algebraic patterns.')
        ->and($article->user_id)->toBe($owner->id);
});

test('returns 404 when the article does not exist', function () {
    $owner = User::factory()->create([
        'email' => 'ada@example.com',
    ]);

    $article = Article::factory()->for($owner)->create();

    $login = startFrontendSession()->postJson('/api/login', [
        'email' => 'ada@example.com',
        'password' => 'password',
    ]);

    $login->assertOk();

    carrySessionCookies($login)
        ->putJson('/api/articles/'.($article->id + 1), [
            'title' => 'On the difference engine',
            'content' => 'A machine for calculating tables.',
        ])
        ->assertNotFound();

    $this->assertModelExists($article);
});
