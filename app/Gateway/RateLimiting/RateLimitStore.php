<?php

namespace App\Gateway\RateLimiting;

use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Log;

class RateLimitStore
{
    private const PREFIX = 'rate_limit:';

    public function get(string $key): ?int
    {
        $value = Redis::get($this->getKey($key));
        return $value !== null ? (int) $value : null;
    }

    public function put(string $key, int $value, int $ttl): void
    {
        Redis::setex($this->getKey($key), $ttl, $value);
        
        Log::debug('Rate limit stored', [
            'key' => $key,
            'value' => $value,
            'ttl' => $ttl,
        ]);
    }

    public function increment(string $key): int
    {
        $value = Redis::incr($this->getKey($key));
        
        Log::debug('Rate limit incremented', [
            'key' => $key,
            'value' => $value,
        ]);
        
        return $value;
    }

    public function getTtl(string $key): int
    {
        return Redis::ttl($this->getKey($key));
    }

    public function reset(string $key): void
    {
        Redis::del($this->getKey($key));
        
        Log::info('Rate limit reset', [
            'key' => $key,
        ]);
    }

    public function getStats(string $key): array
    {
        $fullKey = $this->getKey($key);
        
        return [
            'key' => $key,
            'current' => Redis::get($fullKey) ?: 0,
            'ttl' => Redis::ttl($fullKey),
            'exists' => Redis::exists($fullKey),
        ];
    }

    public function getAllKeys(string $pattern = '*'): array
    {
        return Redis::keys($this->getKey($pattern));
    }

    public function getMemoryUsage(): array
    {
        $info = Redis::info('memory');
        
        return [
            'used_memory' => $info['used_memory'] ?? 0,
            'used_memory_human' => $info['used_memory_human'] ?? '0B',
            'used_memory_peak' => $info['used_memory_peak'] ?? 0,
            'used_memory_peak_human' => $info['used_memory_peak_human'] ?? '0B',
        ];
    }

    private function getKey(string $key): string
    {
        return self::PREFIX . $key;
    }

    public function cleanup(): int
    {
        $keys = $this->getAllKeys();
        $deleted = 0;
        
        foreach ($keys as $key) {
            if (Redis::ttl($key) === -1) {
                Redis::del($key);
                $deleted++;
            }
        }
        
        Log::info('Rate limit cleanup completed', [
            'deleted_keys' => $deleted,
        ]);
        
        return $deleted;
    }
}
