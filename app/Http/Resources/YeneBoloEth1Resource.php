<?php

namespace App\Http\Resources;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class YeneBoloEth1Resource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $data = parent::toArray($request);

        $expireDate = Carbon::parse($this->inspect_date)->addYear()->startOfDay();
        $now = Carbon::now()->startOfDay();
        $daysRemaining = (int) $now->diffInDays($expireDate, false);

        // If expired more than 90 days, roll forward to the next annual cycle
        if ($daysRemaining < -90) {
            while ($expireDate->lt($now)) {
                $expireDate->addYear();
            }
            $daysRemaining = (int) $now->diffInDays($expireDate, false);
        }

        $data['days_remaining'] = min($daysRemaining, 365);

        return $data;
    }
}
