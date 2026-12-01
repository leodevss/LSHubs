<?php

namespace App\Auth;

use App\Support\TenantContext;
use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Database\Eloquent\Builder;

/**
 * Restricts a guard's user lookups to a fixed `type` column value (and, for
 * the 'admin'/'professional' types, to the currently resolved tenant). This
 * makes guard isolation self-enforcing at the query layer: a `dev` guard
 * cannot authenticate a row with type=admin even if email/password match,
 * and an Admin's or Professional's credentials only resolve on their own
 * tenant's host.
 */
class ScopedEloquentUserProvider extends EloquentUserProvider
{
    /** Types scoped to the tenant resolved for the current host, not just their own `type`. */
    private const TENANT_SCOPED_TYPES = ['admin', 'professional'];

    public function __construct($hasher, $model, protected string $type)
    {
        parent::__construct($hasher, $model);
    }

    protected function newModelQuery($model = null): Builder
    {
        $query = parent::newModelQuery($model)->where('type', $this->type);

        if (in_array($this->type, self::TENANT_SCOPED_TYPES, true) && $tenant = TenantContext::current()) {
            $query->where('tenant_id', $tenant->id);
        }

        return $query;
    }
}
