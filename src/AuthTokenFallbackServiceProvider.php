<?php

namespace Bankork\AuthTokenFallback;

use Bankork\AuthTokenFallback\Http\Middleware\SetAuthorizationHeader;
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Foundation\Http\Kernel;
use Illuminate\Support\ServiceProvider;

class AuthTokenFallbackServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/auth-token-fallback.php', 'auth-token-fallback');
    }

    /**
     * Registers the middleware globally and first, so routes outside the api group (such as
     * Passport's /oauth/token) are covered and nothing reads the request before it runs.
     */
    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/auth-token-fallback.php' => config_path('auth-token-fallback.php'),
            ], 'auth-token-fallback-config');
        }

        $kernel = $this->app->make(HttpKernel::class);

        if ($kernel instanceof Kernel) {
            $kernel->prependMiddleware(SetAuthorizationHeader::class);
        }
    }
}
