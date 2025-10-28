<?php

namespace CompanyName\Microservices\Observability\Logging;

use Illuminate\Support\Facades\Log;
use Monolog\Logger;
use Monolog\Handler\StreamHandler;
use Monolog\Formatter\JsonFormatter;

class StructuredLogger
{
    private Logger $logger;
    private array $context = [];

    public function __construct(string $channel = 'microservices')
    {
        $this->logger = new Logger($channel);
        
        $handler = new StreamHandler(storage_path('logs/microservices.log'));
        $handler->setFormatter(new JsonFormatter());
        
        $this->logger->pushHandler($handler);
    }

    public function setContext(array $context): self
    {
        $this->context = array_merge($this->context, $context);
        return $this;
    }

    public function addContext(string $key, mixed $value): self
    {
        $this->context[$key] = $value;
        return $this;
    }

    public function clearContext(): self
    {
        $this->context = [];
        return $this;
    }

    public function info(string $message, array $context = []): void
    {
        $this->logger->info($message, $this->mergeContext($context));
    }

    public function warning(string $message, array $context = []): void
    {
        $this->logger->warning($message, $this->mergeContext($context));
    }

    public function error(string $message, array $context = []): void
    {
        $this->logger->error($message, $this->mergeContext($context));
    }

    public function debug(string $message, array $context = []): void
    {
        $this->logger->debug($message, $this->mergeContext($context));
    }

    public function critical(string $message, array $context = []): void
    {
        $this->logger->critical($message, $this->mergeContext($context));
    }

    public function logRequest(string $method, string $url, int $statusCode, float $duration, array $context = []): void
    {
        $this->info('HTTP Request', array_merge([
            'method' => $method,
            'url' => $url,
            'status_code' => $statusCode,
            'duration_ms' => $duration * 1000,
            'type' => 'http_request',
        ], $context));
    }

    public function logDatabaseQuery(string $query, float $duration, bool $success = true, array $context = []): void
    {
        $this->info('Database Query', array_merge([
            'query' => $query,
            'duration_ms' => $duration * 1000,
            'success' => $success,
            'type' => 'database_query',
        ], $context));
    }

    public function logEvent(string $eventName, array $payload, array $context = []): void
    {
        $this->info('Domain Event', array_merge([
            'event_name' => $eventName,
            'payload' => $payload,
            'type' => 'domain_event',
        ], $context));
    }

    public function logServiceCall(string $serviceName, string $method, float $duration, bool $success = true, array $context = []): void
    {
        $this->info('Service Call', array_merge([
            'service_name' => $serviceName,
            'method' => $method,
            'duration_ms' => $duration * 1000,
            'success' => $success,
            'type' => 'service_call',
        ], $context));
    }

    public function logBusinessEvent(string $eventType, array $data, array $context = []): void
    {
        $this->info('Business Event', array_merge([
            'event_type' => $eventType,
            'data' => $data,
            'type' => 'business_event',
        ], $context));
    }

    private function mergeContext(array $context): array
    {
        return array_merge($this->context, $context, [
            'timestamp' => now()->toISOString(),
            'service' => config('app.name', 'unknown'),
            'environment' => config('app.env', 'unknown'),
            'correlation_id' => request()->header('X-Correlation-ID'),
            'user_id' => auth()->id(),
        ]);
    }
}
