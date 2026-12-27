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
        $idTypes = [
            [
                'name' => 'LESP',
                'description' => 'License to Exercise Security Profession',
            ],
            [
                'name' => 'SSS',
                'description' => 'Social Security System',
            ],
            [
                'name' => 'TIN',
                'description' => 'Tax Identification Number',
            ],
            [
                'name' => 'PhilHealth',
                'description' => 'Philippine Health Insurance Corporation',
            ],
            [
                'name' => 'Pag-IBIG',
                'description' => 'Home Development Mutual Fund',
            ],
            [
                'name' => 'PhilID',
                'description' => 'Philippine Identification Card',
            ],
            [
                'name' => 'Driver License',
                'description' => 'Land Transportation Office Driver License',
            ],
            [
                'name' => 'Passport',
                'description' => 'Philippine Passport',
            ],
            [
                'name' => 'PRC',
                'description' => 'Professional Regulation Commission ID',
            ],
            [
                'name' => 'Voter ID',
                'description' => 'Commission on Elections Voter Identification',
            ],
        ];

        foreach ($idTypes as $idType) {
            id_type::updateOrCreate(
                ['name' => $idType['name']],
                [
                    'description' => $idType['description'],
                    'is_active' => 1,
                    'created_by' => 1,
                    'updated_by' => 1,
                ]
            );
        }
    }
}
