<?php

namespace CompanyName\Microservices\Observability\Metrics;

use Prometheus\CollectorRegistry;
use Prometheus\Counter;
use Prometheus\Gauge;
use Prometheus\Histogram;
use Prometheus\Summary;
use Illuminate\Support\Facades\Log;

/**
 * Enhanced Metrics Collector for Prometheus
 * 
 * Provides comprehensive metrics collection for microservices including:
 * - HTTP request metrics
 * - Business metrics
 * - System metrics
 * - Custom application metrics
 */
class EnhancedMetricsCollector
{
    private CollectorRegistry $registry;
    private array $counters = [];
    private array $gauges = [];
    private array $histograms = [];
    private array $summaries = [];
    private string $serviceName;
    private string $serviceVersion;
    private string $environment;

    public function __construct(
        string $serviceName,
        string $serviceVersion = '1.0.0',
        string $environment = 'production'
    ) {
        $this->serviceName = $serviceName;
        $this->serviceVersion = $serviceVersion;
        $this->environment = $environment;
        $this->registry = new CollectorRegistry();
        
        $this->initializeDefaultMetrics();
    }

    /**
     * Initialize default metrics for all services
     */
    private function initializeDefaultMetrics(): void
    {
        // HTTP Request Metrics
        $this->registerCounter('http_requests_total', 'Total number of HTTP requests', ['method', 'route', 'status_code', 'service']);
        $this->registerHistogram('http_request_duration_seconds', 'HTTP request duration in seconds', ['method', 'route', 'service'], [0.1, 0.5, 1, 2, 5, 10]);
        $this->registerHistogram('http_response_size_bytes', 'HTTP response size in bytes', ['method', 'route', 'service'], [100, 1000, 10000, 100000, 1000000]);
        
        // Business Metrics
        $this->registerCounter('user_registrations_total', 'Total number of user registrations', ['service']);
        $this->registerCounter('user_logins_total', 'Total number of user logins', ['service', 'method']);
        $this->registerCounter('user_logouts_total', 'Total number of user logouts', ['service']);
        $this->registerCounter('orders_created_total', 'Total number of orders created', ['service']);
        $this->registerCounter('payments_processed_total', 'Total number of payments processed', ['service', 'status']);
        
        // System Metrics
        $this->registerGauge('active_connections', 'Number of active database connections', ['service']);
        $this->registerGauge('queue_size', 'Number of jobs in queue', ['service', 'queue']);
        $this->registerGauge('cache_hit_ratio', 'Cache hit ratio', ['service', 'cache_type']);
        $this->registerGauge('memory_usage_bytes', 'Memory usage in bytes', ['service']);
        $this->registerGauge('cpu_usage_percent', 'CPU usage percentage', ['service']);
        
        // Circuit Breaker Metrics
        $this->registerGauge('circuit_breaker_state', 'Circuit breaker state (0=closed, 1=open, 2=half-open)', ['service', 'target_service']);
        $this->registerCounter('circuit_breaker_failures_total', 'Total number of circuit breaker failures', ['service', 'target_service']);
        $this->registerCounter('circuit_breaker_successes_total', 'Total number of circuit breaker successes', ['service', 'target_service']);
        
        // Event Metrics
        $this->registerCounter('events_published_total', 'Total number of events published', ['service', 'event_type']);
        $this->registerCounter('events_consumed_total', 'Total number of events consumed', ['service', 'event_type']);
        $this->registerCounter('event_processing_failures_total', 'Total number of event processing failures', ['service', 'event_type']);
        
        // Database Metrics
        $this->registerCounter('database_queries_total', 'Total number of database queries', ['service', 'operation']);
        $this->registerHistogram('database_query_duration_seconds', 'Database query duration in seconds', ['service', 'operation'], [0.01, 0.1, 0.5, 1, 2, 5]);
        $this->registerCounter('database_connection_errors_total', 'Total number of database connection errors', ['service']);
        
        // Cache Metrics
        $this->registerCounter('cache_operations_total', 'Total number of cache operations', ['service', 'operation', 'result']);
        $this->registerHistogram('cache_operation_duration_seconds', 'Cache operation duration in seconds', ['service', 'operation'], [0.001, 0.01, 0.1, 0.5, 1]);
        
        // External Service Metrics
        $this->registerCounter('external_service_requests_total', 'Total number of external service requests', ['service', 'target_service', 'status']);
        $this->registerHistogram('external_service_duration_seconds', 'External service request duration in seconds', ['service', 'target_service'], [0.1, 0.5, 1, 2, 5, 10]);
        
        // Error Metrics
        $this->registerCounter('errors_total', 'Total number of errors', ['service', 'error_type', 'severity']);
        $this->registerCounter('exceptions_total', 'Total number of exceptions', ['service', 'exception_type']);
        
        // Performance Metrics
        $this->registerGauge('response_time_p95', '95th percentile response time', ['service', 'endpoint']);
        $this->registerGauge('response_time_p99', '99th percentile response time', ['service', 'endpoint']);
        $this->registerGauge('throughput_rps', 'Requests per second', ['service', 'endpoint']);
    }

