<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * SAMIRA kini hanya mengenal satu peran: ADMIN.
 *
 * Migrasi ini menyingkirkan sisa konsep peran ganda:
 * - akun demo viewer@samira.test dihapus,
 * - seluruh baris lain dinormalisasi menjadi admin.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')
            ->where('email', 'viewer@samira.test')
            ->delete();

        DB::table('users')
            ->whereNull('role')
            ->orWhere('role', '!=', 'admin')
            ->update(['role' => 'admin']);
    }

    public function down(): void
    {
        // Konsep peran viewer tidak dikembalikan — tidak ada yang perlu dipulihkan.
    }
};
