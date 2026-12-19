<?php

namespace App\Providers;

use App\Contracts\Storage\FileStorageInterface;
use App\Services\Storage\FileStorageService;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(FileStorageInterface::class, function (): FileStorageInterface {
            return FileStorageService::makeFromConfig();
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
