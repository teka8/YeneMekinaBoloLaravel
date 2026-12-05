<?php

namespace App\Models;

use App\Models\Traits\BelongsToCompanyBranch;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class YeneBoloEth1 extends Model
{
    use BelongsToCompanyBranch, HasFactory;

    protected $fillable = [
        'user_id',
        'company_id',
        'branch_id',
        'customer_name',
        'plate_number',
        'phone_number',
        'inspect_date',
        'sms_count',
        'sms_sent_date',
    ];

    protected function casts(): array
    {
        return [
            'inspect_date' => 'date',
            'sms_sent_date' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function smsLogs(): HasMany
    {
        return $this->hasMany(SmsLog::class, 'customer_id');
    }

    public function contacts(): HasMany
    {
        return $this->hasMany(CustomerContact::class, 'customer_id');
    }
}
