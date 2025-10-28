<?php

namespace CompanyName\Microservices\Http\Clients;

use CompanyName\Microservices\Http\Clients\AbstractServiceClient;

class ServiceClientFactory
{
    private static array $clients = [];

    public static function create(string $serviceName, array $config = []): AbstractServiceClient
    {
        $serviceUrl = self::getServiceUrl($serviceName, $config);
        
        if (!isset(self::$clients[$serviceName])) {
            self::$clients[$serviceName] = new class($serviceUrl, $config) extends AbstractServiceClient {
                // Concrete implementation
            };
        }

        return self::$clients[$serviceName];
    }

    public static function getServiceUrl(string $serviceName, array $config = []): string
    {
        // Service discovery logic
        $serviceUrls = [
            'auth-service' => $config['auth_service_url'] ?? 'http://auth-service:8001',
            'user-service' => $config['user_service_url'] ?? 'http://user-service:8002',
            'order-service' => $config['order_service_url'] ?? 'http://order-service:8003',
            'payment-service' => $config['payment_service_url'] ?? 'http://payment-service:8004',
            'notification-service' => $config['notification_service_url'] ?? 'http://notification-service:8005',
        ];

        return $serviceUrls[$serviceName] ?? throw new \InvalidArgumentException("Unknown service: {$serviceName}");
    }

    public static function getAuthServiceClient(array $config = []): AbstractServiceClient
    {
        return self::create('auth-service', $config);
    }

    public static function getUserServiceClient(array $config = []): AbstractServiceClient
    {
        return self::create('user-service', $config);
    }

    public static function getOrderServiceClient(array $config = []): AbstractServiceClient
    {
        return self::create('order-service', $config);
    }

    public static function getPaymentServiceClient(array $config = []): AbstractServiceClient
    {
        return self::create('payment-service', $config);
    }

    public static function getNotificationServiceClient(array $config = []): AbstractServiceClient
    {
        return self::create('notification-service', $config);
    }

    public static function clearCache(): void
    {
        self::$clients = [];
    }
}
