<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SensorReading extends Model
{
    protected $fillable = [
        'device_id',
        'gas_value',
        'temperature',
        'humidity',
        'recorded_at',
    ];

    protected function casts(): array
    {
        return [
            'gas_value' => 'integer',
            'temperature' => 'decimal:2',
            'humidity' => 'decimal:2',
            'recorded_at' => 'datetime',
        ];
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }
}
