<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sms_logs', function (Blueprint $table) {
            $table->unsignedBigInteger('company_id')->nullable()->after('id');
            $table->unsignedBigInteger('branch_id')->nullable()->after('company_id');

            $table->index('company_id');
            $table->index('branch_id');
        });

        // Backfill from the customer's company/branch
        DB::statement('
            UPDATE sms_logs sl
            INNER JOIN yene_bolo_eth1s c ON sl.customer_id = c.id
            SET sl.company_id = c.company_id,
                sl.branch_id  = c.branch_id
            WHERE c.company_id IS NOT NULL
        ');

        Schema::table('sms_logs', function (Blueprint $table) {
            $table->foreign('company_id')->references('id')->on('companies')->cascadeOnDelete();
            $table->foreign('branch_id')->references('id')->on('branches')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('sms_logs', function (Blueprint $table) {
            $table->dropForeign(['branch_id']);
            $table->dropForeign(['company_id']);
            $table->dropIndex(['branch_id']);
            $table->dropIndex(['company_id']);
            $table->dropColumn(['company_id', 'branch_id']);
        });
    }
};
