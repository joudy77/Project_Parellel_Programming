<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Schema::create('sales_records', function (Blueprint $table) {
        //     $table->id();
        //     $table ->date('date');
        //     $table->foreignId('medicine_id')->constrained('medicines')->cascadeOnDelete();
        //     $table->foreignId('glasse_id')->constrained('glasses')->cascadeOnDelete();
        //     $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
        //     $table->integer('quantity');
        //     $table->integer('total_price');
        //     $table->integer('selling_price');
        //     $table->integer('profit');
        //     $table->timestamps();
        // });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sales_records');
    }
};
