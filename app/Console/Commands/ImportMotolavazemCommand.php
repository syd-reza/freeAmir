<?php

namespace App\Console\Commands;

use App\Enums\InvoiceType;
use App\Models\Customer;
use App\Models\Investor;
use App\Models\InvestorCapitalTransaction;
use App\Models\Invoice;
use App\Models\User;
use App\Services\CustomerService;
use App\Services\InvoiceService;
use Illuminate\Console\Command;
use Throwable;

/**
 * Import the 1405 Motolavazem workbook into the app:
 * the purchase invoices of the product sheet and the partner accounts of the
 * Asad / Nasir / Mohammadreza sheets.
 *
 * The data lives in a JSON payload built from the workbooks, so this command
 * holds no business figures of its own. Every row keeps the payload key in its
 * description, which makes a second run a no-op instead of a duplicate.
 */
class ImportMotolavazemCommand extends Command
{
    protected $signature = 'motolavazem:import {file : Path to the JSON payload} {--dry-run : Report the rows without writing them}';

    protected $description = 'Import the Motolavazem 1405 purchase invoices and partner capital accounts';

    public function handle(CustomerService $customers): int
    {
        $dryRun = (bool) $this->option('dry-run');

        try {
            $payload = json_decode((string) file_get_contents($this->argument('file')), true, 512, JSON_THROW_ON_ERROR);
        } catch (Throwable $exception) {
            $this->error('Cannot read the payload: '.$exception->getMessage());

            return self::FAILURE;
        }

        $user = User::query()->orderBy('id')->first();

        if (! $user) {
            $this->error('There is no user to own the imported records.');

            return self::FAILURE;
        }

        $supplier = $this->supplier($customers, (string) $payload['supplier_name'], $dryRun);
        $this->info('Supplier: '.$payload['supplier_name']);

        // The capital transaction comes first, because a purchase invoice of an
        // investment has to point at the transaction that financed it.
        [$createdTransactions, $skippedTransactions, $capitalIds] = $this->importPartners($payload['partners'] ?? [], $dryRun);

        $createdInvoices = 0;
        $skippedInvoices = 0;

        foreach ($payload['purchases'] as $group) {
            $key = (string) $group['key'];
            $date = jalaliInputToGregorian((string) $group['date']);
            $capitalKey = $group['capital_key'] ?? null;

            $items = array_map(fn (array $item): array => [
                'itemable_type' => 'product',
                'itemable_id' => (int) $item['product_id'],
                'quantity' => (float) $item['quantity'],
                'unit' => (float) $item['unit'],
                'discount' => 0,
                'vat' => 0,
                'description' => (string) $item['excel_title'],
            ], $group['items']);

            $total = array_sum(array_map(fn (array $item): float => $item['quantity'] * $item['unit'], $items));

            if ($this->alreadyImported($key, InvoiceType::BUY)) {
                $skippedInvoices++;
                $this->line("skip {$key}: already imported");

                continue;
            }

            if ($dryRun) {
                $createdInvoices++;
                $this->line(sprintf('plan %s (%s): %s lines, %s', $key, $group['date'], count($items), formatNumber($total)));

                continue;
            }

            $number = (int) floor((float) Invoice::withoutGlobalScopes()->max('number')) + 1;

            try {
                ['invoice' => $invoice] = InvoiceService::createInvoice($user, [
                    'title' => 'خرید موتولازم '.$group['date'],
                    'date' => $date,
                    'invoice_type' => InvoiceType::BUY,
                    'number' => $number,
                    'customer_id' => $supplier->id,
                    'investor_id' => $group['investor_id'] ?? null,
                    'investor_capital_transaction_id' => $capitalKey !== null ? ($capitalIds[$capitalKey] ?? null) : null,
                    'warehouse_id' => (int) $payload['warehouse_id'],
                    'description' => 'خرید از اکسل حساب موتولازم ۱۴۰۵ ['.$key.']',
                ], $items, approved: true);
            } catch (Throwable $exception) {
                $this->error("{$key} failed: ".$exception->getMessage());

                return self::FAILURE;
            }

            $createdInvoices++;
            $this->line(sprintf('created invoice %d #%d amount %s', $invoice->id, $invoice->number, formatNumber($invoice->amount)));
        }

        $this->newLine();
        $this->table(['', 'Created', 'Skipped'], [
            ['Purchase invoices', $createdInvoices, $skippedInvoices],
            ['Capital transactions', $createdTransactions, $skippedTransactions],
        ]);

        return self::SUCCESS;
    }

