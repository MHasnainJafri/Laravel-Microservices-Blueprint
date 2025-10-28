<?php

namespace App\Gateway\Middleware;

use App\Gateway\RateLimiting\RateLimiter;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

class RateLimitMiddleware
{
    public function __construct(
        private readonly RateLimiter $rateLimiter
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $rules = $this->getRateLimitRules($request);
        
        if (empty($rules)) {
            return $next($request);
        }

        $results = $this->rateLimiter->checkMultiple($request, $rules);
        
        // Check if any rate limit was exceeded
        foreach ($results as $type => $result) {
            if (!$result['allowed']) {
                Log::warning('Rate limit exceeded', [
                    'type' => $type,
                    'limit' => $result['limit'],
                    'remaining' => $result['remaining'],
                    'reset' => $result['reset'],
                    'path' => $request->getPathInfo(),
                    'ip' => $request->ip(),
                ]);

                return response()->json([
                    'error' => 'Too Many Requests',
                    'message' => 'Rate limit exceeded',
                    'retry_after' => $result['reset'] - time(),
                ], 429)->withHeaders([
                    'X-Rate-Limit-Limit' => $result['limit'],
                    'X-Rate-Limit-Remaining' => $result['remaining'],
                    'X-Rate-Limit-Reset' => $result['reset'],
                    'Retry-After' => $result['reset'] - time(),
                ]);
            }
        }

        $response = $next($request);

        // Add rate limit headers to response
        $this->addRateLimitHeaders($response, $results);

        return $response;
    }

    private function getRateLimitRules(Request $request): array
    {
        $rules = [];

        // Per-user rate limiting (only for authenticated users)
        if ($request->user()) {
            $rules[] = [
                'type' => 'user',
                'limit' => env('RATE_LIMIT_PER_USER', 1000),
                'decay' => 3600, // 1 hour
            ];
        }

        // Per-IP rate limiting
        $rules[] = [
            'type' => 'ip',
            'limit' => env('RATE_LIMIT_PER_IP', 100),
            'decay' => 3600, // 1 hour
        ];

        // Per-endpoint rate limiting
        $rules[] = [
            'type' => 'endpoint',
            'limit' => env('RATE_LIMIT_PER_ENDPOINT', 60),
            'decay' => 60, // 1 minute
        ];

        return $rules;
    }

    private function addRateLimitHeaders(Response $response, array $results): void
    {
        // Use the most restrictive rate limit for headers
        $mostRestrictive = null;
        
        foreach ($results as $result) {
            if (!$mostRestrictive || $result['remaining'] < $mostRestrictive['remaining']) {
                $mostRestrictive = $result;
            }
        }

        if ($mostRestrictive) {
            $response->headers->set('X-Rate-Limit-Limit', $mostRestrictive['limit']);
            $response->headers->set('X-Rate-Limit-Remaining', $mostRestrictive['remaining']);
            $response->headers->set('X-Rate-Limit-Reset', $mostRestrictive['reset']);
        }
    }
}
