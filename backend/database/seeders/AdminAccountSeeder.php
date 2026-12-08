<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Akun bawaan panel admin SAMIRA.
 *
 * Hanya ada satu peran: admin. Kredensial demo (ganti pada
 * lingkungan produksi): admin@samira.test / samira123
 */
class AdminAccountSeeder extends Seeder
{
    public function run(): void
    {
        // Bersihkan sisa akun viewer dari versi sebelumnya (bila ada).
        User::where('email', 'viewer@samira.test')->delete();
        User::where('role', '!=', User::ROLE_ADMIN)->update(['role' => User::ROLE_ADMIN]);

        User::firstOrCreate(
            ['email' => 'admin@samira.test'],
            [
                'name' => 'Admin SAMIRA',
                'password' => Hash::make('samira123'),
                'role' => User::ROLE_ADMIN,
            ]
        );

        $this->command->warn('Akun admin dibuat: admin@samira.test (kata sandi: samira123).');
    }
}
