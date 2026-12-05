<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Change company_id from plain integer to unsigned big integer for FK compatibility.
            // MySQL requires dropping the column and re-adding since type change with FK is tricky.
        });

        // Use raw statement to alter column type safely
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
