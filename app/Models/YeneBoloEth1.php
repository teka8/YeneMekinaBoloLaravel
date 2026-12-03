<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class YeneBoloEth1 extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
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
}
