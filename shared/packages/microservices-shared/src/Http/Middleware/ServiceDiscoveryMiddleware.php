<?php

namespace CompanyName\Microservices\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use CompanyName\Microservices\Http\Clients\EnhancedServiceClientFactory;

/**
 * Service Discovery Middleware
 * 
 * Automatically registers the current service with the service registry
 * and handles service discovery for inter-service communication
 */
class ServiceDiscoveryMiddleware
{
    private string $serviceName;
    private string $serviceUrl;
    private int $servicePort;
    private array $serviceMetadata;

    public function __construct()
    {
        $this->serviceName = config('app.name', 'unknown-service');
        $this->serviceUrl = config('app.url', 'http://localhost');
        $this->servicePort = parse_url($this->serviceUrl, PHP_URL_PORT) ?? 8000;
        $this->serviceMetadata = [
            'version' => config('app.version', '1.0.0'),
            'environment' => config('app.env', 'production'),
            'health_check_path' => '/health',
            'metrics_path' => '/metrics',
        ];
    }

    /**
     * Handle an incoming request
     */
    public function handle(Request $request, Closure $next)
    {
        // Register service on first request
        $this->registerService();

        // Add service discovery headers
        $request->headers->set('X-Service-Name', $this->serviceName);
        $request->headers->set('X-Service-Version', $this->serviceMetadata['version']);
        $request->headers->set('X-Service-Environment', $this->serviceMetadata['environment']);

        $response = $next($request);

        // Add service discovery headers to response
        $response->headers->set('X-Service-Name', $this->serviceName);
        $response->headers->set('X-Service-Version', $this->serviceMetadata['version']);
        $response->headers->set('X-Service-Environment', $this->serviceMetadata['environment']);

        return $response;
    }

    /**
     * Register service with service registry
     */
    private function registerService(): void
    {
        try {
            // Register locally
            EnhancedServiceClientFactory::registerService(
                $this->serviceName,
                $this->serviceUrl,
                $this->serviceMetadata
            );

            // Register with Consul if available
            $this->registerWithConsul();

            Log::info('Service registered', [
                'service' => $this->serviceName,
                'url' => $this->serviceUrl,
                'metadata' => $this->serviceMetadata,
            ]);

        } catch (\Exception $e) {
            Log::error('Service registration failed', [
                'service' => $this->serviceName,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Register service with Consul
     */
    private function registerWithConsul(): void
    {
        $consulUrl = env('CONSUL_URL');
        if (!$consulUrl) {
            return;
        }

        try {
            $client = new \GuzzleHttp\Client(['timeout' => 5]);
            
            $serviceData = [
                'ID' => $this->serviceName,
                'Name' => $this->serviceName,
                'Address' => parse_url($this->serviceUrl, PHP_URL_HOST),
                'Port' => $this->servicePort,
                'Tags' => [
                    'version=' . $this->serviceMetadata['version'],
                    'environment=' . $this->serviceMetadata['environment'],
                ],
                'Check' => [
                    'HTTP' => "{$this->serviceUrl}/health",
                    'Interval' => '10s',
                    'Timeout' => '5s',
                ],
                'Meta' => $this->serviceMetadata,
            ];

            $response = $client->put("{$consulUrl}/v1/agent/service/register", [
                'json' => $serviceData,
            ]);

            if ($response->getStatusCode() === 200) {
                Log::info('Service registered with Consul', [
                    'service' => $this->serviceName,
                    'consul_url' => $consulUrl,
                ]);
            }

        } catch (\Exception $e) {
            Log::warning('Consul registration failed', [
                'service' => $this->serviceName,
                'consul_url' => $consulUrl,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Unregister service from Consul
     */
    public function unregisterFromConsul(): void
    {
        $consulUrl = env('CONSUL_URL');
        if (!$consulUrl) {
            return;
        }

        try {
            $client = new \GuzzleHttp\Client(['timeout' => 5]);
            $response = $client->put("{$consulUrl}/v1/agent/service/deregister/{$this->serviceName}");

            if ($response->getStatusCode() === 200) {
                Log::info('Service unregistered from Consul', [
                    'service' => $this->serviceName,
                ]);
            }

        } catch (\Exception $e) {
            Log::warning('Consul unregistration failed', [
                'service' => $this->serviceName,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
