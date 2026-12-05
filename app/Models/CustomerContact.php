<?php

namespace App\Models;

use App\Models\Traits\BelongsToCompanyBranch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerContact extends Model
{
    use BelongsToCompanyBranch;

    protected $fillable = [
        'customer_id',
        'company_id',
        'branch_id',
        'contacted_by',
        'status',
        'expected_visit_date',
        'notes',
        'contacted_at',
    ];

    protected function casts(): array
    {
        return [
            'expected_visit_date' => 'date',
            'contacted_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(YeneBoloEth1::class, 'customer_id');
    }

    public function contactedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'contacted_by');
    }
}