    /**
     * Register a counter metric
     */
    public function registerCounter(string $name, string $help, array $labels = []): Counter
    {
        $key = $this->getMetricKey($name, $labels);
        if (!isset($this->counters[$key])) {
            $this->counters[$key] = $this->registry->getOrRegisterCounter(
                $this->serviceName,
                $name,
                $help,
                $labels
            );
        }
        return $this->counters[$key];
    }

    /**
     * Register a gauge metric
     */
    public function registerGauge(string $name, string $help, array $labels = []): Gauge
    {
        $key = $this->getMetricKey($name, $labels);
        if (!isset($this->gauges[$key])) {
            $this->gauges[$key] = $this->registry->getOrRegisterGauge(
                $this->serviceName,
                $name,
                $help,
                $labels
            );
        }
        return $this->gauges[$key];
    }

    /**
     * Register a histogram metric
     */
    public function registerHistogram(string $name, string $help, array $labels = [], array $buckets = null): Histogram
    {
        $key = $this->getMetricKey($name, $labels);
        if (!isset($this->histograms[$key])) {
            $this->histograms[$key] = $this->registry->getOrRegisterHistogram(
                $this->serviceName,
                $name,
                $help,
                $labels,
                $buckets
            );
        }
        return $this->histograms[$key];
    }

    /**
     * Register a summary metric
     */
    public function registerSummary(string $name, string $help, array $labels = []): Summary
    {
        $key = $this->getMetricKey($name, $labels);
        if (!isset($this->summaries[$key])) {
            $this->summaries[$key] = $this->registry->getOrRegisterSummary(
                $this->serviceName,
                $name,
                $help,
                $labels
            );
        }
        return $this->summaries[$key];
    }

