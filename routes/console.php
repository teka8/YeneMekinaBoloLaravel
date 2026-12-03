<?php

use App\Http\Controllers\YeneBoloEth1Controller;
use Illuminate\Support\Facades\Schedule;

Schedule::call(function () {
    (new YeneBoloEth1Controller())->sendSms();
})->daily();
