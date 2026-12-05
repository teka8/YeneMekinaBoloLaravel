<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Step 1: Add columns without FK constraints
        Schema::table('yene_bolo_eth1s', function (Blueprint $table) {
            $table->unsignedBigInteger('company_id')->nullable()->after('user_id');
            $table->unsignedBigInteger('branch_id')->nullable()->after('company_id');

            $table->index('company_id');
            $table->index('branch_id');
        });

        // Step 2: Backfill from user_id → users.company_id + branch_user.branch_id
        DB::statement('
            UPDATE yene_bolo_eth1s c
            INNER JOIN users u ON c.user_id = u.id
            LEFT JOIN branch_user bu ON bu.user_id = u.id
            SET c.company_id = u.company_id,
                c.branch_id  = bu.branch_id
            WHERE u.company_id IS NOT NULL
        ');

        // Step 3: Deduplicate plates within same company.
        // For each (company_id, plate_number) with duplicates, keep the latest
        // record (by id) and reassign child rows from duplicates to the kept one.
        $duplicates = DB::table('yene_bolo_eth1s')
            ->select('company_id', 'plate_number', DB::raw('COUNT(*) as cnt'))
            ->whereNotNull('company_id')
            ->groupBy('company_id', 'plate_number')
            ->havingRaw('COUNT(*) > 1')
            ->get();

        foreach ($duplicates as $dup) {
            $ids = DB::table('yene_bolo_eth1s')
                ->where('company_id', $dup->company_id)
                ->where('plate_number', $dup->plate_number)
                ->orderByDesc('id')
                ->pluck('id')
                ->toArray();

            $keepId = array_shift($ids);

            if (!empty($ids)) {
                DB::table('sms_logs')
                    ->whereIn('customer_id', $ids)
                    ->update(['customer_id' => $keepId]);

                DB::table('customer_contacts')
                    ->whereIn('customer_id', $ids)
                    ->update(['customer_id' => $keepId]);

                DB::table('yene_bolo_eth1s')
                    ->whereIn('id', $ids)
                    ->delete();
            }
        }

        // Step 4: Add FK constraints and unique index
        Schema::table('yene_bolo_eth1s', function (Blueprint $table) {
            $table->foreign('company_id')->references('id')->on('companies')->cascadeOnDelete();
            $table->foreign('branch_id')->references('id')->on('branches')->cascadeOnDelete();
            $table->unique(['company_id', 'plate_number'], 'customers_company_plate_unique');
        });
    }

    public function down(): void
    {
        Schema::table('yene_bolo_eth1s', function (Blueprint $table) {
            $table->dropUnique('customers_company_plate_unique');
            $table->dropForeign(['branch_id']);
            $table->dropForeign(['company_id']);
            $table->dropIndex(['branch_id']);
            $table->dropIndex(['company_id']);
            $table->dropColumn(['company_id', 'branch_id']);
        });
    }
};
