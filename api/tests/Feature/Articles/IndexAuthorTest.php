<?php

use App\Models\Article;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

test('returns people who have written an article, ordered by name', function () {
    $charles = User::factory()->create([
        'name' => 'Charles Babbage',
        'email' => 'charles@example.com',
    ]);
    $ada = User::factory()->create([
        'name' => 'Ada Lovelace',
        'email' => 'ada@example.com',
    ]);
    User::factory()->create([
        'name' => 'Grace Hopper',
        'email' => 'grace@example.com',
    ]);

    Article::factory()->for($charles)->create();
    Article::factory()->for($ada)->create();

    frontend()
        ->getJson('/api/authors')
        ->assertOk()
        ->assertExactJson([
            ['id' => $ada->id, 'name' => 'Ada Lovelace'],
            ['id' => $charles->id, 'name' => 'Charles Babbage'],
        ]);
});

test('returns an empty list when nobody has written an article', function () {
    User::factory()->create();

    frontend()
        ->getJson('/api/authors')
        ->assertOk()
        ->assertExactJson([]);
});
