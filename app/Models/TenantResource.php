<?php

declare(strict_types=1);

namespace App\Models;

use App\Tenancy\Scopes\TenantScope;
use App\Tenancy\TenantContext;
use Illuminate\Database\Eloquent\Model;
use LogicException;

final class TenantResource extends Model
{
    protected $fillable = ['title', 'status'];

    protected static function booted(): void
    {
        self::addGlobalScope(new TenantScope);
        self::creating(static function (self $model): void {
            $id = app(TenantContext::class)->id() ?? throw new LogicException('Tenant context required');
            $model->setAttribute('tenant_id', $id);
        });
    }
}
