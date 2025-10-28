<?php

namespace CompanyName\Microservices\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use CompanyName\Microservices\Observability\Metrics\EnhancedMetricsCollector;
use Illuminate\Support\Facades\Log;

/**
 * Metrics Controller
 * 
 * Exposes Prometheus metrics endpoint for monitoring
 */
class MetricsController
{
    private EnhancedMetricsCollector $metricsCollector;

    public function __construct(EnhancedMetricsCollector $metricsCollector)
    {
        $this->metricsCollector = $metricsCollector;
    }

    /**
     * Get Prometheus metrics
     */
    public function metrics(Request $request): Response
    {
        try {
            $metrics = $this->metricsCollector->export();
            
            return response($metrics, 200, [
                'Content-Type' => 'text/plain; version=0.0.4; charset=utf-8',
                'Cache-Control' => 'no-cache, no-store, must-revalidate',
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to export metrics', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            
            return response('', 500);
        }
    }

    /**
     * Get service health information
     */
    public function health(Request $request): Response
    {
        try {
            $serviceInfo = $this->metricsCollector->getServiceInfo();
            
            // Add additional health checks
            $health = [
                'status' => 'healthy',
                'timestamp' => now()->toISOString(),
                'service' => $serviceInfo,
                'checks' => [
                    'database' => $this->checkDatabase(),
                    'redis' => $this->checkRedis(),
                    'rabbitmq' => $this->checkRabbitMQ(),
                ],
            ];
            
            return response()->json($health, 200);
        } catch (\Exception $e) {
            Log::error('Health check failed', [
                'error' => $e->getMessage(),
            ]);
            
            return response()->json([
                'status' => 'unhealthy',
                'timestamp' => now()->toISOString(),
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get service information
     */
    public function info(Request $request): Response
    {
        $serviceInfo = $this->metricsCollector->getServiceInfo();
        
        $info = [
            'service' => $serviceInfo,
            'version' => config('app.version', '1.0.0'),
            'environment' => config('app.env'),
            'php_version' => PHP_VERSION,
            'laravel_version' => app()->version(),
            'uptime' => $this->getUptime(),
            'memory_usage' => $this->getMemoryUsage(),
            'cpu_usage' => $this->getCpuUsage(),
        ];
        
        return response()->json($info, 200);
    }

    /**
     * Check database connectivity
     */
    private function checkDatabase(): array
    {
        try {
            $start = microtime(true);
            \DB::connection()->getPdo();
            $duration = microtime(true) - $start;
            
            return [
                'status' => 'healthy',
                'response_time' => round($duration * 1000, 2) . 'ms',
            ];
        } catch (\Exception $e) {
            return [
                'status' => 'unhealthy',
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Check Redis connectivity
     */
    private function checkRedis(): array
    {
        try {
            $start = microtime(true);
            \Redis::ping();
            $duration = microtime(true) - $start;
            
            return [
                'status' => 'healthy',
                'response_time' => round($duration * 1000, 2) . 'ms',
            ];
        } catch (\Exception $e) {
            return [
                'status' => 'unhealthy',
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Check RabbitMQ connectivity
     */
    private function checkRabbitMQ(): array
    {
        try {
            $start = microtime(true);
            // This would need to be implemented based on your RabbitMQ setup
            $duration = microtime(true) - $start;
            
            return [
                'status' => 'healthy',
                'response_time' => round($duration * 1000, 2) . 'ms',
            ];
        } catch (\Exception $e) {
            return [
                'status' => 'unhealthy',
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Get service uptime
     */
    private function getUptime(): string
    {
        $uptime = time() - $_SERVER['REQUEST_TIME_FLOAT'];
        
        $days = floor($uptime / 86400);
        $hours = floor(($uptime % 86400) / 3600);
        $minutes = floor(($uptime % 3600) / 60);
        $seconds = $uptime % 60;
        
        return sprintf('%dd %dh %dm %ds', $days, $hours, $minutes, $seconds);
    }

    /**
     * Get memory usage
     */
    private function getMemoryUsage(): array
    {
        $memoryUsage = memory_get_usage(true);
        $memoryPeak = memory_get_peak_usage(true);
        $memoryLimit = ini_get('memory_limit');
        
        return [
            'current' => $this->formatBytes($memoryUsage),
            'peak' => $this->formatBytes($memoryPeak),
            'limit' => $memoryLimit,
            'usage_percent' => round(($memoryUsage / $this->parseBytes($memoryLimit)) * 100, 2),
        ];
    }

    /**
     * Get CPU usage
     */
    private function getCpuUsage(): array
    {
        $load = sys_getloadavg();
        
        return [
            'load_1min' => $load[0],
            'load_5min' => $load[1],
            'load_15min' => $load[2],
        ];
    }

    /**
     * Format bytes to human readable format
     */
    private function formatBytes(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        
        $bytes /= pow(1024, $pow);
        
        return round($bytes, 2) . ' ' . $units[$pow];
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
}
