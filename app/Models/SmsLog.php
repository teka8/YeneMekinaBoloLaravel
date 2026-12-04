<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SmsLog extends Model
{
    protected $fillable = [
        'customer_id',
        'cycle_key',
        'phone_number',
        'message',
        'segments',
        'status',
        'attempts',
        'sent_by',
        'queued_at',
        'sent_at',
        'delivered_at',
        'error_code',
        'error_message',
    ];

    protected $casts = [
        'cycle_key' => 'date',
        'queued_at' => 'datetime',
        'sent_at' => 'datetime',
        'delivered_at' => 'datetime',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(YeneBoloEth1::class, 'customer_id');
    }

    public function sentByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sent_by');
    }
}
