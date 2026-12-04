<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('company_settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->unique()->index();
            $table->string('center_name')->nullable();
            $table->string('center_phone')->nullable();
            $table->string('center_location')->nullable();
            $table->string('sms_sender_id')->default('YeneMekina');
            $table->text('sms_template_en')->nullable();
            $table->text('sms_template_am')->nullable();
            $table->integer('auto_reminder_lead_days')->default(20);
            $table->boolean('auto_send_daily_batch')->default(false);
            $table->string('station_license')->nullable();
            $table->string('station_tin')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_settings');
    }
};
