<?php

use App\Models\Article;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

test('returns every article for a guest', function () {
    $ada = User::factory()->create([
        'name' => 'Ada Lovelace',
    ]);
    $charles = User::factory()->create([
        'name' => 'Charles Babbage',
    ]);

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
        ->assertJsonPath('0.user.id', $charles->id)
        ->assertJsonPath('0.user.name', 'Charles Babbage')
        ->assertJsonMissingPath('0.user.email')
        ->assertJsonPath('1.id', $older->id)
        ->assertJsonPath('1.title', 'On computation')
        ->assertJsonPath('1.body', 'The analytical engine weaves algebraic patterns.')
        ->assertJsonPath('1.user_id', $ada->id)
        ->assertJsonPath('1.user.id', $ada->id)
        ->assertJsonPath('1.user.name', 'Ada Lovelace')
        ->assertJsonMissingPath('1.user.email');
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

test('returns articles whose title contains the search term', function () {
    $user = User::factory()->create();

    Article::factory()->for($user)->create([
        'title' => 'On computation',
        'body' => 'The analytical engine weaves algebraic patterns.',
    ]);

    $match = Article::factory()->for($user)->create([
        'title' => 'On the difference engine',
        'body' => 'A machine for calculating tables.',
    ]);

    frontend()
        ->getJson('/api/articles?search=difference')
        ->assertOk()
        ->assertJsonCount(1)
        ->assertJsonPath('0.id', $match->id)
        ->assertJsonPath('0.title', 'On the difference engine');
});

test('returns articles whose body contains the search term', function () {
    $user = User::factory()->create();

    $match = Article::factory()->for($user)->create([
        'title' => 'On computation',
        'body' => 'The analytical engine weaves algebraic patterns.',
    ]);

    Article::factory()->for($user)->create([
        'title' => 'On the difference engine',
        'body' => 'A machine for calculating tables.',
    ]);

    frontend()
        ->getJson('/api/articles?search=algebraic')
        ->assertOk()
        ->assertJsonCount(1)
        ->assertJsonPath('0.id', $match->id)
        ->assertJsonPath('0.body', 'The analytical engine weaves algebraic patterns.');
});

test('matches the search term regardless of case and keeps newest first', function () {
    $user = User::factory()->create();

    $older = Article::factory()->for($user)->create([
        'title' => 'On computation',
        'body' => 'The analytical engine weaves algebraic patterns.',
    ]);

    $newer = Article::factory()->for($user)->create([
        'title' => 'On the difference engine',
        'body' => 'A machine for calculating tables.',
    ]);

    frontend()
        ->getJson('/api/articles?search=ENGINE')
        ->assertOk()
        ->assertJsonCount(2)
        ->assertJsonPath('0.id', $newer->id)
        ->assertJsonPath('1.id', $older->id);
});

test('returns an empty list when nothing matches', function () {
    Article::factory()->for(User::factory())->create([
        'title' => 'On computation',
        'body' => 'The analytical engine weaves algebraic patterns.',
    ]);

    frontend()
        ->getJson('/api/articles?search=abacus')
        ->assertOk()
        ->assertExactJson([]);
});

test('returns every article when the search term is blank', function () {
    $older = Article::factory()->for(User::factory())->create([
        'title' => 'On computation',
        'body' => 'The analytical engine weaves algebraic patterns.',
    ]);

    $newer = Article::factory()->for(User::factory())->create([
        'title' => 'On the difference engine',
        'body' => 'A machine for calculating tables.',
    ]);

    frontend()
        ->getJson('/api/articles?search='.rawurlencode('   '))
        ->assertOk()
        ->assertJsonCount(2)
        ->assertJsonPath('0.id', $newer->id)
        ->assertJsonPath('1.id', $older->id);
});

test('treats percent signs in the search term as literal text', function () {
    $user = User::factory()->create();

    $match = Article::factory()->for($user)->create([
        'title' => 'Growth of 100%',
        'body' => 'A measured increase.',
    ]);

    Article::factory()->for($user)->create([
        'title' => 'Growth of 1000',
        'body' => 'A larger count.',
    ]);

    frontend()
        ->getJson('/api/articles?search='.rawurlencode('100%'))
        ->assertOk()
        ->assertJsonCount(1)
        ->assertJsonPath('0.id', $match->id)
        ->assertJsonPath('0.title', 'Growth of 100%');
});

test('returns 422 when the search term is longer than 255 characters', function () {
    frontend()
        ->getJson('/api/articles?search='.str_repeat('a', 256))
        ->assertUnprocessable()
        ->assertJsonValidationErrors([
            'search' => 'The search field must not be greater than 255 characters.',
        ]);
});

test('returns 422 when the search term is not a string', function () {
    frontend()
        ->getJson('/api/articles?search[]=engine')
        ->assertUnprocessable()
        ->assertJsonValidationErrors([
            'search' => 'The search field must be a string.',
        ]);
});

test('returns articles written by one person', function () {
    $ada = User::factory()->create();
    $charles = User::factory()->create();

    Article::factory()->for($ada)->create([
        'title' => 'On computation',
        'body' => 'The analytical engine weaves algebraic patterns.',
    ]);

    $match = Article::factory()->for($charles)->create([
        'title' => 'On the difference engine',
        'body' => 'A machine for calculating tables.',
    ]);

    frontend()
        ->getJson('/api/articles?'.http_build_query([
            'user_ids' => [$charles->id],
        ]))
        ->assertOk()
        ->assertJsonCount(1)
        ->assertJsonPath('0.id', $match->id)
        ->assertJsonPath('0.user_id', $charles->id);
});

test('returns articles written by any of the chosen people, newest first', function () {
    $ada = User::factory()->create();
    $charles = User::factory()->create();
    $grace = User::factory()->create();

    $older = Article::factory()->for($ada)->create([
        'title' => 'On computation',
        'body' => 'The analytical engine weaves algebraic patterns.',
    ]);

    Article::factory()->for($charles)->create([
        'title' => 'On the difference engine',
        'body' => 'A machine for calculating tables.',
    ]);

    $newer = Article::factory()->for($grace)->create([
        'title' => 'On the compiler',
        'body' => 'A program that writes programs.',
    ]);

    frontend()
        ->getJson('/api/articles?'.http_build_query([
            'user_ids' => [$ada->id, $grace->id],
        ]))
        ->assertOk()
        ->assertJsonCount(2)
        ->assertJsonPath('0.id', $newer->id)
        ->assertJsonPath('1.id', $older->id);
});

test('returns articles that match the search term and the chosen people', function () {
    $ada = User::factory()->create();
    $charles = User::factory()->create();

    $match = Article::factory()->for($ada)->create([
        'title' => 'On computation',
        'body' => 'The analytical engine weaves algebraic patterns.',
    ]);

    Article::factory()->for($ada)->create([
        'title' => 'On the difference engine',
        'body' => 'A machine for calculating tables.',
    ]);

    Article::factory()->for($charles)->create([
        'title' => 'On computation too',
        'body' => 'Another look at the analytical engine.',
    ]);

    frontend()
        ->getJson('/api/articles?'.http_build_query([
            'search' => 'computation',
            'user_ids' => [$ada->id],
        ]))
        ->assertOk()
        ->assertJsonCount(1)
        ->assertJsonPath('0.id', $match->id);
});

test('returns 422 when a chosen person does not exist', function () {
    frontend()
        ->getJson('/api/articles?'.http_build_query([
            'user_ids' => [999999],
        ]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors([
            'user_ids.0' => 'The selected user_ids.0 is invalid.',
        ]);
});

test('returns 422 when a chosen person is not an integer', function () {
    frontend()
        ->getJson('/api/articles?'.http_build_query([
            'user_ids' => ['ada'],
        ]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors([
            'user_ids.0' => 'The user_ids.0 field must be an integer.',
        ]);
});
