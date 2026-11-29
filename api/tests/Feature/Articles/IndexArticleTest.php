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
        'content' => 'The analytical engine weaves algebraic patterns.',
    ]);

    $newer = Article::factory()->for($charles)->create([
        'title' => 'On the difference engine',
        'content' => 'A machine for calculating tables.',
    ]);

    frontend()
        ->getJson('/api/articles')
        ->assertOk()
        ->assertJsonCount(2)
        ->assertJsonPath('0.id', $newer->id)
        ->assertJsonPath('0.title', 'On the difference engine')
        ->assertJsonPath('0.content', 'A machine for calculating tables.')
        ->assertJsonPath('0.user_id', $charles->id)
        ->assertJsonPath('0.user.id', $charles->id)
        ->assertJsonPath('0.user.name', 'Charles Babbage')
        ->assertJsonMissingPath('0.user.email')
        ->assertJsonPath('1.id', $older->id)
        ->assertJsonPath('1.title', 'On computation')
        ->assertJsonPath('1.content', 'The analytical engine weaves algebraic patterns.')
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
        'content' => 'The analytical engine weaves algebraic patterns.',
    ]);

    $newer = Article::factory()->for($charles)->create([
        'title' => 'On the difference engine',
        'content' => 'A machine for calculating tables.',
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
        ->assertJsonPath('0.content', 'A machine for calculating tables.')
        ->assertJsonPath('0.user_id', $charles->id)
        ->assertJsonPath('1.id', $older->id)
        ->assertJsonPath('1.title', 'On computation')
        ->assertJsonPath('1.content', 'The analytical engine weaves algebraic patterns.')
        ->assertJsonPath('1.user_id', $ada->id);
});

test('returns articles whose title contains the search term', function () {
    $user = User::factory()->create();

    Article::factory()->for($user)->create([
        'title' => 'On computation',
        'content' => 'The analytical engine weaves algebraic patterns.',
    ]);

    $match = Article::factory()->for($user)->create([
        'title' => 'On the difference engine',
        'content' => 'A machine for calculating tables.',
    ]);

    frontend()
        ->getJson('/api/articles?search=difference')
        ->assertOk()
        ->assertJsonCount(1)
        ->assertJsonPath('0.id', $match->id)
        ->assertJsonPath('0.title', 'On the difference engine');
});

test('returns articles whose content contains the search term', function () {
    $user = User::factory()->create();

    $match = Article::factory()->for($user)->create([
        'title' => 'On computation',
        'content' => 'The analytical engine weaves algebraic patterns.',
    ]);

    Article::factory()->for($user)->create([
        'title' => 'On the difference engine',
        'content' => 'A machine for calculating tables.',
    ]);

    frontend()
        ->getJson('/api/articles?search=algebraic')
        ->assertOk()
        ->assertJsonCount(1)
        ->assertJsonPath('0.id', $match->id)
        ->assertJsonPath('0.content', 'The analytical engine weaves algebraic patterns.');
});

test('matches the search term regardless of case and keeps newest first', function () {
    $user = User::factory()->create();

    $older = Article::factory()->for($user)->create([
        'title' => 'On computation',
        'content' => 'The analytical engine weaves algebraic patterns.',
    ]);

    $newer = Article::factory()->for($user)->create([
        'title' => 'On the difference engine',
        'content' => 'A machine for calculating tables.',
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
        'content' => 'The analytical engine weaves algebraic patterns.',
    ]);

    frontend()
        ->getJson('/api/articles?search=abacus')
        ->assertOk()
        ->assertExactJson([]);
});

