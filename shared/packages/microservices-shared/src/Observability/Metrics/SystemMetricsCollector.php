<?php

namespace CompanyName\Microservices\Observability\Metrics;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Queue;

/**
 * System Metrics Collector
 * 
 * Collects system-level metrics in the background
 */
class SystemMetricsCollector
{
    private EnhancedMetricsCollector $metricsCollector;
    private bool $running = false;

    public function __construct(EnhancedMetricsCollector $metricsCollector)
    {
        $this->metricsCollector = $metricsCollector;
    }

    /**
     * Start collecting system metrics
     */
    public function start(): void
    {
        if ($this->running) {
            return;
        }

        $this->running = true;
        
        // Collect metrics every 30 seconds
        $this->scheduleMetricsCollection();
    }

    /**
     * Stop collecting system metrics
     */
    public function stop(): void
    {
        $this->running = false;
    }

    /**
     * Schedule metrics collection
     */
    private function scheduleMetricsCollection(): void
    {
        if (!$this->running) {
            return;
        }

        try {
            $this->collectSystemMetrics();
            $this->collectDatabaseMetrics();
            $this->collectCacheMetrics();
            $this->collectQueueMetrics();
            $this->collectMemoryMetrics();
            $this->collectCpuMetrics();
        } catch (\Exception $e) {
            Log::error('Failed to collect system metrics', [
                'error' => $e->getMessage(),
            ]);
        }

        // Schedule next collection
        if ($this->running) {
            \Illuminate\Support\Facades\Artisan::call('schedule:run');
        }
    }

    /**
     * Collect system metrics
     */
    private function collectSystemMetrics(): void
    {
        // Memory usage
        $memoryUsage = memory_get_usage(true);
        $this->metricsCollector->recordMemoryUsage($memoryUsage);

        // Memory peak
        $memoryPeak = memory_get_peak_usage(true);
        $this->metricsCollector->setGauge('memory_peak_bytes', [], $memoryPeak);

        // Memory limit
        $memoryLimit = ini_get('memory_limit');
        $memoryLimitBytes = $this->parseBytes($memoryLimit);
        $this->metricsCollector->setGauge('memory_limit_bytes', [], $memoryLimitBytes);

        // Memory usage percentage
        $memoryUsagePercent = ($memoryUsage / $memoryLimitBytes) * 100;
        $this->metricsCollector->setGauge('memory_usage_percent', [], $memoryUsagePercent);
    }

