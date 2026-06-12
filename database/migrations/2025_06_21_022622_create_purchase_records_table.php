<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Schema::create('purchase_records', function (Blueprint $table) {
        //     $table->id();
        //     $table ->date('date');
        //     $table->foreignId('medicine_id')->constrained('medicines')->cascadeOnDelete();
        //     $table->foreignId('glasse_id')->constrained('glasses')->cascadeOnDelete();
        //     $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
        //     $table->integer('quantity');
        //     $table->integer('total_cost');
        //     $table->integer('purchase_price');
        //     $table->timestamps();
        // });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('purchase_records');
    }
};
