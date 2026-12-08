<?php

namespace Database\Seeders;

use App\Models\Device;
use App\Models\Location;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class SamiraInitialDataSeeder extends Seeder
{
    public function run(): void
    {
        $location = Location::firstOrCreate(
            [
                'location_name' => 'Lokasi Pengujian SAMIRA',
            ],
            [
                'address' => 'Kota Samarinda, Kalimantan Timur',
                'description' => 'Lokasi pengujian awal sistem SAMIRA.',
            ]
        );

        $existingDevice = Device::where(
            'device_code',
            'SAMARINDA-001'
        )->first();

        if ($existingDevice) {
            $this->command->warn(
                'Perangkat SAMARINDA-001 sudah terdaftar.'
            );

            return;
        }

        $plainToken = Str::random(64);

        Device::create([
            'location_id' => $location->id,
            'device_code' => 'SAMARINDA-001',
            'device_name' => 'SAMIRA IoT Device 001',
            'api_token_hash' => Hash::make($plainToken),
            'is_active' => true,
        ]);

        $this->command->info('Perangkat berhasil didaftarkan.');
        $this->command->warn('Simpan token berikut dengan aman:');
        $this->command->line($plainToken);
    }
}
