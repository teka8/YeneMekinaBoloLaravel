<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CompanySetting extends Model
{
    protected $fillable = [
        'company_id',
        'center_name',
        'center_phone',
        'center_location',
        'sms_sender_id',
        'sms_template_en',
        'sms_template_am',
        'auto_reminder_lead_days',
        'auto_send_daily_batch',
        'station_license',
        'station_tin',
    ];

    protected $casts = [
        'auto_send_daily_batch' => 'boolean',
        'auto_reminder_lead_days' => 'integer',
    ];
}
