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
        $daysRemaining = (int) Carbon::now()->startOfDay()->diffInDays($expireDate, false);

        $data['days_remaining'] = $daysRemaining;

        return $data;
    }
}
