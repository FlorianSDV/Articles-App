<?php

use App\Models\Article;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

uses(LazilyRefreshDatabase::class);

beforeEach(function () {
    Storage::fake('public');
});

test('stores one reencoded webp and hides the client filename', function () {
    $client = loginArticleUser(User::factory()->create([
        'email' => 'ada@example.com',
    ]));

    $response = $client->post('/api/articles', [
        'title' => 'On computation',
        'content' => 'The analytical engine weaves algebraic patterns.',
        'image' => UploadedFile::fake()->image('<script>alert(1)</script>.jpg', 20, 20),
    ]);

    $response->assertCreated();

    $article = Article::query()->where('title', 'On computation')->first();
    $url = Storage::disk('public')->url($article->image_path);

    $response->assertJsonPath('image_url', $url);
    expect($response->json())->not->toHaveKey('image_path');

    expect($url)->toContain('/storage/articles/')
        ->and($url)->toEndWith('.webp')
        ->and($url)->not->toContain('script');

    expect($article->image_path)->toStartWith('articles/')
        ->and($article->image_path)->toEndWith('.webp')
        ->and($article->image_path)->not->toContain('script');

    Storage::disk('public')->assertExists($article->image_path);

    $bytes = Storage::disk('public')->get($article->image_path);

    expect(substr($bytes, 0, 4))->toBe('RIFF')
        ->and(substr($bytes, 8, 4))->toBe('WEBP');

    frontend()
        ->getJson('/api/articles')
        ->assertOk()
        ->assertJsonPath('0.image_url', $url)
        ->assertJsonMissingPath('0.image_path');
});

test('leaves image_url null when no file is uploaded', function () {
    $client = loginArticleUser(User::factory()->create([
        'email' => 'ada@example.com',
    ]));

    $client->postJson('/api/articles', [
        'title' => 'On computation',
        'content' => 'The analytical engine weaves algebraic patterns.',
    ])
        ->assertCreated()
        ->assertJsonPath('image_url', null);

    expect(Article::query()->first()->image_path)->toBeNull();
    Storage::disk('public')->assertEmpty();
});

test('keeps the stored image when an update omits the file', function () {
    $owner = User::factory()->create([
        'email' => 'ada@example.com',
    ]);

    $client = loginArticleUser($owner);

    $client->post('/api/articles', [
        'title' => 'On computation',
        'content' => 'The analytical engine weaves algebraic patterns.',
        'image' => UploadedFile::fake()->image('photo.jpg'),
    ])->assertCreated();

    $article = Article::query()->first();
    $path = $article->image_path;

    $client->putJson('/api/articles/'.$article->id, [
        'title' => 'On computation, revised',
        'content' => 'A machine for calculating tables.',
    ])
        ->assertOk()
        ->assertJsonPath('image_url', Storage::disk('public')->url($path));

    expect($article->fresh()->image_path)->toBe($path);
    Storage::disk('public')->assertExists($path);
});

test('replaces the stored image and deletes the previous file', function () {
    $client = loginArticleUser(User::factory()->create([
        'email' => 'ada@example.com',
    ]));

    $client->post('/api/articles', [
        'title' => 'On computation',
        'content' => 'The analytical engine weaves algebraic patterns.',
        'image' => UploadedFile::fake()->image('first.jpg'),
    ])->assertCreated();

    $article = Article::query()->first();
    $previous = $article->image_path;

    $client->post('/api/articles/'.$article->id, [
        '_method' => 'PUT',
        'title' => 'On computation, revised',
        'content' => 'A machine for calculating tables.',
        'image' => UploadedFile::fake()->image('second.png'),
    ])
        ->assertOk()
        ->assertJsonPath('title', 'On computation, revised');

    $article->refresh();

    expect($article->image_path)->not->toBe($previous)
        ->and($article->image_path)->toEndWith('.webp');

    Storage::disk('public')->assertMissing($previous);
    Storage::disk('public')->assertExists($article->image_path);
});

test('a new file wins when remove_image is also set', function () {
    $client = loginArticleUser(User::factory()->create([
        'email' => 'ada@example.com',
    ]));

    $client->post('/api/articles', [
        'title' => 'On computation',
        'content' => 'The analytical engine weaves algebraic patterns.',
        'image' => UploadedFile::fake()->image('first.jpg'),
        'remove_image' => '1',
    ])->assertCreated();

    $article = Article::query()->first();

    expect($article->image_path)->toEndWith('.webp');
    Storage::disk('public')->assertExists($article->image_path);
});

test('removes the stored image when remove_image is true', function () {
    $client = loginArticleUser(User::factory()->create([
        'email' => 'ada@example.com',
    ]));

    $client->post('/api/articles', [
        'title' => 'On computation',
        'content' => 'The analytical engine weaves algebraic patterns.',
        'image' => UploadedFile::fake()->image('photo.jpg'),
    ])->assertCreated();

    $article = Article::query()->first();
    $path = $article->image_path;

    $client->post('/api/articles/'.$article->id, [
        '_method' => 'PUT',
        'title' => 'On computation',
        'content' => 'The analytical engine weaves algebraic patterns.',
        'remove_image' => '1',
    ])
        ->assertOk()
        ->assertJsonPath('image_url', null);

    expect($article->fresh()->image_path)->toBeNull();
    Storage::disk('public')->assertMissing($path);
});