test('returns every article when the search term is blank', function () {
    $older = Article::factory()->for(User::factory())->create([
        'title' => 'On computation',
        'content' => 'The analytical engine weaves algebraic patterns.',
    ]);

    $newer = Article::factory()->for(User::factory())->create([
        'title' => 'On the difference engine',
        'content' => 'A machine for calculating tables.',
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
        'content' => 'A measured increase.',
    ]);

    Article::factory()->for($user)->create([
        'title' => 'Growth of 1000',
        'content' => 'A larger count.',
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
        'content' => 'The analytical engine weaves algebraic patterns.',
    ]);

    $match = Article::factory()->for($charles)->create([
        'title' => 'On the difference engine',
        'content' => 'A machine for calculating tables.',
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
        'content' => 'The analytical engine weaves algebraic patterns.',
    ]);

    Article::factory()->for($charles)->create([
        'title' => 'On the difference engine',
        'content' => 'A machine for calculating tables.',
    ]);

    $newer = Article::factory()->for($grace)->create([
        'title' => 'On the compiler',
        'content' => 'A program that writes programs.',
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
        'content' => 'The analytical engine weaves algebraic patterns.',
    ]);

    Article::factory()->for($ada)->create([
        'title' => 'On the difference engine',
        'content' => 'A machine for calculating tables.',
    ]);

    Article::factory()->for($charles)->create([
        'title' => 'On computation too',
        'content' => 'Another look at the analytical engine.',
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

test('returns articles written on or after the from date', function () {
    $user = User::factory()->create();

    Article::factory()->for($user)->create([
        'title' => 'Before',
        'created_at' => '2024-03-01 23:59:59',
        'updated_at' => '2024-03-01 23:59:59',
    ]);

    $onTheDay = Article::factory()->for($user)->create([
        'title' => 'On the day',
        'created_at' => '2024-03-02 00:00:00',
        'updated_at' => '2024-03-02 00:00:00',
    ]);

    $later = Article::factory()->for($user)->create([
        'title' => 'Later',
        'created_at' => '2024-03-04 12:00:00',
        'updated_at' => '2024-03-04 12:00:00',
    ]);

    frontend()
        ->getJson('/api/articles?'.http_build_query([
            'from' => '2024-03-02',
        ]))
        ->assertOk()
        ->assertJsonCount(2)
        ->assertJsonPath('0.id', $later->id)
        ->assertJsonPath('1.id', $onTheDay->id);
});

test('returns articles written on or before the to date', function () {
    $user = User::factory()->create();

    $earlier = Article::factory()->for($user)->create([
        'title' => 'Earlier',
        'created_at' => '2024-03-01 12:00:00',
        'updated_at' => '2024-03-01 12:00:00',
    ]);

    $onTheDay = Article::factory()->for($user)->create([
        'title' => 'On the day',
        'created_at' => '2024-03-02 23:59:59',
        'updated_at' => '2024-03-02 23:59:59',
    ]);

    Article::factory()->for($user)->create([
        'title' => 'After',
        'created_at' => '2024-03-03 00:00:00',
        'updated_at' => '2024-03-03 00:00:00',
    ]);

    frontend()
        ->getJson('/api/articles?'.http_build_query([
            'to' => '2024-03-02',
        ]))
        ->assertOk()
        ->assertJsonCount(2)
        ->assertJsonPath('0.id', $onTheDay->id)
        ->assertJsonPath('1.id', $earlier->id);
});

test('returns articles written on the days from the from date through the to date', function () {
    $user = User::factory()->create();

    Article::factory()->for($user)->create([
        'title' => 'Before',
        'created_at' => '2024-03-01 23:59:59',
        'updated_at' => '2024-03-01 23:59:59',
    ]);

    $start = Article::factory()->for($user)->create([
        'title' => 'Start',
        'created_at' => '2024-03-02 00:00:00',
        'updated_at' => '2024-03-02 00:00:00',
    ]);

    $end = Article::factory()->for($user)->create([
        'title' => 'End',
        'created_at' => '2024-03-03 23:59:59',
        'updated_at' => '2024-03-03 23:59:59',
    ]);

    Article::factory()->for($user)->create([
        'title' => 'After',
        'created_at' => '2024-03-04 00:00:00',
        'updated_at' => '2024-03-04 00:00:00',
    ]);

    frontend()
        ->getJson('/api/articles?'.http_build_query([
            'from' => '2024-03-02',
            'to' => '2024-03-03',
        ]))
        ->assertOk()
        ->assertJsonCount(2)
        ->assertJsonPath('0.id', $end->id)
        ->assertJsonPath('1.id', $start->id);
});

test('returns articles that match the date, the search term, and the chosen people', function () {
    $ada = User::factory()->create();
    $charles = User::factory()->create();

    $match = Article::factory()->for($ada)->create([
        'title' => 'On computation',
        'content' => 'The analytical engine weaves algebraic patterns.',
        'created_at' => '2024-03-02 12:00:00',
        'updated_at' => '2024-03-02 12:00:00',
    ]);

    Article::factory()->for($ada)->create([
        'title' => 'On computation later',
        'content' => 'Another look at the analytical engine.',
        'created_at' => '2024-03-05 12:00:00',
        'updated_at' => '2024-03-05 12:00:00',
    ]);

    Article::factory()->for($charles)->create([
        'title' => 'On computation too',
        'content' => 'A machine for calculating tables.',
        'created_at' => '2024-03-02 18:00:00',
        'updated_at' => '2024-03-02 18:00:00',
    ]);

    frontend()
        ->getJson('/api/articles?'.http_build_query([
            'search' => 'computation',
            'user_ids' => [$ada->id],
            'from' => '2024-03-02',
            'to' => '2024-03-02',
        ]))
        ->assertOk()
        ->assertJsonCount(1)
        ->assertJsonPath('0.id', $match->id);
});

test('returns every article when the dates are blank', function () {
    $older = Article::factory()->for(User::factory())->create([
        'title' => 'On computation',
        'created_at' => '2024-03-01 12:00:00',
        'updated_at' => '2024-03-01 12:00:00',
    ]);

    $newer = Article::factory()->for(User::factory())->create([
        'title' => 'On the difference engine',
        'created_at' => '2024-03-04 12:00:00',
        'updated_at' => '2024-03-04 12:00:00',
    ]);

    frontend()
        ->getJson('/api/articles?'.http_build_query([
            'from' => '   ',
            'to' => '',
        ]))
        ->assertOk()
        ->assertJsonCount(2)
        ->assertJsonPath('0.id', $newer->id)
        ->assertJsonPath('1.id', $older->id);
});

test('returns 422 when the from date is not a date', function () {
    frontend()
        ->getJson('/api/articles?'.http_build_query([
            'from' => 'march',
        ]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors([
            'from' => 'The from field must match the format Y-m-d.',
        ]);
});

test('returns 422 when the to date is before the from date', function () {
    frontend()
        ->getJson('/api/articles?'.http_build_query([
            'from' => '2024-03-04',
            'to' => '2024-03-01',
        ]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors([
            'to' => 'The to field must be a date after or equal to from.',
        ]);
});
