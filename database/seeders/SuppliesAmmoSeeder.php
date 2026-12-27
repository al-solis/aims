<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\suppliescategory;

class SuppliesAmmoSeeder extends Seeder
{
    public function run(): void
    {
        suppliescategory::updateOrCreate(
            ['supplies_code' => 'AMMO'],
            [
                'name' => 'Ammunition',
                'description' => 'Material fired, scattered, dropped, or detonated from any weapon or weapon system',
                'is_active' => 1,
                'created_by' => 1,
                'updated_by' => 1,
            ]
        );
    }
}