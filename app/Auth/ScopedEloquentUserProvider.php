<?php

namespace App\Auth;

use App\Support\TenantContext;
use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Database\Eloquent\Builder;

/**
 * Restricts a guard's user lookups to a fixed `type` column value (and, for
 * the 'admin' type, to the currently resolved tenant). This makes guard
 * isolation self-enforcing at the query layer: a `dev` guard cannot
 * authenticate a row with type=admin even if email/password match, and an
 * Admin's credentials only resolve on their own tenant's host.
 */
class ScopedEloquentUserProvider extends EloquentUserProvider
{
    public function __construct($hasher, $model, protected string $type) {
        parent::__construct($hasher, $model);
    }

    protected function newModelQuery($model = null): Builder
    {
        $query = parent::newModelQuery($model)->where('type', $this->type);

        if ($this->type === 'admin' && $tenant = TenantContext::current()) {
            $query->where('tenant_id', $tenant->id);
        }

        return $query;
    }
}
