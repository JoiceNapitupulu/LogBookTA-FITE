<?php

namespace App\Providers;

use App\View\Composers\SidebarBadgeComposer;
use App\View\Composers\TopbarNotificationComposer;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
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
        if ($this->app->environment('production') || request()->header('x-forwarded-proto') === 'https') {
            URL::forceScheme('https');
        }

        View::composer('layouts.partials.sidebar', SidebarBadgeComposer::class);
        View::composer(['layouts.partials.topbar', 'layouts.partials.notifications-popover'], TopbarNotificationComposer::class);
    }
}
