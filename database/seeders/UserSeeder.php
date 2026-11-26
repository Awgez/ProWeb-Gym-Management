<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Akun awal. Pakai firstOrCreate (key: email) -> aman dijalankan berulang;
 * akun yang sudah ada di database TIDAK diubah (password lama tetap).
 */
class UserSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            ['admin@gym.com',   'Administrator', 'admin',   'Admin12345'],
            ['trainer@gym.com', 'Gym Trainer',   'trainer', 'Trainer12345'],
            ['member@gym.com',  'Gym Member',    'member',  'Member12345'],
        ];

        foreach ($accounts as [$email, $name, $role, $password]) {
            User::firstOrCreate(
                ['email' => $email],
                ['name' => $name, 'password' => $password, 'role' => $role, 'status' => 'active']
            );
        }
    }
}
