<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\EmployeeOrderSyncService;

class SyncEmployeeOrders extends Command
{
    protected $signature = 'employees:sync-operational-orders';

    protected $description = 'Synchronize employee records based on operational orders';

    public function handle(EmployeeOrderSyncService $service): int
    {
        $processed = $service->syncDueOrders();

        $this->info("Employee synchronization completed. Processed: {$processed}");

        return self::SUCCESS;
    }
}
