<?php

namespace App\Models\Traits;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

trait BelongsToCompanyBranch
{
    public static function bootBelongsToCompanyBranch(): void
    {
        // Company scope
        static::addGlobalScope('company', function (Builder $builder) {
            $user = Auth::user();
            if ($user && $user->company_id && $user->role !== 'super_admin') {
                $builder->where(
                    $builder->getModel()->getTable() . '.company_id',
                    $user->company_id
                );
            }
        });

        // Branch scope — center_admin sees all branches in their company
        static::addGlobalScope('branch', function (Builder $builder) {
            $user = Auth::user();
            if (!$user || !$user->company_id || $user->role === 'super_admin' || $user->role === 'center_admin') {
                return;
            }
            $branchIds = $user->branches()->pluck('branches.id');
            if ($branchIds->isNotEmpty()) {
                $builder->whereIn(
                    $builder->getModel()->getTable() . '.branch_id',
                    $branchIds
                );
            }
        });

        // Auto-fill company_id and branch_id on create
        static::creating(function (Model $model) {
            $user = Auth::user();
            if ($user) {
                if (!$model->company_id && $user->company_id) {
                    $model->company_id = $user->company_id;
                }
                if (!$model->branch_id) {
                    $branches = $user->branches;
                    if ($branches && $branches->count() === 1) {
                        $model->branch_id = $branches->first()->id;
                    }
                }
            }
        });
    }

    public function company()
    {
        return $this->belongsTo(\App\Models\Company::class);
    }

    public function branch()
    {
        return $this->belongsTo(\App\Models\Branch::class);
    }

    public function scopeForCompany(Builder $query, int $companyId): Builder
    {
        return $query->withoutGlobalScope('company')
            ->where($this->getTable() . '.company_id', $companyId);
    }

    public function scopeForBranch(Builder $query, int $branchId): Builder
    {
        return $query->withoutGlobalScope('branch')
            ->where($this->getTable() . '.branch_id', $branchId);
    }
}
