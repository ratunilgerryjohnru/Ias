<?php

namespace App\Providers;

use App\Models\SecurityAlert;
use Illuminate\Support\Facades\Auth;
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
        View::composer('layout', function (ViewInstance $view): void {
            $unresolvedSecurityAlertCount = 0;

            if (Auth::check() && Auth::user()->role === 'admin') {
                $unresolvedSecurityAlertCount = SecurityAlert::where('resolved', false)->count();
            }

            $view->with('unresolvedSecurityAlertCount', $unresolvedSecurityAlertCount);
        });
    }
}
