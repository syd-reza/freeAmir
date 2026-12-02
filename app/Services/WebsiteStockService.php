<?php

namespace App\Services;

use App\Enums\InvoiceStatus;
use App\Enums\InvoiceType;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\WebsiteOrder;
use App\Models\WebsiteStockLog;
use Illuminate\Support\Facades\Cache;

/**
 * Keeps the WooCommerce website stock in step with invoices that were
 * registered in the accounting app instead of on the website.
 *
 * Invoices created from site orders are skipped: WooCommerce already reduced
 * the website stock when those orders were placed.
 */
class WebsiteStockService
{
    public function __construct(private readonly WooCommerceStoreService $store) {}

    /**
     * Stock movement of the invoice on the website: -1 sold, +1 back to stock, 0 untouched.
     */
    public function direction(Invoice $invoice): int
    {
        return match ($invoice->invoice_type) {
            InvoiceType::SELL => -1,
            InvoiceType::RETURN_SELL => 1,
            InvoiceType::VOID => $invoice->voidedInvoice?->invoice_type === InvoiceType::SELL ? 1 : 0,
            default => 0,
        };
    }

    public function appliesTo(Invoice $invoice): bool
    {
        return $this->direction($invoice) !== 0 && ! $this->belongsToWebsiteOrder($invoice);
    }

    /**
     * Site orders already reduced the website stock, so their invoices must not reduce it again.
     */
    public function belongsToWebsiteOrder(Invoice $invoice): bool
    {
        $invoiceIds = array_values(array_filter([$invoice->id, $invoice->returned_invoice_id]));

        if ($invoiceIds === []) {
            return false;
        }

        return WebsiteOrder::query()->whereIn('invoice_id', $invoiceIds)->exists();
    }

    /**
     * Apply the invoice quantities to the website stock after it was approved.
     *
     * @param  array<int, float>|null  $quantities  product id => quantity; read from the invoice when null
     * @return array{products: int, skipped: int, errors: array<int, string>}
     */
    public function apply(Invoice $invoice, ?array $quantities = null): array
    {
        if (! $this->appliesTo($invoice) || $invoice->website_stock_synced_at !== null) {
            return $this->emptySummary();
        }

        $quantities ??= self::quantitiesFromItems($invoice->items()->get()->all());
        $summary = $this->push($invoice, $this->direction($invoice), $quantities);

        if ($summary['errors'] === []) {
            $invoice->forceFill(['website_stock_synced_at' => now()])->saveQuietly();
        }

        return $summary;
    }

    /**
     * Restore the website stock when an invoice that was already applied is unapproved.
     *
     * @param  array<int, float>|null  $quantities  product id => quantity of the previous version of the invoice
     * @return array{products: int, skipped: int, errors: array<int, string>}
     */
    public function revert(Invoice $invoice, ?array $quantities = null): array
    {
        if (! $this->appliesTo($invoice) || $invoice->website_stock_synced_at === null) {
            return $this->emptySummary();
        }

        $quantities ??= self::quantitiesFromItems($invoice->items()->get()->all());
        $summary = $this->push($invoice, -$this->direction($invoice), $quantities);

        $invoice->forceFill(['website_stock_synced_at' => null])->saveQuietly();

        return $summary;
    }

    /**
     * Apply every approved manual sell invoice that has not reached the website yet.
     *
     * @return array{invoices: int, products: int, skipped: int, errors: array<int, string>, finished_at?: string}
     */
    public function pushPendingInvoices(): array
    {
        $summary = ['invoices' => 0, 'products' => 0, 'skipped' => 0, 'errors' => []];

        $invoices = Invoice::query()
            ->whereIn('invoice_type', [InvoiceType::SELL, InvoiceType::RETURN_SELL, InvoiceType::VOID])
            ->whereIn('status', InvoiceStatus::approvedOrSettled())
            ->whereNull('website_stock_synced_at')
            ->orderBy('date')
            ->orderBy('id')
            ->get();

        foreach ($invoices as $invoice) {
            $result = $this->apply($invoice);

            $summary['products'] += $result['products'];
            $summary['skipped'] += $result['skipped'];

            foreach ($result['errors'] as $error) {
                $summary['errors'][] = 'Invoice #'.$invoice->number.': '.$error;
            }

            if ($result['products'] > 0) {
                $summary['invoices']++;
            }
        }

        $summary['finished_at'] = now()->toDateTimeString();
        Cache::put('store-stock-push:last', $summary, now()->addYear());

        return $summary;
    }

