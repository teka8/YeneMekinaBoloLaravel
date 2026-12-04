<?php

namespace App\Http\Controllers;

use App\Models\CompanySetting;
use Illuminate\Http\Request;

class CompanySettingController extends Controller
{
    public function show(Request $request)
    {
        $user = $request->user();
        $companyId = $user->company_id ?? $user->id;

        $settings = CompanySetting::firstOrCreate(
            ['company_id' => $companyId],
            [
                'center_name' => $user->company_name,
                'sms_template_en' => 'Dear {customer_name}, your vehicle ({plate}) inspection is due in {days_left} days. Please visit {center_name} to renew. Thank you!',
                'sms_template_am' => 'ውድ {customer_name}፣ የተሽከርካሪዎ ({plate}) ምርመራ በ{days_left} ቀናት ውስጥ ያበቃል። እባክዎ ለማደስ ወደ {center_name} ይምጡ። እናመሰግናለን!',
            ]
        );

        return response()->json($settings);
    }

    public function update(Request $request)
    {
        $user = $request->user();
        $companyId = $user->company_id ?? $user->id;

        $settings = CompanySetting::firstOrCreate(
            ['company_id' => $companyId],
            ['center_name' => $user->company_name]
        );

        $settings->update($request->only([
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
        ]));

        return response()->json($settings);
    }

    public function profile(Request $request)
    {
        return response()->json($request->user());
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();

        $user->update($request->only([
            'first_name',
            'last_name',
            'company_name',
        ]));

        return response()->json($user->fresh());
    }
}
