<?php

declare(strict_types=1);

use App\Http\Middleware\TenantQuota;
use App\Models\User;
use App\Tenancy\Middleware\ResolveTenant;
use App\Tenancy\TenantContext;
use Illuminate\Cache\RedisStore;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\Process\Process;

require dirname(__DIR__).'/vendor/autoload.php';

function gate(bool $ok, string $message): void
{
    if (! $ok) {
        throw new RuntimeException($message);
    }
}

try {
    gate(getenv('GITHUB_ACTIONS') === 'true' && getenv('APP_ENV') === 'testing' && getenv('DB_HOST') === '127.0.0.1' && getenv('DB_DATABASE') === 'portfolio_ci' && getenv('REDIS_HOST') === '127.0.0.1' && getenv('REDIS_CLIENT') === 'phpredis' && getenv('CACHE_STORE') === 'redis' && extension_loaded('redis'), 'Requires isolated hosted CI services.');
    $root = dirname(__DIR__);
    $tag = 'ci-resilience-'.bin2hex(random_bytes(8));
    foreach (['REDIS_PREFIX' => $tag.':', 'CACHE_PREFIX' => $tag.':cache:'] as $k => $v) {
        putenv($k.'='.$v);
        $_SERVER[$k] = $_ENV[$k] = $v;
    }
    $app = require $root.'/bootstrap/app.php';
    $app->make(Kernel::class)->bootstrap();
    $ctx = app(TenantContext::class);
    $quota = new TenantQuota;
    if (($argv[1] ?? '') === 'outage') {
        gate((int) config('database.redis.cache.port') === 1 && config('database.redis.cache.host') === '127.0.0.1', 'Unexpected outage fixture');
        $entered = false;
        try {
            $ctx->run(1, function () use ($quota, &$entered) {
                return $quota->handle(Request::create('/api/v1/resources'), function () use (&$entered) {
                    $entered = true;

                    return new Response('', 200);
                });
            });
            throw new RuntimeException('Unavailable Redis incorrectly permitted request');
        } catch (HttpException $e) {
            gate($e->getStatusCode() === 503 && ! $entered && $ctx->id() === null, 'Outage was not fail-closed');
        }
        echo "outage=PASS\n";
        exit(0);
    }
    gate(DB::getDriverName() === 'mysql' && DB::getDatabaseName() === 'portfolio_ci', 'Wrong database');
    $store = Cache::getStore();
    gate($store instanceof RedisStore, 'Wrong cache store');
    $connection = $store->connection();
    $key = $store->getPrefix().'tenant-quota:v2:1';
    $admit = fn () => $ctx->run(1, fn () => $quota->handle(Request::create('/api/v1/resources'), fn () => new Response('', 200)));
    $response = $admit();
    $ttl = $connection->ttl($key);
    gate($response->headers->get('X-RateLimit-Remaining') === '59' && $ttl > 0 && $ttl <= 60, 'Quota TTL missing');
    $connection->expire($key, 1); // Accelerated expiry only for this synthetic key.
    for ($i = 0; $i < 30 && $connection->exists($key); $i++) {
        usleep(100000);
    }
    gate(! $connection->exists($key), 'Synthetic quota key did not expire');
    gate($admit()->headers->get('X-RateLimit-Remaining') === '59' && $ctx->id() === null, 'Expired quota did not reset');

    $user = User::query()->create(['name' => 'CI synthetic identity']);
    $tenant = DB::table('tenants')->insertGetId(['name' => 'CI resilience fixture']);
    DB::table('tenant_memberships')->insert(['tenant_id' => $tenant, 'user_id' => $user->getKey(), 'role' => 'editor']);
    $token = $user->createToken('ci-resilience', ['resources:write']);
    $user->withAccessToken($token->accessToken);
    $request = Request::create('/api/v1/resources', 'POST', [], [], [], ['HTTP_AUTHORIZATION' => 'Bearer '.$token->plainTextToken, 'HTTP_X_TENANT_ID' => (string) $tenant]);
    $request->setUserResolver(fn () => $user);
    $resolve = new ResolveTenant;
    $entered = 0;
    $next = function () use (&$entered) {
        $entered++;

        return new Response('', 200);
    };
    gate($resolve->handle($request, $next, 'resources:write')->getStatusCode() === 200 && $entered === 1, 'Initial role denied');
    gate(Cache::has("rbac:v1:t{$tenant}:u{$user->id}:reditor"), 'Expected cached permission not found');
    DB::table('tenant_memberships')->where('tenant_id', $tenant)->where('user_id', $user->getKey())->update(['role' => 'viewer']);
    try {
        $resolve->handle($request, $next, 'resources:write');
        throw new RuntimeException('Cached privilege remained effective');
    } catch (HttpException $e) {
        gate($e->getStatusCode() === 403 && $entered === 1 && $ctx->id() === null, 'Revoked permission was not denied');
    }
    $p = new Process([PHP_BINARY, __FILE__, 'outage'], $root, ['REDIS_PORT' => '1', 'REDIS_URL' => false], null, 30);
    $p->mustRun();
    gate(trim($p->getOutput()) === 'outage=PASS', 'Outage result missing');
    echo json_encode(['status' => 'PASS', 'initial_ttl_seconds' => $ttl, 'accelerated_expiry_reset' => true, 'cached_role_revocation' => true, 'redis_connection_refusal_503' => true, 'tenant_context_cleared' => true], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR).PHP_EOL;
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage().PHP_EOL);
    exit(1);
}
