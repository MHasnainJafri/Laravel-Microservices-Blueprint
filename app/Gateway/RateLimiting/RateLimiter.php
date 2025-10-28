<?php

namespace App\Gateway\RateLimiting;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Log;

class RateLimiter
{
    public function __construct(
        private readonly RateLimitStore $store
    ) {}

    public function check(Request $request, string $key, int $limit, int $decay): array
    {
        $identifier = $this->getIdentifier($request, $key);
        $current = $this->store->get($identifier);
        
        if ($current === null) {
            $this->store->put($identifier, 1, $decay);
            return [
                'allowed' => true,
                'limit' => $limit,
                'remaining' => $limit - 1,
                'reset' => time() + $decay,
            ];
        }

        if ($current >= $limit) {
            Log::warning('Rate limit exceeded', [
                'identifier' => $identifier,
                'current' => $current,
                'limit' => $limit,
                'key' => $key,
            ]);

            return [
                'allowed' => false,
                'limit' => $limit,
                'remaining' => 0,
                'reset' => $this->store->getTtl($identifier) + time(),
            ];
        }

        $this->store->increment($identifier);
        
        return [
            'allowed' => true,
            'limit' => $limit,
            'remaining' => $limit - $current - 1,
            'reset' => $this->store->getTtl($identifier) + time(),
        ];
    }

    public function checkPerUser(Request $request, int $limit = 1000, int $decay = 3600): array
    {
        if (!$request->user()) {
            return ['allowed' => true, 'limit' => $limit, 'remaining' => $limit, 'reset' => time() + $decay];
        }

        $key = 'user:' . $request->user()->id;
        return $this->check($request, $key, $limit, $decay);
    }

    public function checkPerIp(Request $request, int $limit = 100, int $decay = 3600): array
    {
        $key = 'ip:' . $request->ip();
        return $this->check($request, $key, $limit, $decay);
    }

    public function checkPerEndpoint(Request $request, int $limit = 60, int $decay = 60): array
    {
        $key = 'endpoint:' . $request->method() . ':' . $request->getPathInfo();
        return $this->check($request, $key, $limit, $decay);
    }

    public function checkMultiple(Request $request, array $rules): array
    {
        $results = [];
        
        foreach ($rules as $rule) {
            $result = match ($rule['type']) {
                'user' => $this->checkPerUser($request, $rule['limit'], $rule['decay']),
                'ip' => $this->checkPerIp($request, $rule['limit'], $rule['decay']),
                'endpoint' => $this->checkPerEndpoint($request, $rule['limit'], $rule['decay']),
                default => ['allowed' => true, 'limit' => 0, 'remaining' => 0, 'reset' => 0],
            };
            
            $results[$rule['type']] = $result;
            
            if (!$result['allowed']) {
                return $results;
            }
        }

        return $results;
    }

    private function getIdentifier(Request $request, string $key): string
    {
        return 'rate_limit:' . $key . ':' . md5($request->ip() . $request->userAgent());
    }

    public function getStats(string $key): array
    {
        return $this->store->getStats($key);
    }

    public function reset(string $key): void
    {
        $this->store->reset($key);
        
        Log::info('Rate limit reset', [
            'key' => $key,
        ]);
    }
}
