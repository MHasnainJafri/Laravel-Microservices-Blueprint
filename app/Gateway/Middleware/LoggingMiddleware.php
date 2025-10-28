<?php

namespace App\Gateway\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

class LoggingMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $startTime = microtime(true);
        
        // Log request
        Log::info('Gateway request started', [
            'correlation_id' => $request->header('X-Correlation-ID'),
            'method' => $request->method(),
            'path' => $request->getPathInfo(),
            'query' => $request->query(),
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'user_id' => $request->user()?->id,
            'headers' => $this->getRelevantHeaders($request),
        ]);

        $response = $next($request);
        
        $duration = microtime(true) - $startTime;
        
        // Log response
        Log::info('Gateway request completed', [
            'correlation_id' => $request->header('X-Correlation-ID'),
            'status_code' => $response->getStatusCode(),
            'duration_ms' => round($duration * 1000, 2),
            'response_size' => strlen($response->getContent()),
        ]);

        return $response;
    }

    private function getRelevantHeaders(Request $request): array
    {
        $relevantHeaders = [
            'Authorization',
            'Content-Type',
            'Accept',
            'X-Requested-With',
            'X-Correlation-ID',
            'X-Trace-ID',
            'X-Span-ID',
        ];

        $headers = [];
        foreach ($relevantHeaders as $header) {
            if ($request->hasHeader($header)) {
                $headers[$header] = $request->header($header);
            }
        }

        return $headers;
    }
}
