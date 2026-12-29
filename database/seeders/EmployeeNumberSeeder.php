<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use App\Models\employee;
use App\Models\numseq;

class EmployeeNumberSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        numseq::updateOrCreate(
            ['name' => 'employee_number'],
            [
                'current_number' => (int) employee::max(DB::raw('CAST(employee_code AS UNSIGNED)')),
                'number_length' => 5,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );
    }
}
