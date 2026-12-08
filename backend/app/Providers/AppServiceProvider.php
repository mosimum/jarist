<?php

namespace App\Providers;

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
        $host = request()->getHost();
        if ($host && (
            str_ends_with($host, '.loca.lt')
            || str_ends_with($host, '.trycloudflare.com')
            || str_ends_with($host, '.serveousercontent.com')
        )) {
            \Illuminate\Support\Facades\URL::forceRootUrl('https://'.$host);
        }
    }
}
