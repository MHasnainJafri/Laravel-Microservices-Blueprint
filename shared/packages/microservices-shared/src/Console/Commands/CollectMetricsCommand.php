<?php

namespace CompanyName\Microservices\Console\Commands;

use Illuminate\Console\Command;
use CompanyName\Microservices\Observability\Metrics\SystemMetricsCollector;
use CompanyName\Microservices\Observability\Metrics\EnhancedMetricsCollector;

/**
 * Collect System Metrics Command
 * 
 * Artisan command to collect and export system metrics
 */
class CollectMetricsCommand extends Command
{
    protected $signature = 'metrics:collect 
                            {--export : Export metrics to Prometheus format}
                            {--interval=30 : Collection interval in seconds}
                            {--duration=300 : Total duration to collect metrics in seconds}';

    protected $description = 'Collect system metrics for monitoring';

    private SystemMetricsCollector $systemCollector;
    private EnhancedMetricsCollector $metricsCollector;

    public function __construct(
        SystemMetricsCollector $systemCollector,
        EnhancedMetricsCollector $metricsCollector
    ) {
        parent::__construct();
        $this->systemCollector = $systemCollector;
        $this->metricsCollector = $metricsCollector;
    }

    public function handle(): int
    {
        $export = $this->option('export');
        $interval = (int) $this->option('interval');
        $duration = (int) $this->option('duration');

        $this->info('Starting metrics collection...');
        $this->info("Interval: {$interval}s, Duration: {$duration}s");

        $startTime = time();
        $iteration = 0;

        while ((time() - $startTime) < $duration) {
            $iteration++;
            $this->info("Collection iteration: {$iteration}");

            try {
                // Collect system metrics
                $this->systemCollector->start();
                
                // Collect custom metrics
                $this->collectCustomMetrics();
                
                if ($export) {
                    $this->exportMetrics();
                }
                
                $this->info('Metrics collected successfully');
                
            } catch (\Exception $e) {
                $this->error('Failed to collect metrics: ' . $e->getMessage());
                $this->metricsCollector->recordException(get_class($e));
            }

            // Wait for next interval
            if ((time() - $startTime) < $duration) {
                sleep($interval);
            }
        }

        $this->systemCollector->stop();
        $this->info('Metrics collection completed');

        return 0;
    }

    /**
     * Collect custom application metrics
     */
    private function collectCustomMetrics(): void
    {
        // User metrics
        $this->collectUserMetrics();
        
        // Order metrics
        $this->collectOrderMetrics();
        
        // Payment metrics
        $this->collectPaymentMetrics();
        
        // API Gateway metrics
        $this->collectApiGatewayMetrics();
    }

    /**
     * Collect user-related metrics
     */
    private function collectUserMetrics(): void
    {
        try {
            // Active users
            $activeUsers = \DB::table('users')
                ->where('last_login_at', '>=', now()->subDay())
                ->count();
            
            $this->metricsCollector->setGauge('active_users_count', [], $activeUsers);

            // New registrations today
            $newRegistrations = \DB::table('users')
                ->whereDate('created_at', today())
                ->count();
            
            $this->metricsCollector->setGauge('new_registrations_today', [], $newRegistrations);

            // User verification rate
            $totalUsers = \DB::table('users')->count();
            $verifiedUsers = \DB::table('users')
                ->whereNotNull('email_verified_at')
                ->count();
            
            if ($totalUsers > 0) {
                $verificationRate = ($verifiedUsers / $totalUsers) * 100;
                $this->metricsCollector->setGauge('user_verification_rate', [], $verificationRate);
            }

        } catch (\Exception $e) {
            $this->warn('Failed to collect user metrics: ' . $e->getMessage());
        }
    }

