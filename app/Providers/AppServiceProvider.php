<?php

namespace App\Providers;

use App\View\Composers\NavigationComposer;
use Illuminate\Pagination\Paginator;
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
        View::composer('layouts.app', NavigationComposer::class);
        Paginator::useTailwind();

        // Real demo site names for the decorative schedule on the sign-in page.
        View::composer('layouts.guest', function ($view) {
            try {
                $names = \App\Models\Site::orderBy('id')->limit(5)->pluck('site_name')->all();
            } catch (\Throwable) {
                $names = [];
            }
            $view->with('loginSites', $names);
        });
    }
}