test('deletes the stored image with the article', function () {
    $client = loginArticleUser(User::factory()->create([
        'email' => 'ada@example.com',
    ]));

    $client->post('/api/articles', [
        'title' => 'On computation',
        'content' => 'The analytical engine weaves algebraic patterns.',
        'image' => UploadedFile::fake()->image('photo.jpg'),
    ])->assertCreated();

    $article = Article::query()->first();
    $path = $article->image_path;

    $client->delete('/api/articles/'.$article->id)->assertNoContent();

    $this->assertModelMissing($article);
    Storage::disk('public')->assertMissing($path);
});

test('rejects an svg upload', function () {
    $client = loginArticleUser(User::factory()->create([
        'email' => 'ada@example.com',
    ]));

    $client->post('/api/articles', [
        'title' => 'On computation',
        'content' => 'The analytical engine weaves algebraic patterns.',
        'image' => UploadedFile::fake()->createWithContent(
            'icon.svg',
            '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>',
        ),
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('image');

    expect(Article::query()->count())->toBe(0);
    Storage::disk('public')->assertEmpty();
});

test('rejects html renamed as a jpeg', function () {
    $client = loginArticleUser(User::factory()->create([
        'email' => 'ada@example.com',
    ]));

    $client->post('/api/articles', [
        'title' => 'On computation',
        'content' => 'The analytical engine weaves algebraic patterns.',
        'image' => UploadedFile::fake()->createWithContent(
            'photo.jpg',
            '<html><script>alert(1)</script></html>',
        ),
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('image');

    expect(Article::query()->count())->toBe(0);
    Storage::disk('public')->assertEmpty();
});

test('rejects an image larger than 2 megabytes', function () {
    $client = loginArticleUser(User::factory()->create([
        'email' => 'ada@example.com',
    ]));

    $client->post('/api/articles', [
        'title' => 'On computation',
        'content' => 'The analytical engine weaves algebraic patterns.',
        'image' => UploadedFile::fake()->image('big.jpg')->size(2049),
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('image');

    expect(Article::query()->count())->toBe(0);
    Storage::disk('public')->assertEmpty();
});

test('rejects an image larger than 4096 pixels', function () {
    $client = loginArticleUser(User::factory()->create([
        'email' => 'ada@example.com',
    ]));

    $client->post('/api/articles', [
        'title' => 'On computation',
        'content' => 'The analytical engine weaves algebraic patterns.',
        'image' => UploadedFile::fake()->image('wide.jpg', 4097, 10),
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('image');

    expect(Article::query()->count())->toBe(0);
    Storage::disk('public')->assertEmpty();
});

test('returns 401 when a guest uploads an image', function () {
    startFrontendSession()
        ->withHeader('Accept', 'application/json')
        ->post('/api/articles', [
            'title' => 'On computation',
            'content' => 'The analytical engine weaves algebraic patterns.',
            'image' => UploadedFile::fake()->image('photo.jpg'),
        ])
        ->assertUnauthorized()
        ->assertJsonPath('message', 'Unauthenticated.');

    expect(Article::query()->count())->toBe(0);
    Storage::disk('public')->assertEmpty();
});

test('returns 403 when another user replaces the image', function () {
    $owner = User::factory()->create();

    Storage::disk('public')->put('articles/kept.webp', 'kept');

    $article = Article::factory()->for($owner)->create([
        'title' => 'On computation',
        'content' => 'The analytical engine weaves algebraic patterns.',
        'image_path' => 'articles/kept.webp',
    ]);

    $client = loginArticleUser(User::factory()->create([
        'email' => 'charles@example.com',
    ]));

    $client->post('/api/articles/'.$article->id, [
        '_method' => 'PUT',
        'title' => 'Stolen',
        'content' => 'Not yours.',
        'image' => UploadedFile::fake()->image('stolen.jpg'),
    ])->assertForbidden();

    $article->refresh();

    expect($article->title)->toBe('On computation')
        ->and($article->image_path)->toBe('articles/kept.webp');

    Storage::disk('public')->assertExists('articles/kept.webp');
});

test('rejects an image that cannot be reencoded and stores nothing', function () {
    $client = loginArticleUser(User::factory()->create([
        'email' => 'ada@example.com',
    ]));

    $client->post('/api/articles', [
        'title' => 'On computation',
        'content' => 'The analytical engine weaves algebraic patterns.',
        'image' => UploadedFile::fake()->createWithContent(
            'article.png',
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR4nGMAAQAABQABDQotsAAAAABJRU5ErkJggg=='),
        ),
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors([
            'image' => 'The image field must be an image.',
        ]);

    expect(Article::query()->count())->toBe(0);
    Storage::disk('public')->assertEmpty();
});

function loginArticleUser(User $user): TestCase
{
    $login = startFrontendSession()->postJson('/api/login', [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $login->assertOk();

    return carrySessionCookies($login);
}
