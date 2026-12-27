<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use App\Models\id_type;

class IDType extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        id_type::updateOrCreate(
            ['name' => 'LESP'],
            [
                'description' => 'License to Exercise Security Profession',
                'is_active' => 1,
                'created_by' => 1,
                'updated_by' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );
    }
}
