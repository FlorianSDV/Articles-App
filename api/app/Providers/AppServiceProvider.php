<?php

namespace App\Providers;

use App\Support\LocalPorts;
use Illuminate\Foundation\DevCommands;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (config('sanctum.stateful') === []) {
            Log::warning('SANCTUM_STATEFUL_DOMAINS is not set. Add it to the environment so the SPA can use session authentication.');
        }

        $apiPort = LocalPorts::port(env('API_PORT'), LocalPorts::API_DEFAULT);
        $webPort = LocalPorts::port(env('WEB_PORT'), LocalPorts::WEB_DEFAULT);

        DevCommands::artisan('serve --port='.$apiPort, 'server');

        if (File::exists(base_path('../web/package.json'))) {
            DevCommands::register(
                sprintf(
                    'API_PORT=%d WEB_PORT=%d npm --prefix %s run dev',
                    $apiPort,
                    $webPort,
                    escapeshellarg(base_path('../web')),
                ),
                'web',
            )->green();
        }
    }
}
