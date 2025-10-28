<?php

namespace App\Gateway\Proxy;

use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

class ResponseTransformer
{
    public function transform(Response $response, array $routeInfo): Response
    {
        // Add gateway headers
        $response->headers->set('X-Gateway-Version', '1.0.0');
        $response->headers->set('X-Service-Name', $routeInfo['service']);

        // Add CORS headers
        $this->addCorsHeaders($response);

        // Add security headers
        $this->addSecurityHeaders($response);

        // Transform error responses
        if ($response->getStatusCode() >= 400) {
            $this->transformErrorResponse($response);
        }

        Log::debug('Response transformed', [
            'status_code' => $response->getStatusCode(),
            'service' => $routeInfo['service'],
        ]);

        return $response;
    }

    private function addCorsHeaders(Response $response): void
    {
        $response->headers->set('Access-Control-Allow-Origin', '*');
        $response->headers->set('Access-Control-Allow-Methods', 'GET, POST, PUT, DELETE, OPTIONS');
        $response->headers->set('Access-Control-Allow-Headers', 'Content-Type, Authorization, X-Requested-With, X-Correlation-ID');
        $response->headers->set('Access-Control-Max-Age', '86400');
    }

    private function addSecurityHeaders(Response $response): void
    {
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('X-XSS-Protection', '1; mode=block');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    private function transformErrorResponse(Response $response): void
    {
        $statusCode = $response->getStatusCode();
        
        // Standardize error response format
        if ($statusCode >= 400) {
            $content = $response->getContent();
            $decoded = json_decode($content, true);
            
            if (!$decoded || !isset($decoded['error'])) {
                $errorResponse = [
                    'error' => $this->getErrorTitle($statusCode),
                    'message' => $this->getErrorMessage($statusCode),
                    'status_code' => $statusCode,
                ];
                
                if ($decoded) {
                    $errorResponse = array_merge($errorResponse, $decoded);
                }
                
                $response->setContent(json_encode($errorResponse));
            }
        }
    }

    private function getErrorTitle(int $statusCode): string
    {
        return match ($statusCode) {
            400 => 'Bad Request',
            401 => 'Unauthorized',
            403 => 'Forbidden',
            404 => 'Not Found',
            422 => 'Validation Error',
            429 => 'Too Many Requests',
            500 => 'Internal Server Error',
            502 => 'Bad Gateway',
            503 => 'Service Unavailable',
            504 => 'Gateway Timeout',
            default => 'Error',
        };
    }

    private function getErrorMessage(int $statusCode): string
    {
        return match ($statusCode) {
            400 => 'The request was invalid or cannot be served',
            401 => 'Authentication is required',
            403 => 'Access to this resource is forbidden',
            404 => 'The requested resource was not found',
            422 => 'The request data is invalid',
            429 => 'Too many requests, please try again later',
            500 => 'An internal server error occurred',
            502 => 'The service is temporarily unavailable',
            503 => 'The service is currently unavailable',
            504 => 'The service request timed out',
            default => 'An error occurred while processing the request',
        };
    }

    public function addCacheHeaders(Response $response, int $ttl = 60): Response
    {
        if ($response->getStatusCode() === 200) {
            $response->headers->set('Cache-Control', "public, max-age={$ttl}");
            $response->headers->set('Expires', gmdate('D, d M Y H:i:s', time() + $ttl) . ' GMT');
        }

        return $response;
    }

    public function addRateLimitHeaders(Response $response, array $rateLimitInfo): Response
    {
        $response->headers->set('X-Rate-Limit-Limit', $rateLimitInfo['limit'] ?? 0);
        $response->headers->set('X-Rate-Limit-Remaining', $rateLimitInfo['remaining'] ?? 0);
        $response->headers->set('X-Rate-Limit-Reset', $rateLimitInfo['reset'] ?? 0);

        return $response;
    }
}
