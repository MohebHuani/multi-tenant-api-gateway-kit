<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Tenancy\TenantContext;
use Closure;
use Illuminate\Cache\RedisStore;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\Request;
use Illuminate\Redis\Connections\PhpRedisConnection;
use Illuminate\Redis\Connections\PredisConnection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

final class TenantQuota
{
    public function handle(Request $request, Closure $next): Response
    {
        $id = app(TenantContext::class)->id();
        abort_if($id === null, 500);
        $limit = $request->attributes->get('tenant.plan') === 'pro' ? 240 : 60;
        $key = 'tenant-quota:v2:'.$id;
        $store = Cache::getStore();
        if ($store instanceof RedisStore) {
            // A single Redis operation both decides admission and consumes the slot.
            // Redis TTL sets the clock; no request host can reset the shared window.
            $lua = <<<'LUA'
local count = tonumber(redis.call('GET', KEYS[1]) or '0')
local ttl = redis.call('TTL', KEYS[1])
if count >= tonumber(ARGV[1]) then return {0, 0, math.max(ttl,1)} end
count = redis.call('INCR', KEYS[1])
if count == 1 or ttl < 0 then redis.call('EXPIRE', KEYS[1], 60); ttl=60 end
return {1, tonumber(ARGV[1])-count, math.max(ttl,1)}
LUA;
            $connection = $store->connection();
            $redisKey = $store->getPrefix().$key;
            if ($connection instanceof PhpRedisConnection) {
                [$allowed, $remaining, $retry] = $connection->eval($lua, 1, $redisKey, $limit);
            } elseif ($connection instanceof PredisConnection) {
                [$allowed, $remaining, $retry] = $connection->command('eval', [$lua, 1, $redisKey, $limit]);
            } else {
                abort(503, 'Unsupported quota connection.');
            }
        } else {
            // Local/testing stores: serialize admission, never hold the lock across a controller.
            try {
                [$allowed, $remaining, $retry] = Cache::lock($key.':lock', 10)->block(3, static function () use ($key, $limit): array {
                    if (RateLimiter::tooManyAttempts($key, $limit)) {
                        return [false, 0, max(1, RateLimiter::availableIn($key))];
                    }
                    RateLimiter::hit($key, 60);

                    return [true, RateLimiter::remaining($key, $limit), 0];
                });
            } catch (LockTimeoutException) {
                abort(503, 'Quota service busy.');
            }
        }

        $headers = ['X-RateLimit-Limit' => (string) $limit, 'X-RateLimit-Remaining' => (string) $remaining];
        if (! $allowed) {
            abort(429, 'Tenant quota exceeded.', $headers + ['Retry-After' => (string) $retry]);
        }
        $response = $next($request);
        $response->headers->add($headers);

        return $response;
    }
}
