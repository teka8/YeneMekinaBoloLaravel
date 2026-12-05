<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('users', 'company_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->unsignedBigInteger('company_id')->nullable()->change();
            });

            Schema::table('users', function (Blueprint $table) {
                $table->foreign('company_id')->references('id')->on('companies')->nullOnDelete();
            });
        }

        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('operator')->after('company_id');
            $table->boolean('is_active')->default(true)->after('role');
            $table->unsignedBigInteger('created_by')->nullable()->after('is_active');

            $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
        });

        // Promote the first user per company to center_admin
        $firstUsers = DB::table('users')
            ->select(DB::raw('MIN(id) as id'))
            ->whereNotNull('company_id')
            ->groupBy('company_id')
            ->pluck('id');

        if ($firstUsers->isNotEmpty()) {
            DB::table('users')
                ->whereIn('id', $firstUsers)
                ->update(['role' => 'center_admin']);
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['created_by']);
            $table->dropColumn(['role', 'is_active', 'created_by']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['company_id']);
        });
    }
};
