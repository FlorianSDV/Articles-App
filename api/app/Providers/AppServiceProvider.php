<?php

namespace App\Providers;

use Illuminate\Foundation\DevCommands;
use Illuminate\Support\Facades\File;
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
        if (File::exists(base_path('../web/package.json'))) {
            DevCommands::register(
                'npm --prefix '.escapeshellarg(base_path('../web')).' run dev',
                'web',
            )->green();
        }
    }
}
