<?php

namespace App\Gateway\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class CorrelationIdMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        // Generate correlation ID if not present
        $correlationId = $request->header('X-Correlation-ID') ?: $this->generateCorrelationId();
        
        // Set correlation ID in request
        $request->headers->set('X-Correlation-ID', $correlationId);
        
        // Set correlation ID in response
        $response = $next($request);
        $response->headers->set('X-Correlation-ID', $correlationId);
        
        // Log request with correlation ID
        Log::info('Request processed', [
            'correlation_id' => $correlationId,
            'method' => $request->method(),
            'path' => $request->getPathInfo(),
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'status_code' => $response->getStatusCode(),
        ]);

        return $response;
    }

    private function generateCorrelationId(): string
    {
        return 'gateway_' . Str::uuid()->toString();
    }
}
