<?php

declare(strict_types=1);

use App\Models\User;
use App\Tenancy\TenantContext;
use Illuminate\Contracts\Console\Kernel as ConsoleKernel;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

chdir(dirname(__DIR__));
require 'vendor/autoload.php';
foreach (['APP_ENV' => 'testing', 'APP_KEY' => 'base64:'.base64_encode(random_bytes(32)), 'DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => ':memory:', 'CACHE_STORE' => 'array', 'QUEUE_CONNECTION' => 'sync', 'SESSION_DRIVER' => 'array', 'LOG_CHANNEL' => 'null'] as $key => $value) {
    putenv("$key=$value");
    $_ENV[$key] = $_SERVER[$key] = $value;
}
$app = require 'bootstrap/app.php';
if ($app->configurationIsCached()) {
    throw new RuntimeException('Run the benchmark without cached configuration.');
}
$app->make(ConsoleKernel::class)->bootstrap();
config(['database.connections.sqlite.url' => null, 'database.connections.sqlite.database' => ':memory:']);
if (config('database.default') !== 'sqlite' || DB::connection()->getDatabaseName() !== ':memory:' || config('cache.default') !== 'array') {
    throw new RuntimeException('Unexpected benchmark environment.');
}
if (Artisan::call('migrate', ['--force' => true]) !== 0) {
    throw new RuntimeException('Fixture migration failed.');
}
$queries = 0;
DB::listen(function () use (&$queries) {
    $queries++;
});
$stats = [];
$sample = function (string $label, callable $fn) use (&$queries, &$stats) {
    $q = $queries;
    $t = hrtime(true);
    $result = $fn();
    $elapsed = (hrtime(true) - $t) / 1e6;
    $stats[$label]['ms'][] = $elapsed;
    $stats[$label]['queries'][] = $queries - $q;

    return $result;
};

$http = $app->make(Kernel::class);
$tokens = [];
$users = [];
foreach ([1, 2] as $id) {
    $user = User::query()->create(['name' => 'Fixture '.$id]);
    $users[$id] = $user->getKey();
    DB::table('tenants')->insert(['id' => $id, 'name' => 'Fixture '.$id, 'plan' => 'pro']);
    DB::table('tenant_memberships')->insert(['tenant_id' => $id, 'role' => 'viewer', 'user_id' => $users[$id]]);
    $tokens[$id] = $user->createToken('fixture', ['resources:read'])->plainTextToken;
    foreach (range(1, 35) as $j) {
        DB::table('tenant_resources')->insert(['tenant_id' => $id, 'title' => "$id/$j"]);
    }
}
foreach (range(1, 220) as $i) {
    $id = 1 + ($i % 2);
    foreach (['cold_permission', 'warm_permission'] as $label) {
        if ($label === 'cold_permission') {
            Cache::forget("rbac:v1:t{$id}:u{$users[$id]}:rviewer");
        }
        Auth::forgetGuards();
        $req = Request::create('/api/v1/resources', 'GET', [], [], [], ['HTTP_ACCEPT' => 'application/json', 'HTTP_AUTHORIZATION' => 'Bearer '.$tokens[$id], 'HTTP_X_TENANT_ID' => (string) $id]);
        $call = fn () => $http->handle($req);
        $res = $i <= 20 ? $call() : $sample($label, $call);
        $http->terminate($req, $res);
        $j = json_decode($res->getContent(), true, 512, JSON_THROW_ON_ERROR);
        if ($res->getStatusCode() !== 200 || count($j['data'] ?? []) !== 20 || ($j['total'] ?? 0) !== 35 || count(array_filter($j['data'], fn ($r) => (int) $r['tenant_id'] !== $id)) || app(TenantContext::class)->id() !== null) {
            throw new RuntimeException('Tenant list invariant, response '.$res->getStatusCode());
        }
    }
}
$integrity = ['scoped_pages_checked' => 440, 'rows_per_page' => 20, 'rows_per_tenant' => 35, 'tenants' => 2, 'context_cleared_after_every_request' => true];

$out = ['utc' => gmdate('c'), 'php' => PHP_VERSION, 'arch' => php_uname('m'), 'os' => PHP_OS_FAMILY, 'sqlite' => DB::selectOne('select sqlite_version() as v')->v, 'laravel' => $app->version(), 'concurrency' => 1, 'database' => 'SQLite :memory:', 'cache' => 'array', 'xdebug_loaded' => extension_loaded('xdebug'), 'integrity' => $integrity];
foreach ($stats as $label => $s) {
    $ms = $s['ms'];
    sort($ms);
    $n = count($ms);
    $sum = array_sum($ms);
    $out['samples'][$label] = ['n' => $n, 'p50_ms' => round($ms[(int) ceil(.50 * $n) - 1], 4), 'p95_ms' => round($ms[(int) ceil(.95 * $n) - 1], 4), 'p99_ms' => round($ms[(int) ceil(.99 * $n) - 1], 4), 'timed_s' => round($sum / 1000, 6), 'serial_ops_per_timed_second' => round(1000 * $n / $sum, 2), 'queries_min' => min($s['queries']), 'queries_max' => max($s['queries'])];
}
$out['peak_php_allocator_bytes'] = memory_get_peak_usage(true);
echo json_encode($out, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT).PHP_EOL;