    /**
     * Increment a counter
     */
    public function incrementCounter(string $name, array $labels = [], float $value = 1): void
    {
        try {
            $counter = $this->getCounter($name, $labels);
            $counter->incBy($value, $this->addServiceLabels($labels));
        } catch (\Exception $e) {
            Log::warning('Failed to increment counter', [
                'metric' => $name,
                'labels' => $labels,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Set a gauge value
     */
    public function setGauge(string $name, array $labels = [], float $value = 0): void
    {
        try {
            $gauge = $this->getGauge($name, $labels);
            $gauge->set($value, $this->addServiceLabels($labels));
        } catch (\Exception $e) {
            Log::warning('Failed to set gauge', [
                'metric' => $name,
                'labels' => $labels,
                'value' => $value,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Observe a histogram value
     */
    public function observeHistogram(string $name, array $labels = [], float $value = 0): void
    {
        try {
            $histogram = $this->getHistogram($name, $labels);
            $histogram->observe($value, $this->addServiceLabels($labels));
        } catch (\Exception $e) {
            Log::warning('Failed to observe histogram', [
                'metric' => $name,
                'labels' => $labels,
                'value' => $value,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Observe a summary value
     */
    public function observeSummary(string $name, array $labels = [], float $value = 0): void
    {
        try {
            $summary = $this->getSummary($name, $labels);
            $summary->observe($value, $this->addServiceLabels($labels));
        } catch (\Exception $e) {
            Log::warning('Failed to observe summary', [
                'metric' => $name,
                'labels' => $labels,
                'value' => $value,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Record HTTP request metrics
     */
    public function recordHttpRequest(string $method, string $route, int $statusCode, float $duration, int $responseSize = 0): void
    {
        $labels = [
            'method' => $method,
            'route' => $route,
            'status_code' => (string) $statusCode,
        ];

        $this->incrementCounter('http_requests_total', $labels);
        $this->observeHistogram('http_request_duration_seconds', $labels, $duration);
        
        if ($responseSize > 0) {
            $this->observeHistogram('http_response_size_bytes', $labels, $responseSize);
        }
    }

    /**
     * Record business metrics
     */
    public function recordUserRegistration(): void
    {
        $this->incrementCounter('user_registrations_total');
    }

    public function recordUserLogin(string $method = 'password'): void
    {
        $this->incrementCounter('user_logins_total', ['method' => $method]);
    }

    public function recordUserLogout(): void
    {
        $this->incrementCounter('user_logouts_total');
    }

    public function recordOrderCreated(): void
    {
        $this->incrementCounter('orders_created_total');
    }

    public function recordPaymentProcessed(string $status = 'success'): void
    {
        $this->incrementCounter('payments_processed_total', ['status' => $status]);
    }

    /**
     * Record system metrics
     */
    public function recordActiveConnections(int $count): void
    {
        $this->setGauge('active_connections', [], $count);
    }

    public function recordQueueSize(string $queue, int $size): void
    {
        $this->setGauge('queue_size', ['queue' => $queue], $size);
    }

    public function recordCacheHitRatio(string $cacheType, float $ratio): void
    {
        $this->setGauge('cache_hit_ratio', ['cache_type' => $cacheType], $ratio);
    }

    public function recordMemoryUsage(int $bytes): void
    {
        $this->setGauge('memory_usage_bytes', [], $bytes);
    }

    public function recordCpuUsage(float $percent): void
    {
        $this->setGauge('cpu_usage_percent', [], $percent);
    }

    /**
     * Record circuit breaker metrics
     */
    public function recordCircuitBreakerState(string $targetService, string $state): void
    {
        $stateValue = match ($state) {
            'closed' => 0,
            'open' => 1,
            'half-open' => 2,
            default => 0,
        };
        
        $this->setGauge('circuit_breaker_state', ['target_service' => $targetService], $stateValue);
    }

    public function recordCircuitBreakerFailure(string $targetService): void
    {
        $this->incrementCounter('circuit_breaker_failures_total', ['target_service' => $targetService]);
    }

    public function recordCircuitBreakerSuccess(string $targetService): void
    {
        $this->incrementCounter('circuit_breaker_successes_total', ['target_service' => $targetService]);
    }

    /**
     * Record event metrics
     */
    public function recordEventPublished(string $eventType): void
    {
        $this->incrementCounter('events_published_total', ['event_type' => $eventType]);
    }

    public function recordEventConsumed(string $eventType): void
    {
        $this->incrementCounter('events_consumed_total', ['event_type' => $eventType]);
    }

    public function recordEventProcessingFailure(string $eventType): void
    {
        $this->incrementCounter('event_processing_failures_total', ['event_type' => $eventType]);
    }

    /**
     * Record database metrics
     */
    public function recordDatabaseQuery(string $operation, float $duration): void
    {
        $labels = ['operation' => $operation];
        $this->incrementCounter('database_queries_total', $labels);
        $this->observeHistogram('database_query_duration_seconds', $labels, $duration);
    }

    public function recordDatabaseConnectionError(): void
    {
        $this->incrementCounter('database_connection_errors_total');
    }

    /**
     * Record cache metrics
     */
    public function recordCacheOperation(string $operation, string $result, float $duration): void
    {
        $labels = ['operation' => $operation, 'result' => $result];
        $this->incrementCounter('cache_operations_total', $labels);
        $this->observeHistogram('cache_operation_duration_seconds', $labels, $duration);
    }

    /**
     * Record external service metrics
     */
    public function recordExternalServiceRequest(string $targetService, string $status, float $duration): void
    {
        $labels = ['target_service' => $targetService, 'status' => $status];
        $this->incrementCounter('external_service_requests_total', $labels);
        $this->observeHistogram('external_service_duration_seconds', $labels, $duration);
    }

    /**
     * Record error metrics
     */
    public function recordError(string $errorType, string $severity = 'error'): void
    {
        $this->incrementCounter('errors_total', ['error_type' => $errorType, 'severity' => $severity]);
    }

    public function recordException(string $exceptionType): void
    {
        $this->incrementCounter('exceptions_total', ['exception_type' => $exceptionType]);
    }

    /**
     * Export metrics in Prometheus format
     */
    public function export(): string
    {
        try {
            $renderer = new \Prometheus\RenderTextFormat();
            return $renderer->render($this->registry->getMetricFamilySamples());
        } catch (\Exception $e) {
            Log::error('Failed to export metrics', [
                'error' => $e->getMessage(),
            ]);
            return '';
        }
    }

    /**
     * Get counter by name and labels
     */
    private function getCounter(string $name, array $labels): Counter
    {
        $key = $this->getMetricKey($name, $labels);
        if (!isset($this->counters[$key])) {
            $this->registerCounter($name, "Counter metric: {$name}", $labels);
        }
        return $this->counters[$key];
    }

    /**
     * Get gauge by name and labels
     */
    private function getGauge(string $name, array $labels): Gauge
    {
        $key = $this->getMetricKey($name, $labels);
        if (!isset($this->gauges[$key])) {
            $this->registerGauge($name, "Gauge metric: {$name}", $labels);
        }
        return $this->gauges[$key];
    }

    /**
     * Get histogram by name and labels
     */
    private function getHistogram(string $name, array $labels): Histogram
    {
        $key = $this->getMetricKey($name, $labels);
        if (!isset($this->histograms[$key])) {
            $this->registerHistogram($name, "Histogram metric: {$name}", $labels);
        }
        return $this->histograms[$key];
    }

    /**
     * Get summary by name and labels
     */
    private function getSummary(string $name, array $labels): Summary
    {
        $key = $this->getMetricKey($name, $labels);
        if (!isset($this->summaries[$key])) {
            $this->registerSummary($name, "Summary metric: {$name}", $labels);
        }
        return $this->summaries[$key];
    }

    /**
     * Generate metric key for caching
     */
    private function getMetricKey(string $name, array $labels): string
    {
        return $name . '_' . md5(serialize($labels));
    }

    /**
     * Add service labels to metric labels
     */
    private function addServiceLabels(array $labels): array
    {
        return array_merge($labels, [
            'service' => $this->serviceName,
            'version' => $this->serviceVersion,
            'environment' => $this->environment,
        ]);
    }

    /**
     * Get registry for advanced usage
     */
    public function getRegistry(): CollectorRegistry
    {
        return $this->registry;
    }

    /**
     * Get service information
     */
    public function getServiceInfo(): array
    {
        return [
            'service' => $this->serviceName,
            'version' => $this->serviceVersion,
            'environment' => $this->environment,
        ];
    }
}
