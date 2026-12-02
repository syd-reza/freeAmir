<?php

namespace App\Console\Commands;

use App\Services\WebsiteStockService;
use Illuminate\Console\Command;

class PushStoreStockCommand extends Command
{
    protected $signature = 'store:stock';

    protected $description = 'Deduct approved manual sell invoices from the WooCommerce website stock';

    public function handle(WebsiteStockService $service): int
    {
        $this->info('Applying manual sell invoices to the website stock...');

        try {
            $summary = $service->pushPendingInvoices();
        } catch (\Throwable $exception) {
            $this->error($exception->getMessage());
            report($exception);

            return self::FAILURE;
        }

        $this->table(
            ['Invoices', 'Products', 'Skipped', 'Errors'],
            [[$summary['invoices'], $summary['products'], $summary['skipped'], count($summary['errors'])]]
        );

        foreach (array_slice($summary['errors'], 0, 10) as $error) {
            $this->warn($error);
        }

        return $summary['errors'] === [] ? self::SUCCESS : self::FAILURE;
    }
}
