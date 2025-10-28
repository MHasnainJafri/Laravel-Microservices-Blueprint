<?php

namespace App\Gateway\Proxy;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class RequestTransformer
{
    public function transform(Request $request, array $routeInfo): Request
    {
        // Add correlation ID if not present
        if (!$request->header('X-Correlation-ID')) {
            $request->headers->set('X-Correlation-ID', $this->generateCorrelationId());
        }

        // Add user context if authenticated
        if ($request->user()) {
            $request->headers->set('X-User-ID', $request->user()->id);
            $request->headers->set('X-User-Role', $request->user()->role->value ?? 'user');
        }

        // Add service context
        $request->headers->set('X-Service-Name', $routeInfo['service']);
        $request->headers->set('X-Gateway-Version', '1.0.0');

        // Add distributed tracing headers
        $this->addTracingHeaders($request);

        Log::debug('Request transformed', [
            'correlation_id' => $request->header('X-Correlation-ID'),
            'user_id' => $request->header('X-User-ID'),
            'service' => $routeInfo['service'],
        ]);

        return $request;
    }

    private function generateCorrelationId(): string
    {
        return uniqid('gateway_', true);
    }

    private function addTracingHeaders(Request $request): void
    {
        // Generate trace ID if not present
        if (!$request->header('X-Trace-ID')) {
            $request->headers->set('X-Trace-ID', $this->generateTraceId());
        }

        // Generate span ID
        $request->headers->set('X-Span-ID', $this->generateSpanId());

        // Set parent span ID if present
        if ($request->header('X-Parent-Span-ID')) {
            $request->headers->set('X-Parent-Span-ID', $request->header('X-Parent-Span-ID'));
        }
    }

    private function generateTraceId(): string
    {
        return bin2hex(random_bytes(16));
    }

    private function generateSpanId(): string
    {
        return bin2hex(random_bytes(8));
    }

    public function addCacheHeaders(Request $request, bool $shouldCache = false): Request
    {
        if ($shouldCache && $request->method() === 'GET') {
            $request->headers->set('X-Cache-TTL', '60'); // 60 seconds
        }

        return $request;
    }

    public function addRateLimitHeaders(Request $request, array $rateLimitInfo): Request
    {
        $request->headers->set('X-Rate-Limit-Limit', $rateLimitInfo['limit'] ?? 0);
        $request->headers->set('X-Rate-Limit-Remaining', $rateLimitInfo['remaining'] ?? 0);
        $request->headers->set('X-Rate-Limit-Reset', $rateLimitInfo['reset'] ?? 0);

        return $request;
    }
}
