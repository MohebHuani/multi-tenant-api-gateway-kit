<?php

declare(strict_types=1);

use App\Http\Middleware\TenantQuota;
use App\Tenancy\TenantContext;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\Process\Process;

require dirname(__DIR__).'/vendor/autoload.php';
function gate(bool $ok, string $message): void
{
    if (! $ok) {
        fwrite(STDERR, $message.PHP_EOL);
        exit(1);
    }
}

gate(getenv('GITHUB_ACTIONS') === 'true' && getenv('APP_ENV') === 'testing' && getenv('REDIS_HOST') === '127.0.0.1' && getenv('DB_DATABASE') === 'portfolio_ci' && getenv('CACHE_STORE') === 'redis' && getenv('REDIS_CLIENT') === 'phpredis' && extension_loaded('redis'), 'Requires an isolated GitHub Actions service job.');
$root = dirname(__DIR__);
if (($argv[1] ?? '') === 'worker') {
    $app = require $root.'/bootstrap/app.php';
    $app->make(Kernel::class)->bootstrap();
    $ctx = app(TenantContext::class);
    $middleware = new TenantQuota;
    $admitted = [0, 0];
    $limited = [0, 0];
    for ($i = 0; $i < 40; $i++) {
        $id = $i % 2 + 1;
        $request = Request::create('/api/v1/resources', 'GET');
        $request->attributes->set('tenant.plan', 'basic');
        try {
            $res = $ctx->run($id, fn () => $middleware->handle($request, fn () => new Response('', 200)));
            gate($res->getStatusCode() === 200, 'Unexpected admitted response');
            $admitted[$id - 1]++;
        } catch (HttpException $e) {
            gate($e->getStatusCode() === 429 && (int) ($e->getHeaders()['Retry-After'] ?? 0) > 0, 'Unexpected limit response');
            $limited[$id - 1]++;
        }
        gate($ctx->id() === null, 'Tenant context leaked');
    }
    echo json_encode(['pid' => getmypid(), 'admitted' => $admitted, 'limited' => $limited], JSON_THROW_ON_ERROR).PHP_EOL;
    exit(0);
}
$tag = 'ci-quota-'.bin2hex(random_bytes(8));
$env = ['REDIS_PREFIX' => $tag.':', 'CACHE_PREFIX' => $tag.':cache:'];
$workers = [];
$admitted = [0, 0];
$limited = [0, 0];
try {
    for ($i = 0; $i < 4; $i++) {
        $p = new Process([PHP_BINARY, __FILE__, 'worker'], $root, $env, null, 50);
        $workers[] = $p;
        $p->start();
    }
    $rows = [];
    foreach ($workers as $p) {
        if ($p->wait() !== 0) {
            throw new RuntimeException('Redis quota worker failed: '.$p->getErrorOutput());
        }
        $row = json_decode(trim($p->getOutput()), true, 512, JSON_THROW_ON_ERROR);
        $rows[] = $row;
        for ($i = 0; $i < 2; $i++) {
            $admitted[$i] += $row['admitted'][$i];
            $limited[$i] += $row['limited'][$i];
        }
    }
    if (count(array_unique(array_column($rows, 'pid'))) !== 4 || $admitted !== [60, 60] || $limited !== [20, 20]) {
        throw new RuntimeException('Quota or tenant isolation invariant failed');
    }
    echo json_encode(['status' => 'PASS', 'workers' => $rows, 'admitted' => $admitted, 'limited' => $limited, 'backend' => 'PhpRedis shared quota, 160 requests to middleware; not HTTP load testing'], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR).PHP_EOL;
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage().PHP_EOL);
    exit(1);
} finally {
    foreach ($workers as $p) {
        if ($p->isRunning()) {
            $p->stop(1);
        }
    }
}
