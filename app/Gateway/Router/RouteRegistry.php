<?php

namespace App\Gateway\Router;

use Illuminate\Support\Facades\Log;

class RouteRegistry
{
    private array $services = [];
    private array $routes = [];

    public function __construct()
    {
        $this->loadServices();
        $this->loadRoutes();
    }

    public function getService(string $path): ?string
    {
        // Find the longest matching route
        $matchedService = null;
        $longestMatch = 0;

        foreach ($this->routes as $route => $service) {
            if (str_starts_with($path, $route) && strlen($route) > $longestMatch) {
                $matchedService = $service;
                $longestMatch = strlen($route);
            }
        }

        return $matchedService;
    }

    public function getServiceConfig(string $service): ?array
    {
        return $this->services[$service] ?? null;
    }

    public function getAllServices(): array
    {
        return $this->services;
    }

    public function getAllRoutes(): array
    {
        return $this->routes;
    }

    public function isPublicRoute(string $path): bool
    {
        return in_array($path, RouteDefinitions::getPublicRoutes());
    }

    public function getServiceUrl(string $service): ?string
    {
        $config = $this->getServiceConfig($service);
        return $config['url'] ?? null;
    }

    public function getServiceTimeout(string $service): int
    {
        $config = $this->getServiceConfig($service);
        return $config['timeout'] ?? 30;
    }

    public function getServiceRetries(string $service): int
    {
        $config = $this->getServiceConfig($service);
        return $config['retries'] ?? 3;
    }

    public function getTargetUrl(string $service, string $path): ?string
    {
        $serviceUrl = $this->getServiceUrl($service);
        if (!$serviceUrl) {
            return null;
        }

        // Remove the service prefix from the path
        $serviceConfig = $this->getServiceConfig($service);
        $prefix = $serviceConfig['prefix'] ?? '';
        
        if ($prefix && str_starts_with($path, $prefix)) {
            $targetPath = substr($path, strlen($prefix));
        } else {
            $targetPath = $path;
        }

        return rtrim($serviceUrl, '/') . '/' . ltrim($targetPath, '/');
    }

    private function loadServices(): void
    {
        $this->services = RouteDefinitions::getServiceMap();
        
        Log::info('Route registry loaded services', [
            'services' => array_keys($this->services),
        ]);
    }

    private function loadRoutes(): void
    {
        $this->routes = RouteDefinitions::getRouteMap();
        
        Log::info('Route registry loaded routes', [
            'routes' => $this->routes,
        ]);
    }

    public function refresh(): void
    {
        $this->loadServices();
        $this->loadRoutes();
        
        Log::info('Route registry refreshed');
    }
}
