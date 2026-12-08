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
        Schema::create('sensor_readings_hourly', function (Blueprint $table) {
            $table->id();
            $table->foreignId('device_id')
                ->constrained('devices')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->dateTime('period_start');
            $table->decimal('gas_avg', 12, 2);
            $table->unsignedInteger('gas_min');
            $table->unsignedInteger('gas_max');
            $table->decimal('temperature_avg', 5, 2);
            $table->decimal('temperature_min', 5, 2);
            $table->decimal('temperature_max', 5, 2);
            $table->decimal('humidity_avg', 5, 2);
            $table->decimal('humidity_min', 5, 2);
            $table->decimal('humidity_max', 5, 2);
            $table->unsignedInteger('total_readings')->default(0);
            $table->timestamps();

            $table->unique(
                ['device_id', 'period_start'],
                'sensor_hourly_device_period_unique'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sensor_readings_hourly');
    }
};
