<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipment_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shipment_id')->constrained('shipments')->cascadeOnDelete();
            $table->string('sku', 64)->nullable();
            $table->string('name');
            $table->text('description')->nullable();
            $table->unsignedInteger('quantity');
            $table->string('unit', 20)->default('CTN'); // CTN, PLT, PCS, KG
            $table->decimal('weight', 10, 2); // kg
            $table->decimal('volume', 10, 2)->nullable(); // m3
            $table->decimal('declared_value', 14, 2)->nullable(); // USD
            $table->string('hs_code', 20)->nullable(); // Harmonized System code for customs
            $table->timestamps();

            $table->index('shipment_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shipment_items');
    }
};
