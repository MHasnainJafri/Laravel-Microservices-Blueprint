<?php

namespace App\Gateway\Router;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ServiceRouter
{
    public function __construct(
        private readonly RouteRegistry $registry
    ) {}

    public function route(Request $request): ?array
    {
        $path = $request->getPathInfo();
        
        Log::debug('Routing request', [
            'path' => $path,
            'method' => $request->method(),
        ]);

        $service = $this->registry->getService($path);
        
        if (!$service) {
            Log::warning('No service found for path', [
                'path' => $path,
            ]);
            return null;
        }

        $serviceConfig = $this->registry->getServiceConfig($service);
        $targetUrl = $this->registry->getTargetUrl($service, $path);

        if (!$targetUrl) {
            Log::error('Failed to build target URL', [
                'service' => $service,
                'path' => $path,
            ]);
            return null;
        }

        $routeInfo = [
            'service' => $service,
            'target_url' => $targetUrl,
            'timeout' => $this->registry->getServiceTimeout($service),
            'retries' => $this->registry->getServiceRetries($service),
            'is_public' => $this->registry->isPublicRoute($path),
            'original_path' => $path,
            'service_config' => $serviceConfig,
        ];

        Log::info('Request routed', [
            'service' => $service,
            'target_url' => $targetUrl,
            'is_public' => $routeInfo['is_public'],
        ]);

        return $routeInfo;
    }

    public function getServiceHealth(string $service): ?string
    {
        $serviceUrl = $this->registry->getServiceUrl($service);
        if (!$serviceUrl) {
            return null;
        }

        return rtrim($serviceUrl, '/') . '/health';
    }

    public function getAllServiceHealthUrls(): array
    {
        $healthUrls = [];
        
        foreach ($this->registry->getAllServices() as $service => $config) {
            $healthUrl = $this->getServiceHealth($service);
            if ($healthUrl) {
                $healthUrls[$service] = $healthUrl;
            }
        }

        return $healthUrls;
    }

    public function isServiceAvailable(string $service): bool
    {
        $serviceConfig = $this->registry->getServiceConfig($service);
        return $serviceConfig !== null;
    }

    public function getServiceStats(): array
    {
        $services = $this->registry->getAllServices();
        $routes = $this->registry->getAllRoutes();
        
        return [
            'total_services' => count($services),
            'total_routes' => count($routes),
            'services' => array_keys($services),
            'routes' => $routes,
        ];
    }
}