    /**
     * Aggregate invoice items into product id => sold quantity.
     *
     * @param  iterable<int, mixed>  $items  invoice item models or their array form
     * @return array<int, float>
     */
    public static function quantitiesFromItems(iterable $items): array
    {
        $quantities = [];

        foreach ($items as $item) {
            $type = is_array($item) ? ($item['itemable_type'] ?? null) : $item->itemable_type;

            if (! is_string($type) || ! in_array($type, [Product::class, 'product'], true)) {
                continue;
            }

            $productId = (int) (is_array($item) ? ($item['itemable_id'] ?? 0) : $item->itemable_id);

            if ($productId <= 0) {
                continue;
            }

            $quantity = (float) (is_array($item) ? ($item['quantity'] ?? 0) : $item->quantity);
            $quantities[$productId] = ($quantities[$productId] ?? 0.0) + $quantity;
        }

        return $quantities;
    }

    /**
     * @param  array<int, float>  $quantities
     * @return array{products: int, skipped: int, errors: array<int, string>}
     */
    private function push(Invoice $invoice, int $direction, array $quantities): array
    {
        $summary = $this->emptySummary();

        if ($direction === 0 || $quantities === []) {
            return $summary;
        }

        if (! $this->store->hasApiCredentials()) {
            $summary['errors'][] = __('WooCommerce REST API keys are not configured.');

            return $summary;
        }

        $products = Product::query()
            ->withoutGlobalScopes()
            ->whereIn('id', array_keys($quantities))
            ->get()
            ->keyBy('id');

        foreach ($quantities as $productId => $quantity) {
            $product = $products->get($productId);

            if (! $product instanceof Product || ! $product->website_id || $quantity <= 0) {
                $summary['skipped']++;

                continue;
            }

            $delta = $direction * $quantity;

            try {
                $adjustment = $this->store->adjustProductStock((int) $product->website_id, $delta);
            } catch (\Throwable $exception) {
                report($exception);
                $summary['errors'][] = $product->name.': '.$exception->getMessage();
                $this->logAdjustment($invoice, $product, $delta, null, null, 'failed', $exception->getMessage());

                continue;
            }

            $product->forceFill(['website_stock' => $adjustment['after'], 'website_synced_at' => now()])->saveQuietly();
            $summary['products']++;

            $this->logAdjustment($invoice, $product, $delta, $adjustment['before'], $adjustment['after'], 'applied');
        }

        return $summary;
    }

    /**
     * Record one website stock adjustment so the detailed sync report can list
     * every deducted or restored quantity with its invoice.
     */
    private function logAdjustment(
        Invoice $invoice,
        Product $product,
        float $delta,
        ?float $stockBefore,
        ?float $stockAfter,
        string $status,
        ?string $message = null
    ): void {
        try {
            WebsiteStockLog::create([
                'invoice_id' => $invoice->id,
                'invoice_number' => $invoice->number !== null ? (string) $invoice->number : null,
                'invoice_type' => $invoice->invoice_type->valueName(),
                'product_id' => $product->id,
                'product_name' => mb_substr((string) $product->name, 0, 200),
                'website_id' => $product->website_id ? (int) $product->website_id : null,
                'quantity' => $delta,
                'stock_before' => $stockBefore,
                'stock_after' => $stockAfter,
                'status' => $status,
                'message' => $message !== null ? mb_substr($message, 0, 1000) : null,
            ]);
        } catch (\Throwable $exception) {
            // Reporting must never break the stock adjustment itself.
            report($exception);
        }
    }

    /**
     * @return array{products: int, skipped: int, errors: array<int, string>}
     */
    private function emptySummary(): array
    {
        return ['products' => 0, 'skipped' => 0, 'errors' => []];
    }
}
