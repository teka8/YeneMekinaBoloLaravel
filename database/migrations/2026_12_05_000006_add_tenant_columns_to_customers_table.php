<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('yene_bolo_eth1s', function (Blueprint $table) {
            $table->unsignedBigInteger('company_id')->nullable()->after('user_id');
            $table->unsignedBigInteger('branch_id')->nullable()->after('company_id');

            $table->foreign('company_id')->references('id')->on('companies')->cascadeOnDelete();
            $table->foreign('branch_id')->references('id')->on('branches')->cascadeOnDelete();

            $table->index('company_id');
            $table->index('branch_id');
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
