<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('yene_bolo_eth1s', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('customer_name', 200);
            $table->string('plate_number', 200);
            $table->string('phone_number', 200);
            $table->date('inspect_date');
            $table->integer('sms_count')->default(0);
            $table->date('sms_sent_date')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('yene_bolo_eth1s');
    }
};
