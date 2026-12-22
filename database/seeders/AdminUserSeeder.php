<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@putraharapan.my.id'],
            [
                'name' => 'Panitia PPDB Putra Harapan',
                'phone' => '081234567890',
                'password' => Hash::make('password'),
                'role' => User::ROLE_ADMIN_PPDB,
                'auth_provider' => User::PROVIDER_LOCAL,
            ]
        );

        User::updateOrCreate(
            ['email' => 'ortu@example.com'],
            [
                'name' => 'Budi Santoso (Wali Calon Siswa)',
                'phone' => '081298765432',
                'password' => Hash::make('password'),
                'role' => User::ROLE_PARENT,
                'auth_provider' => User::PROVIDER_LOCAL,
            ]
        );
    }
}
