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
        ->deleteJson('/api/articles/'.$article->id)
        ->assertUnauthorized()
        ->assertJsonPath('message', 'Unauthenticated.');

    $this->assertModelExists($article);

    $article->refresh();

    expect($article->title)->toBe('On computation')
        ->and($article->content)->toBe('The analytical engine weaves algebraic patterns.')
        ->and($article->user_id)->toBe($owner->id);
});

test('deletes an article for its owner', function () {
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
        ->deleteJson('/api/articles/'.$article->id)
        ->assertNoContent();

    $this->assertModelMissing($article);
});

test('returns 403 when another user deletes the article', function () {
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
        ->deleteJson('/api/articles/'.$article->id)
        ->assertForbidden();

    $this->assertModelExists($article);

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
        ->deleteJson('/api/articles/'.($article->id + 1))
        ->assertNotFound();

    $this->assertModelExists($article);
});
