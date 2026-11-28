<?php

namespace App\Tenancy;

use Closure;
use DomainException;
use Illuminate\Support\Facades\DB;

/** Middleware for trusted system jobs; tenant id comes from the queued job's constructor. */
final class RunTenantJob
{
    public function __construct(private readonly int $tenantId) {}

    public function handle(object $job, Closure $next): mixed
    {
        if (! DB::table('tenants')->where('id', $this->tenantId)->where('is_active', true)->exists()) {
            throw new DomainException('Tenant unavailable');
        }

        return app(TenantContext::class)->run($this->tenantId, fn () => $next($job));
    }
}
