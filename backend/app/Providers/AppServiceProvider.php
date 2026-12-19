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
        $this->app->bind('social.verifier.google', \App\Services\SocialAuth\GoogleIdentityVerifier::class);
        $this->app->bind('social.verifier.facebook', \App\Services\SocialAuth\FacebookIdentityVerifier::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
