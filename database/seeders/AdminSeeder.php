<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@umkmstock.test'],
            [
                'name' => 'Admin UMKM STOCK',
                'password' => Hash::make('Admin123!'),
                'role' => 'ADMIN',
            ]
        );
    }
}