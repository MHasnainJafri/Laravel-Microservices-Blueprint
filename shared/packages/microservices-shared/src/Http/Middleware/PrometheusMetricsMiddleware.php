<?php

namespace CompanyName\Microservices\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use CompanyName\Microservices\Observability\Metrics\EnhancedMetricsCollector;
use Illuminate\Support\Facades\Log;

/**
 * Prometheus Metrics Middleware
 * 
 * Automatically collects HTTP request metrics for Prometheus
 */
class PrometheusMetricsMiddleware
{
    private EnhancedMetricsCollector $metricsCollector;

    public function __construct(EnhancedMetricsCollector $metricsCollector)
    {
        $this->metricsCollector = $metricsCollector;
    }

    /**
     * Handle an incoming request
     */
    public function handle(Request $request, Closure $next)
    {
        $startTime = microtime(true);
        
        // Process the request
        $response = $next($request);
        
        // Calculate metrics
        $duration = microtime(true) - $startTime;
        $method = $request->method();
        $route = $this->getRouteName($request);
        $statusCode = $response->getStatusCode();
        $responseSize = $this->getResponseSize($response);
        
        // Record metrics
        $this->metricsCollector->recordHttpRequest(
            $method,
            $route,
            $statusCode,
            $duration,
            $responseSize
        );
        
        // Record additional metrics based on status code
        if ($statusCode >= 400) {
            $this->recordErrorMetrics($statusCode, $route);
        }
        
        // Record performance metrics
        $this->recordPerformanceMetrics($route, $duration);
        
        return $response;
    }

    /**
     * Get route name for metrics
     */
    private function getRouteName(Request $request): string
    {
        $route = $request->route();
        
        if (!$route) {
            return 'unknown';
        }
        
        $routeName = $route->getName();
        
        if ($routeName) {
            return $routeName;
        }
        
        // Fallback to URI pattern
        $uri = $request->getRequestUri();
        $path = parse_url($uri, PHP_URL_PATH);
        
        // Normalize path for metrics (replace IDs with placeholders)
        $path = preg_replace('/\/\d+/', '/{id}', $path);
        $path = preg_replace('/\/[a-f0-9-]{36}/', '/{uuid}', $path); // UUIDs
        
        return $path ?: 'unknown';
    }

    /**
     * Get response size in bytes
     */
    private function getResponseSize($response): int
    {
        if ($response instanceof Response) {
            $content = $response->getContent();
            return strlen($content);
        }
        
        return 0;
    }

    /**
     * Record error metrics
     */
    private function recordErrorMetrics(int $statusCode, string $route): void
    {
        $errorType = $this->getErrorType($statusCode);
        $severity = $this->getSeverity($statusCode);
        
        $this->metricsCollector->recordError($errorType, $severity);
        
        // Log error for debugging
        Log::warning('HTTP error recorded', [
            'status_code' => $statusCode,
            'route' => $route,
            'error_type' => $errorType,
            'severity' => $severity,
        ]);
    }

    /**
     * Record performance metrics
     */
    private function recordPerformanceMetrics(string $route, float $duration): void
    {
        // Record response time percentiles
        $this->metricsCollector->observeSummary('response_time_seconds', ['endpoint' => $route], $duration);
        
        // Record throughput (requests per second)
        $this->metricsCollector->incrementCounter('requests_total', ['endpoint' => $route]);
    }

    /**
     * Get error type from status code
     */
    private function getErrorType(int $statusCode): string
    {
        return match (true) {
            $statusCode >= 500 => 'server_error',
            $statusCode >= 400 => 'client_error',
            $statusCode >= 300 => 'redirection',
            default => 'unknown',
        };
    }

    /**
     * Get severity from status code
     */
    private function getSeverity(int $statusCode): string
    {
        return match (true) {
            $statusCode >= 500 => 'critical',
            $statusCode >= 400 => 'warning',
            $statusCode >= 300 => 'info',
            default => 'info',
        };
    }
}
