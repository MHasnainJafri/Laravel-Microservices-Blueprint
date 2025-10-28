<?php

namespace App\Gateway\Proxy;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\Exception\RequestException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

class HttpProxy
{
    private Client $client;

    public function __construct()
    {
        $this->client = new Client([
            'timeout' => 30,
            'connect_timeout' => 10,
            'http_errors' => false,
        ]);
    }

    public function proxy(Request $request, string $targetUrl, int $timeout = 30): Response
    {
        $startTime = microtime(true);
        
        try {
            Log::debug('Proxying request', [
                'method' => $request->method(),
                'target_url' => $targetUrl,
                'timeout' => $timeout,
            ]);

            $options = $this->buildRequestOptions($request, $timeout);
            
            $response = $this->client->request($request->method(), $targetUrl, $options);
            
            $duration = microtime(true) - $startTime;
            
            Log::info('Request proxied successfully', [
                'method' => $request->method(),
                'target_url' => $targetUrl,
                'status_code' => $response->getStatusCode(),
                'duration_ms' => round($duration * 1000, 2),
            ]);

            return $this->buildResponse($response, $request);

        } catch (RequestException $e) {
            $duration = microtime(true) - $startTime;
            
            Log::error('Request proxy failed', [
                'method' => $request->method(),
                'target_url' => $targetUrl,
                'error' => $e->getMessage(),
                'duration_ms' => round($duration * 1000, 2),
            ]);

            return $this->buildErrorResponse($e, $request);
        } catch (GuzzleException $e) {
            $duration = microtime(true) - $startTime;
            
            Log::error('Request proxy error', [
                'method' => $request->method(),
                'target_url' => $targetUrl,
                'error' => $e->getMessage(),
                'duration_ms' => round($duration * 1000, 2),
            ]);

            return response()->json([
                'error' => 'Service temporarily unavailable',
                'message' => 'The requested service is currently unavailable',
            ], 503);
        }
    }

    private function buildRequestOptions(Request $request, int $timeout): array
    {
        $options = [
            'timeout' => $timeout,
            'headers' => $this->filterHeaders($request->headers->all()),
            'query' => $request->query(),
        ];

        // Add body for non-GET requests
        if ($request->method() !== 'GET') {
            $contentType = $request->header('Content-Type', 'application/json');
            
            if (str_contains($contentType, 'application/json')) {
                $options['json'] = $request->json()->all();
            } elseif (str_contains($contentType, 'application/x-www-form-urlencoded')) {
                $options['form_params'] = $request->all();
            } else {
                $options['body'] = $request->getContent();
            }
        }

        return $options;
    }

    private function filterHeaders(array $headers): array
    {
        $filtered = [];
        
        // Headers to exclude from proxying
        $excludeHeaders = [
            'host',
            'content-length',
            'connection',
            'upgrade',
            'proxy-connection',
            'proxy-authenticate',
            'proxy-authorization',
            'te',
            'trailers',
            'transfer-encoding',
        ];

        foreach ($headers as $name => $values) {
            $lowerName = strtolower($name);
            
            if (!in_array($lowerName, $excludeHeaders)) {
                $filtered[$name] = is_array($values) ? $values[0] : $values;
            }
        }

        return $filtered;
    }

    private function buildResponse($guzzleResponse, Request $request): Response
    {
        $statusCode = $guzzleResponse->getStatusCode();
        $headers = $guzzleResponse->getHeaders();
        $body = $guzzleResponse->getBody()->getContents();

        // Add CORS headers
        $headers['Access-Control-Allow-Origin'] = ['*'];
        $headers['Access-Control-Allow-Methods'] = ['GET, POST, PUT, DELETE, OPTIONS'];
        $headers['Access-Control-Allow-Headers'] = ['Content-Type, Authorization, X-Requested-With'];
        $headers['Access-Control-Max-Age'] = ['86400'];

        return response($body, $statusCode, $headers);
    }

    private function buildErrorResponse(RequestException $e, Request $request): Response
    {
        $statusCode = $e->getResponse() ? $e->getResponse()->getStatusCode() : 502;
        
        $errorData = [
            'error' => 'Service Error',
            'message' => 'The requested service returned an error',
        ];

        if ($e->getResponse()) {
            $body = $e->getResponse()->getBody()->getContents();
            $decoded = json_decode($body, true);
            
            if ($decoded) {
                $errorData = array_merge($errorData, $decoded);
            }
        }

        return response()->json($errorData, $statusCode);
    }

    public function healthCheck(string $url): array
    {
        try {
            $response = $this->client->get($url, [
                'timeout' => 5,
                'connect_timeout' => 3,
            ]);

            return [
                'status' => 'healthy',
                'status_code' => $response->getStatusCode(),
                'response_time_ms' => 0, // Could be calculated if needed
            ];
        } catch (RequestException $e) {
            return [
                'status' => 'unhealthy',
                'status_code' => $e->getResponse() ? $e->getResponse()->getStatusCode() : 0,
                'error' => $e->getMessage(),
            ];
        } catch (GuzzleException $e) {
            return [
                'status' => 'unreachable',
                'error' => $e->getMessage(),
            ];
        }
    }
}
