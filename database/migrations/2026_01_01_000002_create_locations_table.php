<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('locations', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code', 15)->unique(); // UN/LOCODE or IATA (e.g., SGSIN, NLRTM)
            $table->string('type', 20)->default('PORT'); // PORT, AIRPORT, HUB, WAREHOUSE
            $table->string('city', 100);
            $table->string('country', 100);
            $table->string('region', 100)->index(); // e.g., Southeast Asia, Europe
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->string('timezone', 64)->default('UTC');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('locations');
    }
};
