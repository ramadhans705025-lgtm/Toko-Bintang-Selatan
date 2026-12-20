<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['username' => 'admin'],
            [
                'name' => 'Admin Bintang Selatan',
                'email' => 'admin@bintangselatan.local',
                'role' => 'admin',
                'password' => 'admin123',
            ]
        );

        User::updateOrCreate(
            ['username' => 'pemilik'],
            [
                'name' => 'Pemilik Bintang Selatan',
                'email' => 'pemilik@bintangselatan.local',
                'role' => 'pemilik',
                'password' => 'pemilik123',
            ]
        );
    }
}