<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sms_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('customer_id');
            $table->date('cycle_key');
            $table->string('phone_number', 20);
            $table->text('message');
            $table->unsignedTinyInteger('segments')->default(1);
            $table->enum('status', ['queued', 'sending', 'sent', 'delivered', 'failed', 'cancelled'])->default('queued');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->unsignedBigInteger('sent_by');
            $table->timestamp('queued_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->string('error_code', 50)->nullable();
            $table->string('error_message', 500)->nullable();
            $table->timestamps();

            $table->foreign('customer_id')->references('id')->on('yene_bolo_eth1s')->onDelete('cascade');
            $table->foreign('sent_by')->references('id')->on('users')->onDelete('cascade');
            $table->index(['customer_id', 'cycle_key']);
            $table->index(['sent_by', 'status']);
            $table->index(['sent_by', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sms_logs');
    }
};
