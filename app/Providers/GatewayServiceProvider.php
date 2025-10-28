<?php

namespace App\Providers;

use App\Gateway\CircuitBreaker\CircuitBreaker;
use App\Gateway\CircuitBreaker\CircuitBreakerStore;
use App\Gateway\Proxy\HttpProxy;
use App\Gateway\Proxy\RequestTransformer;
use App\Gateway\Proxy\ResponseTransformer;
use App\Gateway\RateLimiting\RateLimiter;
use App\Gateway\RateLimiting\RateLimitStore;
use App\Gateway\Router\RouteRegistry;
use App\Gateway\Router\ServiceRouter;
use Illuminate\Support\ServiceProvider;

class GatewayServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Register circuit breaker components
        $this->app->singleton(CircuitBreakerStore::class, function ($app) {
            $config = config('gateway.circuit_breaker');
            return new CircuitBreakerStore(
                $config['failure_threshold'],
                $config['timeout'],
                $config['retry_timeout'],
                $config['half_open_max_requests']
            );
        });

        $this->app->singleton(CircuitBreaker::class, function ($app) {
            return new CircuitBreaker($app->make(CircuitBreakerStore::class));
        });

        // Register rate limiting components
        $this->app->singleton(RateLimitStore::class);
        $this->app->singleton(RateLimiter::class, function ($app) {
            return new RateLimiter($app->make(RateLimitStore::class));
        });

        // Register router components
        $this->app->singleton(RouteRegistry::class);
        $this->app->singleton(ServiceRouter::class, function ($app) {
            return new ServiceRouter($app->make(RouteRegistry::class));
        });

        // Register proxy components
        $this->app->singleton(HttpProxy::class);
        $this->app->singleton(RequestTransformer::class);
        $this->app->singleton(ResponseTransformer::class);
    }

    public function boot(): void
    {
        // Register middleware
        $this->app['router']->aliasMiddleware('correlation-id', \App\Gateway\Middleware\CorrelationIdMiddleware::class);
        $this->app['router']->aliasMiddleware('logging', \App\Gateway\Middleware\LoggingMiddleware::class);
        $this->app['router']->aliasMiddleware('rate-limit', \App\Gateway\Middleware\RateLimitMiddleware::class);
        $this->app['router']->aliasMiddleware('circuit-breaker', \App\Gateway\Middleware\CircuitBreakerMiddleware::class);

        // Publish configuration
        $this->publishes([
            __DIR__ . '/../../config/gateway.php' => config_path('gateway.php'),
        ], 'gateway-config');
    }
}
