<?php

namespace CompanyName\Microservices\Observability\Metrics;

use Prometheus\CollectorRegistry;
use Prometheus\Counter;
use Prometheus\Gauge;
use Prometheus\Histogram;
use Prometheus\Storage\Redis;

class MetricsCollector
{
    private CollectorRegistry $registry;
    private array $counters = [];
    private array $gauges = [];
    private array $histograms = [];

    public function __construct(
        string $redisHost = 'redis',
        int $redisPort = 6379,
        string $redisPassword = null
    ) {
        $redis = new Redis([
            'host' => $redisHost,
            'port' => $redisPort,
            'password' => $redisPassword,
        ]);

        $this->registry = new CollectorRegistry($redis);
    }

    public function incrementCounter(string $name, array $labels = [], int $value = 1): void
    {
        $counter = $this->getOrCreateCounter($name);
        $counter->incBy($value, $labels);
    }

    public function recordGauge(string $name, float $value, array $labels = []): void
    {
        $gauge = $this->getOrCreateGauge($name);
        $gauge->set($value, $labels);
    }

    public function recordHistogram(string $name, float $value, array $labels = []): void
    {
        $histogram = $this->getOrCreateHistogram($name);
        $histogram->observe($value, $labels);
    }

    public function recordHttpRequest(string $method, string $path, int $statusCode, float $duration): void
    {
        $labels = [
            'method' => $method,
            'path' => $path,
            'status_code' => (string) $statusCode,
        ];

        $this->incrementCounter('http_requests_total', $labels);
        $this->recordHistogram('http_request_duration_seconds', $duration, $labels);
    }

    public function recordDatabaseQuery(string $query, float $duration, bool $success = true): void
    {
        $labels = [
            'query_type' => $this->getQueryType($query),
            'success' => $success ? 'true' : 'false',
        ];

        $this->incrementCounter('database_queries_total', $labels);
        $this->recordHistogram('database_query_duration_seconds', $duration, $labels);
    }

    public function recordQueueJob(string $jobName, float $duration, bool $success = true): void
    {
        $labels = [
            'job_name' => $jobName,
            'success' => $success ? 'true' : 'false',
        ];

        $this->incrementCounter('queue_jobs_processed_total', $labels);
        $this->recordHistogram('queue_job_duration_seconds', $duration, $labels);
    }

    public function recordMemoryUsage(): void
    {
        $this->recordGauge('memory_usage_bytes', memory_get_usage(true));
        $this->recordGauge('memory_peak_bytes', memory_get_peak_usage(true));
    }

    public function recordActiveConnections(int $count): void
    {
        $this->recordGauge('active_connections', $count);
    }

    public function export(): string
    {
        return $this->registry->getMetricFamilySamples();
    }

    private function getOrCreateCounter(string $name): Counter
    {
        if (!isset($this->counters[$name])) {
            $this->counters[$name] = $this->registry->getOrRegisterCounter(
                'microservices',
                $name,
                'Counter for ' . $name,
                []
            );
        }

        return $this->counters[$name];
    }

    private function getOrCreateGauge(string $name): Gauge
    {
        if (!isset($this->gauges[$name])) {
            $this->gauges[$name] = $this->registry->getOrRegisterGauge(
                'microservices',
                $name,
                'Gauge for ' . $name,
                []
            );
        }

        return $this->gauges[$name];
    }

    private function getOrCreateHistogram(string $name): Histogram
    {
        if (!isset($this->histograms[$name])) {
            $this->histograms[$name] = $this->registry->getOrRegisterHistogram(
                'microservices',
                $name,
                'Histogram for ' . $name,
                [],
                [0.1, 0.5, 1.0, 2.5, 5.0, 10.0] // Buckets in seconds
            );
        }

        return $this->histograms[$name];
    }

    private function getQueryType(string $query): string
    {
        $query = strtoupper(trim($query));
        
        if (str_starts_with($query, 'SELECT')) return 'SELECT';
        if (str_starts_with($query, 'INSERT')) return 'INSERT';
        if (str_starts_with($query, 'UPDATE')) return 'UPDATE';
        if (str_starts_with($query, 'DELETE')) return 'DELETE';
        
        return 'OTHER';
    }
}
