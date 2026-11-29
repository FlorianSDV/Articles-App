<?php

use App\Services\ArticleBodySanitizer;

test('leaves plain text unchanged', function () {
    $body = 'The analytical engine weaves algebraic patterns.';

    expect((new ArticleBodySanitizer)->sanitize($body))->toBe($body);
});

test('keeps editor formatting', function () {
    $body = '<p>Hello <strong>world</strong></p><h2>Title</h2><ul><li>one</li></ul><u>under</u>';

    expect((new ArticleBodySanitizer)->sanitize($body))->toBe($body);
});

test('drops scripts event handlers and javascript urls', function () {
    $body = '<p onclick="alert(1)">Hello</p><script>alert(1)</script><a href="javascript:alert(1)">click</a>';

    expect((new ArticleBodySanitizer)->sanitize($body))
        ->toBe('<p>Hello</p><a rel="noopener noreferrer">click</a>')
        ->not->toContain('script')
        ->not->toContain('onclick')
        ->not->toContain('javascript:');
});

test('drops image event handlers javascript sources and svg', function () {
    $body = '<p>ok</p><img src="x" onerror="alert(1)"><img src="javascript:alert(1)"><svg><script>alert(1)</script></svg>';

    $safe = (new ArticleBodySanitizer)->sanitize($body);

    expect($safe)
        ->toContain('<p>ok</p>')
        ->not->toContain('onerror')
        ->not->toContain('javascript:')
        ->not->toContain('script')
        ->not->toContain('<svg');
});

test('drops style and class attributes', function () {
    expect((new ArticleBodySanitizer)->sanitize('<p style="color:red" class="text-lg">styled</p>'))
        ->toBe('<p>styled</p>');
});

test('keeps http and relative links and forces a safe rel', function () {
    $body = '<a href="https://example.com">site</a><a href="/notes">notes</a>';

    expect((new ArticleBodySanitizer)->sanitize($body))
        ->toBe('<a href="https://example.com" rel="noopener noreferrer">site</a><a href="/notes" rel="noopener noreferrer">notes</a>');
});

test('does not truncate a body longer than the sanitizer default', function () {
    $body = str_repeat('a', 20001);

    expect((new ArticleBodySanitizer)->sanitize($body))->toBe($body);
});
