<?php

namespace App\Models\Traits;

use Illuminate\Database\Eloquent\Builder;

/**
 * Trait for models that belong to a branch (shop).
 * Automatically scopes queries to the current branch when one is set in session.
 */
trait BelongsToBranch
{
    /**
     * Boot the trait: add global scope to filter by current branch.
     */
    protected static function bootBelongsToBranch(): void
    {
        static::addGlobalScope('branch', function (Builder $builder) {
            $shopId = session('current_shop_id');
            if ($shopId !== null && $shopId !== '') {
                $table = (new static)->getTable();
                $builder->where($table . '.shop_id', $shopId);
            }
        });

        // When creating, set shop_id from session if not already set
        static::creating(function ($model) {
            if (empty($model->shop_id) && session()->has('current_shop_id')) {
                $model->shop_id = session('current_shop_id');
            }
        });
    }

    /**
     * Scope to include all branches (e.g. for admin reports).
     */
    public function scopeAllBranches(Builder $query): Builder
    {
        return $query->withoutGlobalScope('branch');
    }

    /**
     * Scope to a specific branch.
     */
    public function scopeForBranch(Builder $query, $shopId): Builder
    {
        return $query->withoutGlobalScope('branch')->where('shop_id', $shopId);
    }

    public function shop()
    {
        return $this->belongsTo(\App\Models\Shop::class, 'shop_id', 'id');
    }
}
