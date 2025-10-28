<?php

namespace App\Http\Controllers;

use App\Gateway\CircuitBreaker\CircuitBreaker;
use App\Gateway\Proxy\HttpProxy;
use App\Gateway\Proxy\RequestTransformer;
use App\Gateway\Proxy\ResponseTransformer;
use App\Gateway\Router\ServiceRouter;
use App\Gateway\RateLimiting\RateLimiter;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

class GatewayController extends Controller
{
    public function __construct(
        private readonly ServiceRouter $router,
        private readonly HttpProxy $proxy,
        private readonly RequestTransformer $requestTransformer,
        private readonly ResponseTransformer $responseTransformer,
        private readonly CircuitBreaker $circuitBreaker,
        private readonly RateLimiter $rateLimiter
    ) {}

    public function proxy(Request $request): Response
    {
        try {
            // Route the request to determine target service
            $routeInfo = $this->router->route($request);
            
            if (!$routeInfo) {
                return response()->json([
                    'error' => 'Not Found',
                    'message' => 'No service found for the requested path',
                ], 404);
            }

            // Check if service is available
            if (!$this->router->isServiceAvailable($routeInfo['service'])) {
                return response()->json([
                    'error' => 'Service Unavailable',
                    'message' => 'The requested service is not available',
                ], 503);
            }

            // Transform request
            $transformedRequest = $this->requestTransformer->transform($request, $routeInfo);

            // Execute request through circuit breaker
            $response = $this->circuitBreaker->execute($routeInfo['service'], function () use ($transformedRequest, $routeInfo) {
                return $this->proxy->proxy(
                    $transformedRequest,
                    $routeInfo['target_url'],
                    $routeInfo['timeout']
                );
            });

            // Transform response
            $transformedResponse = $this->responseTransformer->transform($response, $routeInfo);

            return $transformedResponse;

        } catch (\Exception $e) {
            Log::error('Gateway proxy error', [
                'error' => $e->getMessage(),
                'path' => $request->getPathInfo(),
                'method' => $request->method(),
                'correlation_id' => $request->header('X-Correlation-ID'),
            ]);

            return response()->json([
                'error' => 'Gateway Error',
                'message' => 'An error occurred while processing the request',
            ], 500);
        }
    }

    public function health(): Response
    {
        $serviceHealth = $this->getServiceHealth();
        
        $overallHealth = $this->determineOverallHealth($serviceHealth);
        
        return response()->json([
            'status' => $overallHealth ? 'healthy' : 'degraded',
            'service' => 'api-gateway',
            'version' => '1.0.0',
            'timestamp' => now()->toISOString(),
            'services' => $serviceHealth,
            'circuit_breakers' => $this->getCircuitBreakerStats(),
            'rate_limits' => $this->getRateLimitStats(),
        ], $overallHealth ? 200 : 503);
    }

    public function metrics(): Response
    {
        $metrics = [
            'service' => 'api-gateway',
            'uptime' => time() - $_SERVER['REQUEST_TIME'],
            'memory_usage' => memory_get_usage(true),
            'memory_peak' => memory_get_peak_usage(true),
            'circuit_breakers' => $this->getCircuitBreakerStats(),
            'rate_limits' => $this->getRateLimitStats(),
            'services' => $this->router->getServiceStats(),
        ];

        return response()->json($metrics);
    }

    public function stats(): Response
    {
        return response()->json([
            'gateway' => [
                'version' => '1.0.0',
                'uptime' => time() - $_SERVER['REQUEST_TIME'],
                'memory_usage' => memory_get_usage(true),
                'memory_peak' => memory_get_peak_usage(true),
            ],
            'services' => $this->router->getServiceStats(),
            'circuit_breakers' => $this->getCircuitBreakerStats(),
            'rate_limits' => $this->getRateLimitStats(),
        ]);
    }

    private function getServiceHealth(): array
    {
        $healthUrls = $this->router->getAllServiceHealthUrls();
        $serviceHealth = [];

        foreach ($healthUrls as $service => $url) {
            $health = $this->proxy->healthCheck($url);
            $serviceHealth[$service] = $health;
        }

        return $serviceHealth;
    }

    private function determineOverallHealth(array $serviceHealth): bool
    {
        $criticalServices = ['auth', 'user']; // Define critical services
        $unhealthyServices = 0;

        foreach ($serviceHealth as $service => $health) {
            if ($health['status'] !== 'healthy') {
                $unhealthyServices++;
                
                // If a critical service is unhealthy, overall health is degraded
                if (in_array($service, $criticalServices)) {
                    return false;
                }
            }
        }

        // If more than 50% of services are unhealthy, overall health is degraded
        $totalServices = count($serviceHealth);
        return $unhealthyServices <= ($totalServices / 2);
    }

    private function getCircuitBreakerStats(): array
    {
        $stats = [];
        $services = $this->router->getAllServices();

        foreach (array_keys($services) as $service) {
            $stats[$service] = $this->circuitBreaker->getStats($service);
        }

        return $stats;
    }

    private function getRateLimitStats(): array
    {
        return [
            'memory_usage' => $this->rateLimiter->getStore()->getMemoryUsage(),
            'total_keys' => count($this->rateLimiter->getStore()->getAllKeys()),
        ];
    }
}
