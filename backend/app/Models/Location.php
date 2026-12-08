<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Location extends Model
{
    protected $fillable = [
        'location_name',
        'address',
        'latitude',
        'longitude',
        'description',
    ];

    public function devices(): HasMany
    {
        return $this->hasMany(Device::class);
    }
}
