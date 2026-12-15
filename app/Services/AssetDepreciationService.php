<?php

namespace App\Services;

use App\Models\asset;
use Carbon\Carbon;

/**
 * Straight-line depreciation schedule (monthly, full-month convention).
 *
 *  - Depreciable amount = cost - salvage value
 *  - Monthly expense    = depreciable amount / useful life (months), rounded to centavos
 *  - Starts on the month of the placed-in-service date + "start depreciation after (months)"
 *  - The last month absorbs any rounding difference, so the book value ends exactly at salvage value
 *  - No schedule until a placed-in-service date and a useful life are set
 */
class AssetDepreciationService
{
    public function build(asset $asset, ?Carbon $asOf = null): array
    {
        $asOf = ($asOf ?? now())->copy();

        $cost = round((float) $asset->cost, 2);
        $salvage = round(min((float) $asset->salvage_value, $cost), 2);
        $months = (int) $asset->useful_life_months;
        // First month of depreciation = month placed in service + start offset (computed here, no model accessor needed)
        $start = $asset->placed_in_service_date
            ? Carbon::parse($asset->placed_in_service_date)
                ->startOfMonth()
                ->addMonths((int) $asset->depreciation_start_months)
            : null;

        $missing = [];
        if (!$asset->placed_in_service_date) {
            $missing[] = 'placed-in-service date';
        }
        if ($months < 1) {
            $missing[] = 'useful life (months)';
        }
        if ($cost <= 0) {
            $missing[] = 'acquisition cost';
        }

        if ($missing) {
            return ['ready' => false, 'missing' => $missing, 'rows' => [], 'summary' => []];
        }

        $depreciable = round($cost - $salvage, 2);
        $monthly = round($depreciable / $months, 2);

        $rows = [];
        $accumulated = 0.0;
        $bookValue = $cost;

        for ($i = 1; $i <= $months; $i++) {
            $periodStart = $start->copy()->addMonths($i - 1);
            $periodEnd = $periodStart->copy()->endOfMonth();

            $expense = $i === $months ? round($depreciable - $accumulated, 2) : $monthly;
            $beginning = $bookValue;
            $accumulated = round($accumulated + $expense, 2);
            $bookValue = round($cost - $accumulated, 2);

            $rows[] = [
                'no' => $i,
                'period_start' => $periodStart,
                'period_end' => $periodEnd,
                'beginning' => $beginning,
                'expense' => $expense,
                'accumulated' => $accumulated,
                'ending' => $bookValue,
                'elapsed' => $periodEnd->lte($asOf),
            ];
        }

        $elapsedRows = array_values(array_filter($rows, fn($r) => $r['elapsed']));
        $last = $elapsedRows ? end($elapsedRows) : null;

        return [
            'ready' => true,
            'missing' => [],
            'rows' => $rows,
            'summary' => [
                'cost' => $cost,
                'salvage' => $salvage,
                'depreciable' => $depreciable,
                'monthly' => $monthly,
                'months' => $months,
                'placed_in_service' => Carbon::parse($asset->placed_in_service_date),
                'start' => $rows[0]['period_start'],
                'end' => $rows[$months - 1]['period_end'],
                'as_of' => $asOf,
                'months_elapsed' => count($elapsedRows),
                'accumulated_to_date' => $last ? $last['accumulated'] : 0.0,
                'book_value_to_date' => $last ? $last['ending'] : $cost,
                'fully_depreciated' => count($elapsedRows) === $months,
            ],
        ];
    }
}