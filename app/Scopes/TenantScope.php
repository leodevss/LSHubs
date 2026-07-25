<?php

namespace App\Scopes;

use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class TenantScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        if ($tenant = TenantContext::current()) {
            $builder->where($model->getTable().'.tenant_id', $tenant->id);

            return;
        }

        if (TenantContext::allowsCrossTenant()) {
            return;
        }

        // Fail closed: no tenant bound and no explicit cross-tenant bypass
        // means the query returns zero rows rather than every tenant's
        // rows. A bug here should surface as "no data", not as a
        // cross-tenant data leak.
        $builder->whereRaw('1 = 0');
    }
}
