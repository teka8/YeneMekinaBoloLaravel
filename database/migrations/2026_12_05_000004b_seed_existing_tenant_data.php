<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $groups = DB::table('users')
            ->select('company_id', DB::raw('MIN(id) as first_user_id'), DB::raw('MIN(company_name) as company_name'))
            ->whereNotNull('company_id')
            ->groupBy('company_id')
            ->get();

        if ($groups->isEmpty()) {
            return;
        }

        $now = now();
        $hasSettings = Schema::hasTable('company_settings');
        $batches = [];

        foreach ($groups as $group) {
            $userIds = DB::table('users')
                ->where('company_id', $group->company_id)
                ->pluck('id')
                ->toArray();

            $settings = null;
            if ($hasSettings) {
                $settings = DB::table('company_settings')
                    ->where('company_id', $group->company_id)
                    ->first();
            }

            $companyName = $settings->center_name
                ?? $group->company_name
                ?? 'Company #' . $group->company_id;

            $newCompanyId = DB::table('companies')->insertGetId([
                'name'       => $companyName,
                'phone'      => $settings->center_phone ?? null,
                'is_active'  => true,
                'max_users'  => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $branchId = DB::table('branches')->insertGetId([
                'company_id'              => $newCompanyId,
                'name'                    => $companyName,
                'code'                    => 'MAIN',
                'phone'                   => $settings->center_phone ?? null,
                'location'                => $settings->center_location ?? null,
                'license'                 => $settings->station_license ?? null,
                'tin'                     => $settings->station_tin ?? null,
                'sms_sender_id'           => $settings->sms_sender_id ?? 'YeneMekina',
                'sms_template_en'         => $settings->sms_template_en ?? null,
                'sms_template_am'         => $settings->sms_template_am ?? null,
                'auto_reminder_lead_days' => $settings->auto_reminder_lead_days ?? 20,
                'auto_send_daily_batch'   => $settings->auto_send_daily_batch ?? false,
                'is_active'               => true,
                'created_at'              => $now,
                'updated_at'              => $now,
            ]);

            $batches[] = [
                'user_ids'       => $userIds,
                'new_company_id' => $newCompanyId,
                'branch_id'      => $branchId,
                'first_user_id'  => $group->first_user_id,
            ];
        }

        // Update by user IDs (not by company_id) to avoid collisions
        // when new auto-increment IDs overlap with old company_id values.
        foreach ($batches as $batch) {
            if (empty($batch['user_ids'])) {
                continue;
            }

            DB::table('users')
                ->whereIn('id', $batch['user_ids'])
                ->update(['company_id' => $batch['new_company_id']]);

            foreach ($batch['user_ids'] as $userId) {
                DB::table('branch_user')->insert([
                    'branch_id'  => $batch['branch_id'],
                    'user_id'    => $userId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        // Data seed — reversal handled by dropping companies/branches tables
    }
};
