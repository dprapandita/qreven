<?php

namespace App\Providers;

use App\Models\PlatformSetting;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View as ViewInstance;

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
        View::composer(
            ['layouts.app', 'layouts.auth', 'welcome', 'events.public.*'],
            function (ViewInstance $view): void {
                $view->with('platformSettings', PlatformSetting::query()->find(1));
            },
        );
    }
}
