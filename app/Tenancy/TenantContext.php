<?php

declare(strict_types=1);

namespace App\Tenancy;

use Closure;
use LogicException;

final class TenantContext
{
    private ?int $tenantId = null;

    public function id(): ?int
    {
        return $this->tenantId;
    }

    /** @template T
     * @param Closure():T $work
     * @return T */
    public function run(int $tenantId, Closure $work): mixed
    {
        if ($tenantId < 1 || $this->tenantId !== null) {
            throw new LogicException('Invalid or nested tenant context');
        }
        $this->tenantId = $tenantId;
        try {
            return $work();
        } finally {
            $this->tenantId = null;
        }
    }
}
