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

        $currentDate = Carbon::now();
        $expireDate = Carbon::parse($this->inspect_date)->addYear()->toDateString();
        $daysRemaining = Carbon::parse($expireDate)->diffInDays($currentDate);

        if ($expireDate < $currentDate->toDateString()) {
            $daysRemaining = 0;
        }

        $data['days_remaining'] = $daysRemaining;

        return $data;
    }
}
