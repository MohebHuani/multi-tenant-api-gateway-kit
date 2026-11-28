<?php

use App\Http\Middleware\TenantQuota;
use App\Tenancy\TenantContext;
use Illuminate\Cache\RedisStore;
use Illuminate\Http\Request;
use Illuminate\Redis\Connections\PhpRedisConnection;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;

function quotaConnectionFixture(string $scenario): PhpRedisConnection
{
    return new class($scenario) extends PhpRedisConnection
    {
        public array $calls = [];

        public function __construct(private string $scenario) {}

        public function eval($script, $numberOfKeys, ...$arguments)
        {
            $this->calls[] = [$numberOfKeys, $arguments];
            if ($this->scenario === 'eval') {
                throw new RuntimeException('simulated command failure');
            }

            return match ($this->scenario) {
                'false' => false,
                'malformed' => [2, -1, 0],
                default => [1, 59, 60],
            };
        }
    };
}

it('fails closed before the controller when redis quota admission cannot be established', function (string $scenario) {
    $store = Mockery::mock(RedisStore::class);
    $connection = quotaConnectionFixture($scenario);
    if ($scenario === 'connect') {
        $store->shouldReceive('connection')->once()->andThrow(new RuntimeException('simulated connection failure'));
    } else {
        $store->shouldReceive('connection')->once()->andReturn($connection);
        $store->shouldReceive('getPrefix')->once()->andReturn('qa:');
    }
    Cache::shouldReceive('getStore')->once()->andReturn($store);
    $ctx = app(TenantContext::class);
    $called = false;
    try {
        $ctx->run(1, function () use (&$called) {
            return (new TenantQuota)->handle(Request::create('/api/v1/resources'), function () use (&$called) {
                $called = true;

                return new Response('', 200);
            });
        });
        throw new LogicException('Expected 503');
    } catch (HttpException $e) {
        expect($e->getStatusCode())->toBe(503);
    }
    expect($called)->toBeFalse()->and($ctx->id())->toBeNull();
    expect($connection->calls)->toBe($scenario === 'connect' ? [] : [[1, ['qa:tenant-quota:v2:1', 60]]]);
})->with(['connect', 'eval', 'false', 'malformed']);

it('honors the atomic redis admission response and response headers', function () {
    $store = Mockery::mock(RedisStore::class);
    $connection = quotaConnectionFixture('success');
    $store->shouldReceive('connection')->once()->andReturn($connection);
    $store->shouldReceive('getPrefix')->once()->andReturn('qa:');
    Cache::shouldReceive('getStore')->once()->andReturn($store);
    $ctx = app(TenantContext::class);
    $r = $ctx->run(1, fn () => (new TenantQuota)->handle(Request::create('/api/v1/resources'), fn () => new Response('ok', 200)));
    expect($r->getStatusCode())->toBe(200)->and($r->headers->get('X-RateLimit-Remaining'))->toBe('59')->and($ctx->id())->toBeNull();
    expect($connection->calls)->toBe([[1, ['qa:tenant-quota:v2:1', 60]]]);
});
