<?php

declare(strict_types=1);

namespace App\Tenancy\Middleware;

use App\Models\User;
use App\Security\Services\PermissionCacheService;
use App\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

final class ResolveTenant
{
    public function handle(Request $request, Closure $next, string $ability): Response
    {
        $user = $request->user();
        abort_unless($user instanceof User && $request->bearerToken(), 401);
        $id = filter_var($request->header('X-Tenant-ID'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        abort_if($id === false, 400, 'Valid tenant ID required.');
        $row = DB::table('tenant_memberships as m')->join('tenants as t', 't.id', '=', 'm.tenant_id')->where('t.id', $id)->where('t.is_active', true)->where('m.user_id', $user->getKey())->first(['m.role', 't.plan']);
        abort_if($row === null, 404, 'Tenant unavailable.');
        abort_unless($user->tokenCan($ability) && in_array($ability, app(PermissionCacheService::class)->permissions($id, (int) $user->getKey(), $row->role), true), 403);
        $request->attributes->set('tenant.plan', $row->plan);

        return app(TenantContext::class)->run($id, fn () => $next($request));
    }
}