    private function supplier(CustomerService $customers, string $name, bool $dryRun): Customer
    {
        $supplier = Customer::withoutGlobalScopes()->where('name', $name)->first();

        if ($supplier || $dryRun) {
            return $supplier ?? new Customer(['name' => $name]);
        }

        return $customers->create([
            'name' => $name,
            'group_id' => Customer::withoutGlobalScopes()->whereNotNull('group_id')->value('group_id'),
            'fiscal_year_id' => getActiveFiscalYear(),
            'type' => 1,
            'desc' => 'طرف حساب خریدهای واردشده از اکسل موتولازم ۱۴۰۵',
        ]);
    }

    /**
     * @param  array<int, array{name: string, rows: array<int, array<string, mixed>>}>  $partners
     * @return array{0: int, 1: int, 2: array<string, int>}
     */
    private function importPartners(array $partners, bool $dryRun): array
    {
        $created = 0;
        $skipped = 0;
        $capitalIds = [];
        foreach ($partners as $partner) {
            if ($partner['rows'] === []) {
                continue;
            }

            $investor = $dryRun
                ? new Investor(['name' => $partner['name'], 'capital_amount' => 0])
                : Investor::withoutGlobalScopes()->firstOrCreate(
                    ['name' => $partner['name'], 'fiscal_year_id' => getActiveFiscalYear()],
                    [
                        'share_percent' => 0,
                        'capital_amount' => 0,
                        'is_active' => true,
                        'notes' => 'حساب واردشده از اکسل موتولازم ۱۴۰۵',
                    ]
                );

            foreach ($partner['rows'] as $row) {
                $key = (string) $row['key'];

                $existing = InvestorCapitalTransaction::query()
                    ->where('investor_id', $investor->id)
                    ->where('description', 'like', '%['.$key.']%')
                    ->first();

                if ($existing) {
                    $capitalIds[$key] = (int) $existing->id;
                    $skipped++;

                    continue;
                }

                $created++;

                if ($dryRun) {
                    continue;
                }

                $label = trim($row['title'].($row['desc'] !== '' ? ' - '.$row['desc'] : ''));

                $transaction = InvestorCapitalTransaction::create([
                    'investor_id' => $investor->id,
                    'type' => $row['type'],
                    'amount' => (float) $row['amount'],
                    'date' => jalaliInputToGregorian((string) $row['date']),
                    'description' => mb_substr($label, 0, 180).' ['.$key.']',
                ]);

                $capitalIds[$key] = (int) $transaction->id;
            }

            if (! $dryRun) {
                $investor->capital_amount = (float) $investor->capitalTransactions()->where('type', 'deposit')->sum('amount')
                    - (float) $investor->capitalTransactions()->where('type', 'withdraw')->sum('amount');
                $investor->save();

                $this->line(sprintf('%s: %d rows, balance %s', $investor->name, count($partner['rows']), formatNumber($investor->capital_amount)));
            }
        }

        return [$created, $skipped, $capitalIds];
    }

    private function alreadyImported(string $key, InvoiceType $type): bool
    {
        return Invoice::withoutGlobalScopes()
            ->where('invoice_type', $type)
            ->where('description', 'like', '%['.$key.']%')
            ->exists();
    }
}
