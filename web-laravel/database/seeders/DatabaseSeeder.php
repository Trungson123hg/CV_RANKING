<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $adminExists = User::where('email', 'admin@example.com')->exists();

        if ($adminExists == FALSE) {
            User::create([
                'name' => 'Quản trị viên',
                'email' => 'admin@example.com',
                'password' => Hash::make('123456'),
                'role' => 'admin',
            ]);
        }

        $hrExists = User::where('email', 'hr@example.com')->exists();

        if ($hrExists == FALSE) {
            User::create([
                'name' => 'Nhân viên HR',
                'email' => 'hr@example.com',
                'password' => Hash::make('123456'),
                'role' => 'hr',
            ]);
        }
    }
}
