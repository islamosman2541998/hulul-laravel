<?php

namespace App\Providers;

use Illuminate\Foundation\AliasLoader;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Short names for the front views: Front::url(), Icon::get()
        AliasLoader::getInstance()->alias('Front', \App\Support\Front::class);
        AliasLoader::getInstance()->alias('Icon', \App\Support\Icons::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
