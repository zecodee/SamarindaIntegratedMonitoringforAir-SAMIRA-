<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SensorReadingHourly extends Model
{
    protected $table = 'sensor_readings_hourly';

    protected $fillable = [
        'device_id',
        'period_start',
        'gas_avg',
        'gas_min',
        'gas_max',
        'temperature_avg',
        'temperature_min',
        'temperature_max',
        'humidity_avg',
        'humidity_min',
        'humidity_max',
        'total_readings',
    ];

    protected function casts(): array
    {
        return [
            'period_start' => 'datetime',
            'gas_avg' => 'decimal:2',
            'gas_min' => 'integer',
            'gas_max' => 'integer',
            'temperature_avg' => 'decimal:2',
            'temperature_min' => 'decimal:2',
            'temperature_max' => 'decimal:2',
            'humidity_avg' => 'decimal:2',
            'humidity_min' => 'decimal:2',
            'humidity_max' => 'decimal:2',
            'total_readings' => 'integer',
        ];
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }
}
