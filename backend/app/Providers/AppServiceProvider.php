<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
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
        // Extra Credit: Web API rate limiting per authenticated user or IP
        RateLimiter::for('internity-api', function (Request $request) {
            $maxPerMinute = (int) env('RATE_LIMIT_API_PER_MINUTE', 60);

            return Limit::perMinute($maxPerMinute)
                ->by($request->user()?->id ?: $request->ip());
        });
    }
}
