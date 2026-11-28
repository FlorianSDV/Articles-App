<?php

use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
 // ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function frontend(): TestCase
{
    /** @var TestCase $test */
    $test = test();

    return $test
        ->withCredentials()
        ->withHeader('Origin', 'http://localhost:8000')
        ->withHeader('Referer', 'http://localhost:8000');
}

function startFrontendSession(): TestCase
{
    return carrySessionCookies(frontend()->get('/sanctum/csrf-cookie'));
}

function carrySessionCookies(TestResponse $response): TestCase
{
    // Drop the in-memory user and session so the next request has to present the session cookie.
    app('auth')->forgetGuards();
    session()->flush();

    $test = frontend();
    $sessionName = config('session.cookie');

    if ($session = $response->getCookie($sessionName)) {
        $test->withCookie($sessionName, $session->getValue());
    }

    if ($xsrf = $response->getCookie('XSRF-TOKEN', decrypt: false)) {
        $test->withUnencryptedCookie('XSRF-TOKEN', $xsrf->getValue());
        $test->withHeader('X-XSRF-TOKEN', $xsrf->getValue());
    }

    return $test;
}
