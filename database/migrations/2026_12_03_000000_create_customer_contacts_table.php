<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_contacts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('yene_bolo_eth1s')->onDelete('cascade');
            $table->foreignId('contacted_by')->constrained('users')->onDelete('cascade');
            $table->enum('status', ['no_answer', 'will_come', 'inspected', 'other_center', 'wrong_number']);
            $table->date('expected_visit_date')->nullable();
            $table->string('notes', 500)->nullable();
            $table->timestamp('contacted_at');
            $table->timestamps();

            $table->index(['customer_id', 'contacted_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_contacts');
    }
};
