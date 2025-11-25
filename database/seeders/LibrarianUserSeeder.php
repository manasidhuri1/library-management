<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash; 

class LibrarianUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'librarian@gmail.com'], // unique check
            [
                'name' => 'Main Librarian',
                'password' => Hash::make('password123'),
                'role' => 'librarian',
            ]
        );
    }
}
