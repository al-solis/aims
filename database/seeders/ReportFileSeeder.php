<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ReportFileSeeder extends Seeder
{
    public function run(): void
    {
        $reports = [
            [
                'form_code' => 'DDO',
                'report_file' => 'duty-detail-order',
                'alternate_file' => 'duty-detail-order-rev',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ];

        foreach ($reports as $report) {
            $exists = DB::table('report_files')
                ->whereRaw('LOWER(form_code) = LOWER(?)', [$report['form_code']])
                ->exists();

            if (!$exists) {
                DB::table('report_files')->insert([
                    'form_code' => $report['form_code'],
                    'report_file' => $report['report_file'],
                    'alternate_file' => $report['alternate_file'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            } else {
                DB::table('report_files')
                    ->whereRaw('LOWER(form_code) = LOWER(?)', [$report['form_code']])
                    ->update([
                        'report_file' => $report['report_file'],
                        'alternate_file' => $report['alternate_file'],
                        'updated_at' => now(),
                    ]);
            }
        }
    }
}