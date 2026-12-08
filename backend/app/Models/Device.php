<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Device extends Model
{
    protected $fillable = [
        'location_id',
        'device_code',
        'device_name',
        'api_token_hash',
        'is_active',
    ];

    protected $hidden = [
        'api_token_hash',
    ];

    /**
     * URL panel admin memakai kode perangkat (identitas publik),
     * bukan ID internal.
     */
    public function getRouteKeyName(): string
    {
        return 'device_code';
    }

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /**
     * Perangkat offline: tidak mengirim data dalam batas offline_minutes
     * (atau belum pernah mengirim). Dipakai lonceng notifikasi.
     */
    public static function offline(): \Illuminate\Support\Collection
    {
        $threshold = now()->subMinutes((int) Setting::get('offline_minutes', 3));

        return static::with([
            'sensorReadings' => fn ($query) => $query->latest('recorded_at')->limit(1),
        ])
            ->get()
            ->filter(fn ($device) => !($last = $device->sensorReadings->first())
                || $last->recorded_at->lessThan($threshold))
            ->values();
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function sensorReadings(): HasMany
    {
        return $this->hasMany(SensorReading::class);
    }

    public function hourlyReadings(): HasMany
    {
        return $this->hasMany(SensorReadingHourly::class);
    }
}
