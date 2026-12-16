<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->call([
            ProductSeeder::class,
        ]);

        User::firstOrCreate(
            ['email' => 'demo@aethesa.com'],
            [
                'name' => 'Demo Aethesa',
                'password' => 'Aethesa@123',
            ]
        );
    }
}
