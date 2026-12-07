<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SuperAdminSeeder extends Seeder
{
    /**
     * Membuat akun Super Admin bawaan.
     * Memakai updateOrCreate, jadi aman dijalankan berulang kali (tidak membuat data ganda).
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['username' => 'superadmin'],
            [
                'password' => Hash::make('admin123'),
                'nama_lengkap' => 'Super Admin SISPRAK',
                'prodi' => null,
                'role' => 'super_admin',
                'is_active' => true,
                'created_at' => now(),
            ]
        );
    }
}
