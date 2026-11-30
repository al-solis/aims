<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ClusterSeeder extends Seeder
{
    public function run(): void
    {
        $userId = DB::table('users')->value('id') ?? 1;

        $clusters = [
            [
                'name' => 'Region I',
                'description' => 'Ilocos Region',
            ],
            [
                'name' => 'Region II',
                'description' => 'Cagayan Valley',
            ],
            [
                'name' => 'Region III',
                'description' => 'Central Luzon',
            ],
            [
                'name' => 'Region IV‑A',
                'description' => 'CALABARZON',
            ],
            [
                'name' => 'MIMAROPA',
                'description' => 'MIMAROPA Region',
            ],
            [
                'name' => 'Region V',
                'description' => 'Bicol Region',
            ],
            [
                'name' => 'Region VI',
                'description' => 'Western Visayas',
            ],
            [
                'name' => 'Region VII',
                'description' => 'Central Visayas',
            ],
            [
                'name' => 'Region VIII',
                'description' => 'Eastern Visayas',
            ],
            [
                'name' => 'Region IX',
                'description' => 'Zamboanga Peninsula',
            ],
            [
                'name' => 'Region X',
                'description' => 'Northern Mindanao',
            ],
            [
                'name' => 'Region XI',
                'description' => 'Davao Region',
            ],
            [
                'name' => 'Region XII',
                'description' => 'SOCCSKSARGEN',
            ],
            [
                'name' => 'Region XIII',
                'description' => 'Caraga',
            ],
            [
                'name' => 'NCR',
                'description' => 'National Capital Region',
            ],
            [
                'name' => 'CAR',
                'description' => 'Cordillera Administrative Region',
            ],
            [
                'name' => 'BARMM',
                'description' => 'Bangsamoro Autonomous Region in Muslim Mindanao',
            ],
            [
                'name' => 'NIR',
                'description' => 'Negros Island Region',
            ],
        ];

        foreach ($clusters as $cluster) {
            DB::table('clusters')->updateOrInsert(
                ['name' => $cluster['name']],
                [
                    'description' => $cluster['description'],
                    'is_active' => true,
                    'created_by' => $userId,
                    'updated_by' => $userId,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }
    }
}
