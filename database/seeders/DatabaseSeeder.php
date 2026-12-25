<?php

namespace Database\Seeders;

use App\Models\Level;
use App\Models\TypeOfService;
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
        $adminLevel = Level::firstOrCreate(['level_name' => 'Administrator']);
        $operatorLevel = Level::firstOrCreate(['level_name' => 'Operator']);
        $pimpinanLevel = Level::firstOrCreate(['level_name' => 'Pimpinan']);

        User::firstOrCreate(
            ['email' => 'admin@laundry.test'],
            [
                'id_level' => $adminLevel->id,
                'name' => 'Super Admin',
                'password' => 'password',
            ]
        );

        User::firstOrCreate(
            ['email' => 'operator@laundry.test'],
            [
                'id_level' => $operatorLevel->id,
                'name' => 'Kasir / Operator',
                'password' => 'password',
            ]
        );

        User::firstOrCreate(
            ['email' => 'pimpinan@laundry.test'],
            [
                'id_level' => $pimpinanLevel->id,
                'name' => 'Pimpinan / Owner',
                'password' => 'password',
            ]
        );

        $services = [
            ['service_name' => 'Cuci dan Gosok', 'price' => 5000, 'description' => 'Cuci dan gosok per kg'],
            ['service_name' => 'Hanya Cuci', 'price' => 4500, 'description' => 'Hanya cuci per kg'],
            ['service_name' => 'Hanya Gosok', 'price' => 5000, 'description' => 'Hanya gosok per kg'],
            ['service_name' => 'Laundry Besar', 'price' => 7000, 'description' => 'Selimut, Karpet, Mantel, Sprei per kg'],
        ];

        foreach ($services as $service) {
            TypeOfService::firstOrCreate(
                ['service_name' => $service['service_name']],
                ['price' => $service['price'], 'description' => $service['description']]
            );
        }
    }
}