    /**
     * Collect order-related metrics
     */
    private function collectOrderMetrics(): void
    {
        try {
            // Orders today
            $ordersToday = \DB::table('orders')
                ->whereDate('created_at', today())
                ->count();
            
            $this->metricsCollector->setGauge('orders_today', [], $ordersToday);

            // Order value today
            $orderValueToday = \DB::table('orders')
                ->whereDate('created_at', today())
                ->sum('total_amount');
            
            $this->metricsCollector->setGauge('order_value_today', [], $orderValueToday);

            // Average order value
            $avgOrderValue = \DB::table('orders')
                ->where('created_at', '>=', now()->subMonth())
                ->avg('total_amount');
            
            $this->metricsCollector->setGauge('avg_order_value', [], $avgOrderValue ?? 0);

        } catch (\Exception $e) {
            $this->warn('Failed to collect order metrics: ' . $e->getMessage());
        }
    }

    /**
     * Collect payment-related metrics
     */
    private function collectPaymentMetrics(): void
    {
        try {
            // Successful payments today
            $successfulPayments = \DB::table('payments')
                ->whereDate('created_at', today())
                ->where('status', 'completed')
                ->count();
            
            $this->metricsCollector->setGauge('successful_payments_today', [], $successfulPayments);

            // Failed payments today
            $failedPayments = \DB::table('payments')
                ->whereDate('created_at', today())
                ->where('status', 'failed')
                ->count();
            
            $this->metricsCollector->setGauge('failed_payments_today', [], $failedPayments);

            // Payment success rate
            $totalPayments = $successfulPayments + $failedPayments;
            if ($totalPayments > 0) {
                $successRate = ($successfulPayments / $totalPayments) * 100;
                $this->metricsCollector->setGauge('payment_success_rate', [], $successRate);
            }

        } catch (\Exception $e) {
            $this->warn('Failed to collect payment metrics: ' . $e->getMessage());
        }
    }

    /**
     * Collect API Gateway metrics
     */
    private function collectApiGatewayMetrics(): void
    {
        try {
            // Circuit breaker states
            $this->collectCircuitBreakerMetrics();
            
            // Rate limiting metrics
            $this->collectRateLimitingMetrics();
            
            // Cache metrics
            $this->collectCacheMetrics();

        } catch (\Exception $e) {
            $this->warn('Failed to collect API Gateway metrics: ' . $e->getMessage());
        }
    }

    /**
     * Collect circuit breaker metrics
     */
    private function collectCircuitBreakerMetrics(): void
    {
        $services = ['auth-service', 'user-service', 'order-service', 'payment-service'];
        
        foreach ($services as $service) {
            // This would need to be implemented based on your circuit breaker implementation
            $state = 'closed'; // Default state
            $this->metricsCollector->recordCircuitBreakerState($service, $state);
        }
    }

    /**
     * Collect rate limiting metrics
     */
    private function collectRateLimitingMetrics(): void
    {
        try {
            // Rate limit hits
            $rateLimitHits = \Redis::get('rate_limit:hits') ?? 0;
            $this->metricsCollector->setGauge('rate_limit_hits', [], $rateLimitHits);

            // Rate limit blocks
            $rateLimitBlocks = \Redis::get('rate_limit:blocks') ?? 0;
            $this->metricsCollector->setGauge('rate_limit_blocks', [], $rateLimitBlocks);

        } catch (\Exception $e) {
            $this->warn('Failed to collect rate limiting metrics: ' . $e->getMessage());
        }
    }

    /**
     * Collect cache metrics
     */
    private function collectCacheMetrics(): void
    {
        try {
            // Cache hit ratio
            $hits = \Redis::get('cache:hits') ?? 0;
            $misses = \Redis::get('cache:misses') ?? 0;
            $total = $hits + $misses;
            
            if ($total > 0) {
                $hitRatio = ($hits / $total) * 100;
                $this->metricsCollector->recordCacheHitRatio('application', $hitRatio);
            }

        } catch (\Exception $e) {
            $this->warn('Failed to collect cache metrics: ' . $e->getMessage());
        }
    }

    /**
     * Export metrics to Prometheus format
     */
    private function exportMetrics(): void
    {
        $metrics = $this->metricsCollector->export();
        
        if ($metrics) {
            $this->info('Metrics exported successfully');
            $this->line('---');
            $this->line($metrics);
            $this->line('---');
        } else {
            $this->warn('No metrics to export');
        }
    }
}
