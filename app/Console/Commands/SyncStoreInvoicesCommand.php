<?php

namespace App\Console\Commands;

use App\Services\WooCommerceStoreService;
use Illuminate\Console\Command;

class SyncStoreInvoicesCommand extends Command
{
    protected $signature = 'store:sync-invoices';

    protected $description = 'Create sales invoices from completed website orders';

    public function handle(WooCommerceStoreService $service): int
    {
        $this->info('Creating sales invoices from website orders...');

        try {
            $summary = $service->syncInvoices();
        } catch (\Throwable $exception) {
            $this->error($exception->getMessage());
            report($exception);

            return self::FAILURE;
        }

        $this->table(
            ['Created', 'Skipped'],
            [[$summary['created'], $summary['skipped']]]
        );

        foreach (array_slice($summary['errors'], 0, 10) as $error) {
            $this->warn($error);
        }

        return self::SUCCESS;
    }
};