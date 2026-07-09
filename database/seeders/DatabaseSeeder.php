<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        \App\Models\Level::insert([
            ['level_name' => 'Administrator'],
            ['level_name' => 'Operator'],
            ['level_name' => 'Pimpinan'],
        ]);

        \App\Models\User::create([
            'id_level' => 1,
            'name' => 'Super Admin',
            'email' => 'admin@laundry.test',
            'password' => bcrypt('password'),
        ]);

        \App\Models\User::create([
            'id_level' => 2,
            'name' => 'Kasir / Operator',
            'email' => 'operator@laundry.test',
            'password' => bcrypt('password'),
        ]);

        \App\Models\User::create([
            'id_level' => 3,
            'name' => 'Pimpinan / Owner',
            'email' => 'pimpinan@laundry.test',
            'password' => bcrypt('password'),
        ]);

        \App\Models\TypeOfService::insert([
            ['service_name' => 'Cuci dan Gosok', 'price' => 5000, 'description' => 'Cuci dan gosok per kg'],
            ['service_name' => 'Hanya Cuci', 'price' => 4500, 'description' => 'Hanya cuci per kg'],
            ['service_name' => 'Hanya Gosok', 'price' => 5000, 'description' => 'Hanya gosok per kg'],
            ['service_name' => 'Laundry Besar', 'price' => 7000, 'description' => 'Selimut, Karpet, Mantel, Sprei per kg'],
        ]);
    }
}
