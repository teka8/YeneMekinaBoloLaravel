<?php

namespace App\Models;

use App\Models\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Branch extends Model
{
    use BelongsToCompany;

    protected $fillable = [
        'company_id',
        'name',
        'code',
        'phone',
        'location',
        'license',
        'tin',
        'is_active',
        'sms_sender_id',
        'sms_template_en',
        'sms_template_am',
        'auto_reminder_lead_days',
        'auto_send_daily_batch',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'auto_send_daily_batch' => 'boolean',
        'auto_reminder_lead_days' => 'integer',
    ];

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class);
    }

    public function customers(): HasMany
    {
        return $this->hasMany(YeneBoloEth1::class);
    }

    public function smsLogs(): HasMany
    {
        return $this->hasMany(SmsLog::class);
    }
}
