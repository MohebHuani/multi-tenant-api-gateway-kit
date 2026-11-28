<?php

declare(strict_types=1);

namespace App\Tenancy\Scopes;

use App\Tenancy\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

final class TenantScope implements Scope
{
    /** @param Builder<Model> $builder */
    public function apply(Builder $builder, Model $model): void
    {
        $id = app(TenantContext::class)->id();
        if ($id === null) {
            $builder->whereRaw('1 = 0');

            return;
        }
        $builder->where($model->getTable().'.tenant_id', $id);
    }
}