    /**
     * Collect database metrics
     */
    private function collectDatabaseMetrics(): void
    {
        try {
            // Active connections
            $activeConnections = DB::select('SELECT COUNT(*) as count FROM pg_stat_activity WHERE state = ?', ['active'])[0]->count ?? 0;
            $this->metricsCollector->recordActiveConnections($activeConnections);

            // Database size
            $dbSize = DB::select('SELECT pg_database_size(current_database()) as size')[0]->size ?? 0;
            $this->metricsCollector->setGauge('database_size_bytes', [], $dbSize);

            // Table sizes
            $tableSizes = DB::select('
                SELECT 
                    schemaname,
                    tablename,
                    pg_size_pretty(pg_total_relation_size(schemaname||\'.\'||tablename)) as size,
                    pg_total_relation_size(schemaname||\'.\'||tablename) as size_bytes
                FROM pg_tables 
                WHERE schemaname = \'public\'
                ORDER BY pg_total_relation_size(schemaname||\'.\'||tablename) DESC
                LIMIT 10
            ');

            foreach ($tableSizes as $table) {
                $this->metricsCollector->setGauge('table_size_bytes', [
                    'table' => $table->tablename,
                ], $table->size_bytes);
            }

            // Slow queries
            $slowQueries = DB::select('
                SELECT COUNT(*) as count 
                FROM pg_stat_statements 
                WHERE mean_time > 1000
            ')[0]->count ?? 0;
            
            $this->metricsCollector->setGauge('slow_queries_count', [], $slowQueries);

        } catch (\Exception $e) {
            Log::warning('Failed to collect database metrics', [
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Collect cache metrics
     */
    private function collectCacheMetrics(): void
    {
        try {
            // Redis metrics
            $redisInfo = Redis::info();
            
            // Memory usage
            $redisMemory = $redisInfo['used_memory'] ?? 0;
            $this->metricsCollector->setGauge('redis_memory_bytes', [], $redisMemory);

            // Connected clients
            $redisClients = $redisInfo['connected_clients'] ?? 0;
            $this->metricsCollector->setGauge('redis_connected_clients', [], $redisClients);

            // Hit ratio
            $hits = $redisInfo['keyspace_hits'] ?? 0;
            $misses = $redisInfo['keyspace_misses'] ?? 0;
            $total = $hits + $misses;
            
            if ($total > 0) {
                $hitRatio = ($hits / $total) * 100;
                $this->metricsCollector->recordCacheHitRatio('redis', $hitRatio);
            }

            // Key count
            $keyCount = Redis::dbsize();
            $this->metricsCollector->setGauge('redis_keys_count', [], $keyCount);

            // Expired keys
            $expiredKeys = $redisInfo['expired_keys'] ?? 0;
            $this->metricsCollector->setGauge('redis_expired_keys', [], $expiredKeys);

        } catch (\Exception $e) {
            Log::warning('Failed to collect cache metrics', [
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Collect queue metrics
     */
    private function collectQueueMetrics(): void
    {
        try {
            // Default queue size
            $defaultQueueSize = Queue::size('default');
            $this->metricsCollector->recordQueueSize('default', $defaultQueueSize);

            // Failed jobs
            $failedJobs = DB::table('failed_jobs')->count();
            $this->metricsCollector->setGauge('failed_jobs_count', [], $failedJobs);

            // Pending jobs
            $pendingJobs = DB::table('jobs')->count();
            $this->metricsCollector->setGauge('pending_jobs_count', [], $pendingJobs);

            // Job processing time
            $avgProcessingTime = DB::table('jobs')
                ->where('created_at', '>=', now()->subHour())
                ->avg('processing_time') ?? 0;
            
            $this->metricsCollector->setGauge('avg_job_processing_time_seconds', [], $avgProcessingTime);

        } catch (\Exception $e) {
            Log::warning('Failed to collect queue metrics', [
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Collect memory metrics
     */
    private function collectMemoryMetrics(): void
    {
        // PHP memory usage
        $memoryUsage = memory_get_usage(true);
        $this->metricsCollector->recordMemoryUsage($memoryUsage);

        // Memory peak
        $memoryPeak = memory_get_peak_usage(true);
        $this->metricsCollector->setGauge('memory_peak_bytes', [], $memoryPeak);

        // Memory limit
        $memoryLimit = ini_get('memory_limit');
        $memoryLimitBytes = $this->parseBytes($memoryLimit);
        $this->metricsCollector->setGauge('memory_limit_bytes', [], $memoryLimitBytes);

        // Memory usage percentage
        $memoryUsagePercent = ($memoryUsage / $memoryLimitBytes) * 100;
        $this->metricsCollector->setGauge('memory_usage_percent', [], $memoryUsagePercent);
    }

    /**
     * Collect CPU metrics
     */
    private function collectCpuMetrics(): void
    {
        // System load average
        $load = sys_getloadavg();
        $this->metricsCollector->setGauge('system_load_1min', [], $load[0]);
        $this->metricsCollector->setGauge('system_load_5min', [], $load[1]);
        $this->metricsCollector->setGauge('system_load_15min', [], $load[2]);

        // CPU usage (approximation)
        $cpuUsage = $this->getCpuUsage();
        $this->metricsCollector->recordCpuUsage($cpuUsage);
    }

    /**
     * Get CPU usage percentage
     */
    private function getCpuUsage(): float
    {
        static $lastCpuTime = null;
        static $lastTime = null;

        $cpuTime = $this->getCpuTime();
        $currentTime = microtime(true);

        if ($lastCpuTime !== null && $lastTime !== null) {
            $cpuDiff = $cpuTime - $lastCpuTime;
            $timeDiff = $currentTime - $lastTime;
            
            if ($timeDiff > 0) {
                $cpuUsage = ($cpuDiff / $timeDiff) * 100;
                $lastCpuTime = $cpuTime;
                $lastTime = $currentTime;
                return min(100, max(0, $cpuUsage));
            }
        }

        $lastCpuTime = $cpuTime;
        $lastTime = $currentTime;
        
        return 0;
    }

    /**
     * Get CPU time
     */
    private function getCpuTime(): float
    {
        $stat = file_get_contents('/proc/stat');
        $lines = explode("\n", $stat);
        $cpu = explode(' ', $lines[0]);
        
        $user = $cpu[1] ?? 0;
        $nice = $cpu[2] ?? 0;
        $system = $cpu[3] ?? 0;
        $idle = $cpu[4] ?? 0;
        $iowait = $cpu[5] ?? 0;
        $irq = $cpu[6] ?? 0;
        $softirq = $cpu[7] ?? 0;
        
        return $user + $nice + $system + $idle + $iowait + $irq + $softirq;
    }

    /**
     * Parse memory limit string to bytes
     */
    private function parseBytes(string $memoryLimit): int
    {
        $memoryLimit = trim($memoryLimit);
        $last = strtolower($memoryLimit[strlen($memoryLimit) - 1]);
        $memoryLimit = (int) $memoryLimit;
        
        switch ($last) {
            case 'g':
                $memoryLimit *= 1024;
            case 'm':
                $memoryLimit *= 1024;
            case 'k':
                $memoryLimit *= 1024;
        }
        
        return $memoryLimit;
    }

    /**
     * Check if collector is running
     */
    public function isRunning(): bool
    {
        return $this->running;
    }
}
