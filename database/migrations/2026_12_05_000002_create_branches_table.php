<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('branches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('code', 20);
            $table->string('phone')->nullable();
            $table->string('location')->nullable();
            $table->string('license')->nullable();
            $table->string('tin')->nullable();
            $table->string('sms_sender_id')->default('YeneMekina');
            $table->text('sms_template_en')->nullable();
            $table->text('sms_template_am')->nullable();
            $table->integer('auto_reminder_lead_days')->default(20);
            $table->boolean('auto_send_daily_batch')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['company_id', 'code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('branches');
    }
};
