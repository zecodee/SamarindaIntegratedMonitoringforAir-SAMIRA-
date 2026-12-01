<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     *
     * Urutan: akun admin → data awal SAMIRA (lokasi + perangkat + token)
     * → data uji 3 hari + agregat per jam → pengaturan ambang gas.
     */
    public function run(): void
    {
        $this->call([
            AdminAccountSeeder::class,
            SamiraInitialDataSeeder::class,
            SamiraDemoDataSeeder::class,
        ]);
    }
}
