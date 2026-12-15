<?php

namespace App\Services;

use App\Models\AssignmentOrder;
use App\Models\RelievedOrder;
use App\Models\BacktoWork;
use App\Models\awol_order;
use Illuminate\Support\Facades\DB;

class EmployeeOrderSyncService
{
    protected array $models = [
        AssignmentOrder::class,
        RelievedOrder::class,
        BacktoWork::class,
        awol_order::class,
    ];

    /**
     * Check all operational orders that are due for synchronization.
     */
    public function syncDueOrders(): int
    {
        $processed = 0;

        foreach ($this->models as $model) {

            $model::where('push_update', 1)
                ->where('status', 1)
                ->where('effectivity_date', '<=', today()->toDateString())
                ->orderBy('effectivity_date')
                ->orderBy('id')
                ->chunkById(100, function ($orders) use (&$processed, $model) {

                    foreach ($orders as $order) {
                        if ($this->syncOrder($model, $order->id)) {
                            $processed++;
                        }
                    }

                });
        }

        return $processed;
    }

    /**
     * Synchronize an individual operational order.
     */
    public function syncOrder(string $model, int $id): bool
    {
        return DB::transaction(function () use ($model, $id) {

            // Lock the record to prevent simultaneous processing.
            $order = $model::whereKey($id)
                ->lockForUpdate()
                ->first();

            if (
                !$order ||
                (int) $order->push_update !== 1 ||
                (int) $order->status !== 1 ||
                $order->effectivity_date > today()->toDateString()
            ) {
                return false;
            }

            // Preserve your existing latest-record rule.
            $latestId = $model::where('employee_id', $order->employee_id)
                ->where('status', 1)
                ->orderByDesc('id')
                ->value('id');

            if ((int) $latestId === (int) $order->id) {

                $updateData = [];

                if ($order->to_location_id) {
                    $updateData['location_id'] = $order->to_location_id;
                }

                if (!empty($order->position_id)) {
                    $updateData['position_id'] = $order->position_id;
                }

                if (!empty($updateData)) {
                    DB::table('employees')
                        ->where('id', $order->employee_id)
                        ->update($updateData);
                }
            }

            // Mark as processed even if this is no longer
            // the latest active order.
            $order->push_update = 0;
            $order->save();

            return true;
        });
    }
}
