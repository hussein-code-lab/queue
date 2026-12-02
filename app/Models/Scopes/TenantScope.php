<?php

declare(strict_types=1);

namespace App\Models\Scopes;

use App\Models\Branch;
use App\Models\Tenant;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Context;

class TenantScope implements Scope
{
    public const string CONTEXT_KEY = 'tenant_id';

    private static bool $resolvingUser = false;

    /**
     * Apply the scope to a given Eloquent query builder.
     */
    public function apply(Builder $builder, Model $model): void
    {
        $tenantId = self::resolveTenantId();

        if ($tenantId === null) {
            return;
        }

        if (in_array('tenant_id', $model->getFillable(), true)) {
            $builder->where($model->qualifyColumn('tenant_id'), $tenantId);

            return;
        }

        $builder->whereIn(
            $model->qualifyColumn('branch_id'),
            Branch::withoutGlobalScope(self::class)
                ->select('id')
                ->where('tenant_id', $tenantId),
        );
    }

    /**
     * Resolve the active tenant ID from explicit context or the authenticated user.
     */
    public static function resolveTenantId(): ?int
    {
        $contextTenantId = Context::get(self::CONTEXT_KEY);

        if (is_int($contextTenantId)) {
            return $contextTenantId;
        }

        if (is_numeric($contextTenantId)) {
            return (int) $contextTenantId;
        }

        if (self::$resolvingUser) {
            return null;
        }

        self::$resolvingUser = true;

        try {
            $userTenantId = Auth::user()?->tenant_id;

            return $userTenantId !== null ? (int) $userTenantId : null;
        } finally {
            self::$resolvingUser = false;
        }
    }

    /**
     * Explicitly set or clear the active tenant ID in execution context.
     */
    public static function setTenantId(?int $tenantId): void
    {
        if ($tenantId === null) {
            Context::forget(self::CONTEXT_KEY);

            return;
        }

        Context::add(self::CONTEXT_KEY, $tenantId);
    }

    /**
     * Clear any explicitly configured tenant ID from execution context.
     */
    public static function clearTenantId(): void
    {
        Context::forget(self::CONTEXT_KEY);
    }

    /**
     * Execute a callback within the scope of a specific tenant and restore previous context.
     *
     * @template TReturn
     *
     * @param  Closure(): TReturn  $callback
     * @return TReturn
     */
    public static function runForTenant(Tenant|int $tenant, Closure $callback): mixed
    {
        $previousTenantId = Context::get(self::CONTEXT_KEY);
        $hadPrevious = Context::has(self::CONTEXT_KEY);

        self::setTenantId($tenant instanceof Tenant ? (int) $tenant->getKey() : $tenant);

        try {
            return $callback();
        } finally {
            if ($hadPrevious && is_numeric($previousTenantId)) {
                self::setTenantId((int) $previousTenantId);
            } else {
                self::clearTenantId();
            }
        }
    }
}
