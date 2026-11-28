<?php

declare(strict_types=1);

namespace App\Security\Services;

use Illuminate\Support\Facades\Cache;

final class PermissionCacheService
{
    /** @return list<string> */
    public function permissions(int $tenantId, int $userId, string $role): array
    {
        // The role comes from the current membership row on every request, never a header.
        return Cache::remember("rbac:v1:t{$tenantId}:u{$userId}:r{$role}", 300, static fn (): array => match ($role) {
            'viewer' => ['resources:read'],
            'editor' => ['resources:read', 'resources:write'],
            default => [],
        });
    }
}
