<?php

namespace App\Gateway\Middleware;

use App\Gateway\CircuitBreaker\CircuitBreaker;
use App\Gateway\CircuitBreaker\CircuitBreakerOpenException;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

class CircuitBreakerMiddleware
{
    public function __construct(
        private readonly CircuitBreaker $circuitBreaker
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $service = $request->route('service');
        
        if (!$service) {
            return $next($request);
        }

        try {
            return $this->circuitBreaker->execute($service, function () use ($next, $request) {
                return $next($request);
            });
        } catch (CircuitBreakerOpenException $e) {
            Log::warning('Circuit breaker open, request blocked', [
                'service' => $service,
                'path' => $request->getPathInfo(),
                'method' => $request->method(),
            ]);

            return response()->json([
                'error' => 'Service Unavailable',
                'message' => 'The requested service is temporarily unavailable',
                'service' => $service,
                'circuit_breaker_open' => true,
            ], 503);
        }
    }
}
