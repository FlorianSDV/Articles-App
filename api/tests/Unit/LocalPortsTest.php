<?php

use App\Support\LocalPorts;

test('uses the default port when the value is missing', function () {
    expect(LocalPorts::port(null, 8000))->toBe(8000)
        ->and(LocalPorts::port('', 5173))->toBe(5173)
        ->and(LocalPorts::port('  ', 5173))->toBe(5173);
});

test('accepts a port that is set', function () {
    expect(LocalPorts::port('8001', 8000))->toBe(8001)
        ->and(LocalPorts::port(' 5174 ', 5173))->toBe(5174)
        ->and(LocalPorts::port(5174, 5173))->toBe(5174);
});

test('rejects an invalid port', function (mixed $value) {
    expect(fn () => LocalPorts::port($value, 8000))
        ->toThrow(InvalidArgumentException::class, 'The port must be an integer from 1 to 65535.');
})->with([
    '0',
    '65536',
    'abc',
    '08',
    -1,
    1.5,
    true,
]);

test('keeps the application url when the api port is unset', function () {
    expect(LocalPorts::apiUrl('http://localhost:8000', null))->toBe('http://localhost:8000')
        ->and(LocalPorts::apiUrl('http://localhost:8000/', ''))->toBe('http://localhost:8000');
});

test('replaces the application url port when the api port is set', function () {
    expect(LocalPorts::apiUrl('http://localhost:8000', '8001'))->toBe('http://localhost:8001')
        ->and(LocalPorts::apiUrl('http://localhost', '8001'))->toBe('http://localhost:8001');
});

test('adds stateful hosts only for ports that are set', function () {
    $domains = ['localhost', 'localhost:5173'];

    expect(LocalPorts::stateful($domains, null, null))->toBe($domains)
        ->and(LocalPorts::stateful([' localhost ', ''], null, ''))->toBe(['localhost'])
        ->and(LocalPorts::stateful($domains, '8001', '5174'))->toBe([
            'localhost',
            'localhost:5173',
            'localhost:8001',
            '127.0.0.1:8001',
            'localhost:5174',
            '127.0.0.1:5174',
        ]);
});

test('does not duplicate stateful hosts', function () {
    expect(LocalPorts::stateful(['localhost:5173'], null, '5173'))->toBe([
        'localhost:5173',
        '127.0.0.1:5173',
    ]);
});
