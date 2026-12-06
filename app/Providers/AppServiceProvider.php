<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Laravel\Telescope\TelescopeServiceProvider as TelescopePackageProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Laravel merges its built-in connections into the project's database configuration.
        config(['database.connections' => ['mysql' => config('database.connections.mysql')]]);

        if ($this->app->environment('local') && class_exists(TelescopePackageProvider::class)) {
            $this->app->register(TelescopePackageProvider::class);
            $this->app->register(TelescopeServiceProvider::class);
        }
    }
}
