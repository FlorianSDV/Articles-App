<?php

use App\Providers\AppServiceProvider;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Log;

test('warns when sanctum stateful domains are not configured', function () {
    config(['sanctum.stateful' => []]);

    $logged = null;

    Log::listen(function (MessageLogged $event) use (&$logged) {
        $logged = $event;
    });

    (new AppServiceProvider(app()))->boot();

    expect($logged)->not->toBeNull()
        ->and($logged->level)->toBe('warning')
        ->and($logged->message)->toBe('SANCTUM_STATEFUL_DOMAINS is not set. Add it to the environment so the SPA can use session authentication.');
});
