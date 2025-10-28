<?php

namespace CompanyName\Microservices\Http\Clients;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\Exception\RequestException;
use Illuminate\Support\Facades\Log;
use Psr\Http\Message\ResponseInterface;

abstract class AbstractServiceClient
{
    protected Client $client;
    protected string $baseUrl;
    protected array $defaultHeaders = [];
    protected int $timeout = 30;
    protected int $retryAttempts = 3;
    protected int $retryDelay = 1000; // milliseconds

    public function __construct(
        string $baseUrl,
        array $config = []
    ) {
        $this->baseUrl = rtrim($baseUrl, '/');
        $this->timeout = $config['timeout'] ?? 30;
        $this->retryAttempts = $config['retry_attempts'] ?? 3;
        $this->retryDelay = $config['retry_delay'] ?? 1000;
        
        $this->client = new Client([
            'base_uri' => $this->baseUrl,
            'timeout' => $this->timeout,
            'headers' => array_merge([
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
                'User-Agent' => 'Microservices-Client/1.0',
            ], $this->defaultHeaders),
        ]);
    }

    public function get(string $path, array $query = []): ResponseInterface
    {
        return $this->makeRequest('GET', $path, [
            'query' => $query,
        ]);
    }

    public function post(string $path, array $data = []): ResponseInterface
    {
        return $this->makeRequest('POST', $path, [
            'json' => $data,
        ]);
    }

    public function put(string $path, array $data = []): ResponseInterface
    {
        return $this->makeRequest('PUT', $path, [
            'json' => $data,
        ]);
    }

    public function patch(string $path, array $data = []): ResponseInterface
    {
        return $this->makeRequest('PATCH', $path, [
            'json' => $data,
        ]);
    }

    public function delete(string $path): ResponseInterface
    {
        return $this->makeRequest('DELETE', $path);
    }

    protected function makeRequest(string $method, string $path, array $options = []): ResponseInterface
    {
        $attempt = 0;
        $lastException = null;

        while ($attempt < $this->retryAttempts) {
            try {
                $correlationId = $this->generateCorrelationId();
                $options['headers']['X-Correlation-ID'] = $correlationId;
                $options['headers']['X-Request-ID'] = $this->generateRequestId();

                Log::info('Making service request', [
                    'method' => $method,
                    'url' => $this->baseUrl . $path,
                    'correlation_id' => $correlationId,
                    'attempt' => $attempt + 1,
                ]);

                $response = $this->client->request($method, $path, $options);

                Log::info('Service request successful', [
                    'method' => $method,
                    'url' => $this->baseUrl . $path,
                    'status_code' => $response->getStatusCode(),
                    'correlation_id' => $correlationId,
                ]);

                return $response;

            } catch (RequestException $e) {
                $lastException = $e;
                $attempt++;

                Log::warning('Service request failed', [
                    'method' => $method,
                    'url' => $this->baseUrl . $path,
                    'error' => $e->getMessage(),
                    'status_code' => $e->getResponse()?->getStatusCode(),
                    'attempt' => $attempt,
                    'max_attempts' => $this->retryAttempts,
                ]);

                if ($attempt < $this->retryAttempts) {
                    $delay = $this->retryDelay * pow(2, $attempt - 1); // Exponential backoff
                    usleep($delay * 1000); // Convert to microseconds
                }
            }
        }

        Log::error('Service request failed after all retries', [
            'method' => $method,
            'url' => $this->baseUrl . $path,
            'error' => $lastException?->getMessage(),
            'attempts' => $this->retryAttempts,
        ]);

        throw $lastException ?? new \Exception('Service request failed');
    }

    protected function generateCorrelationId(): string
    {
        return request()->header('X-Correlation-ID') ?? \Illuminate\Support\Str::uuid()->toString();
    }

    protected function generateRequestId(): string
    {
        return \Illuminate\Support\Str::uuid()->toString();
    }

    public function setDefaultHeaders(array $headers): void
    {
        $this->defaultHeaders = array_merge($this->defaultHeaders, $headers);
        
        $this->client = new Client([
            'base_uri' => $this->baseUrl,
            'timeout' => $this->timeout,
            'headers' => array_merge([
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
                'User-Agent' => 'Microservices-Client/1.0',
            ], $this->defaultHeaders),
        ]);
    }

    public function addAuthToken(string $token): void
    {
        $this->setDefaultHeaders(['Authorization' => "Bearer {$token}"]);
    }
}
