<?php

use App\Models\Article;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

test('an article belongs to its user', function () {
    $article = Article::factory()->create();

    expect($article->title)->toBeString()->not->toBeEmpty()
        ->and($article->content)->toBeString()->not->toBeEmpty()
        ->and($article->user)->toBeInstanceOf(User::class)
        ->and($article->user_id)->toBe($article->user->id);

    expect($article->user->articles->contains($article))->toBeTrue();
});
