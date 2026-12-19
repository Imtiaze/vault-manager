<?php

namespace App\Providers;

use App\Contracts\Storage\FileStorageInterface;
use App\Models\BankAccount;
use App\Models\Entry;
use App\Models\Partner;
use App\Models\Space;
use App\Services\Storage\FileStorageService;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\View;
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
        Relation::morphMap([
            'space' => Space::class,
            'partner' => Partner::class,
            'entry' => Entry::class,
            'bank_account' => BankAccount::class,
        ]);

        View::composer(['partials.sidebar', 'partials.mobile-nav', 'partials.search-modal'], function ($view): void {
            $view->with(
                'sidebarSpaces',
                Space::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(['id', 'name', 'slug', 'color_code', 'icon'])
            );
        });
    }
}
