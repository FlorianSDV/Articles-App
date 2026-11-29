<?php

namespace App\Providers;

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

        if (File::exists(base_path('../web/package.json'))) {
            DevCommands::register(
                'npm --prefix '.escapeshellarg(base_path('../web')).' run dev',
                'web',
            )->green();
        }
    }
}
