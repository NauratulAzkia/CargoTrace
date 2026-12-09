<?php

use App\Enums\ShipmentStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipments', function (Blueprint $table) {
            $table->id();
            $table->string('shipment_number', 50)->unique();
            $table->foreignId('customer_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('carrier_id')->constrained('carriers')->restrictOnDelete();
            $table->foreignId('origin_id')->constrained('locations')->restrictOnDelete();
            $table->foreignId('destination_id')->constrained('locations')->restrictOnDelete();
            $table->string('cargo_type', 50); // ELECTRONICS, PERISHABLE, TEXTILES, MACHINERY, GENERAL
            $table->decimal('weight', 12, 2); // kg
            $table->decimal('volume', 12, 2); // m3
            $table->dateTime('expected_departure');
            $table->dateTime('expected_arrival');
            $table->dateTime('estimated_arrival')->nullable();
            $table->dateTime('actual_arrival')->nullable();
            $table->string('current_status', 30)->default(ShipmentStatus::CREATED->value);
            $table->boolean('is_delayed')->default(false);
            $table->unsignedInteger('delay_minutes')->default(0);
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['customer_id', 'current_status']);
            $table->index(['current_status', 'is_delayed']);
            $table->index(['expected_arrival', 'estimated_arrival']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shipments');
    }
};
