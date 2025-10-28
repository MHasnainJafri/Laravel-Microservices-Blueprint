<?php

namespace CompanyName\Microservices;

use CompanyName\Microservices\Events\EventPublisher;
use CompanyName\Microservices\Events\EventSubscriber;
use CompanyName\Microservices\Http\Clients\ServiceClientFactory;
use CompanyName\Microservices\Observability\Logging\StructuredLogger;
use CompanyName\Microservices\Observability\Metrics\MetricsCollector;
use Illuminate\Support\ServiceProvider;

class ServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Event Publisher
        $this->app->singleton(EventPublisher::class, function ($app) {
            return new EventPublisher(
                host: config('microservices.rabbitmq.host', 'rabbitmq'),
                port: config('microservices.rabbitmq.port', 5672),
                user: config('microservices.rabbitmq.user', 'guest'),
                password: config('microservices.rabbitmq.password', 'guest'),
                exchangeName: config('microservices.rabbitmq.exchange', 'microservices.events')
            );
        });

        // Event Subscriber
        $this->app->singleton(EventSubscriber::class, function ($app) {
            return new EventSubscriber(
                host: config('microservices.rabbitmq.host', 'rabbitmq'),
                port: config('microservices.rabbitmq.port', 5672),
                user: config('microservices.rabbitmq.user', 'guest'),
                password: config('microservices.rabbitmq.password', 'guest'),
                exchangeName: config('microservices.rabbitmq.exchange', 'microservices.events'),
                queueName: config('microservices.rabbitmq.queue', 'microservices.events.queue')
            );
        });

        // Service Client Factory
        $this->app->singleton(ServiceClientFactory::class);

        // Structured Logger
        $this->app->singleton(StructuredLogger::class, function ($app) {
            return new StructuredLogger(
                channel: config('microservices.logging.channel', 'microservices')
            );
        });

        // Metrics Collector
        $this->app->singleton(MetricsCollector::class, function ($app) {
            return new MetricsCollector(
                redisHost: config('microservices.metrics.redis_host', 'redis'),
                redisPort: config('microservices.metrics.redis_port', 6379),
                redisPassword: config('microservices.metrics.redis_password')
            );
        });
    }

    public function boot(): void
    {
        // Publish configuration file
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__ . '/../config/microservices.php' => config_path('microservices.php'),
            ], 'microservices-config');
        }

        // Load configuration
        $this->mergeConfigFrom(
            __DIR__ . '/../config/microservices.php',
            'microservices'
        );
    }
}
