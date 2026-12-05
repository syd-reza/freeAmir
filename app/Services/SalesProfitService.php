<?php

namespace App\Services;

use App\Enums\InvoiceStatus;
use App\Enums\InvoiceType;
use App\Models\FiscalYear;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Product;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Matches every sold unit to the purchase-invoice line (lot) it came from.
 *
 * Profit is therefore the sale amount of a purchase lot minus the actual amount
 * paid for that lot, not the sale amount minus one shared purchase price stored
 * on the product. Lots are consumed FIFO; a sale line may pin a specific
 * purchase line through invoice_items.purchase_invoice_item_id.
 */
class SalesProfitService
{
    /** @var array<string, array{allocations: Collection<int, array<string, mixed>>, lots: array<string, array<string, mixed>>}> */
    private array $results = [];

    /**
     * Allocations up to the end of the active fiscal year, filtered to a period.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function allocations(?Carbon $start = null, ?Carbon $end = null): Collection
    {
        $allocations = $this->result($end)['allocations'];

        if ($start === null && $end === null) {
            return $allocations;
        }

        return $allocations->filter(function (array $allocation) use ($start, $end) {
            $date = $allocation['date'];

            return ($start === null || $date >= $start->toDateString())
                && ($end === null || $date <= $end->toDateString());
        })->values();
    }

    /**
     * Signed cost of every sale/return line, keyed by invoice item id.
     *
     * Sell lines are positive, return lines are negative, so callers can sum the
     * map next to the invoice line revenue without applying another sign.
     *
     * @return array<int, float>
     */
    public function costByItem(?Carbon $start = null, ?Carbon $end = null): array
    {
        $costs = [];

        foreach ($this->allocations($start, $end) as $allocation) {
            $itemId = (int) $allocation['sale_invoice_item_id'];
            $costs[$itemId] = ($costs[$itemId] ?? 0.0) + (float) $allocation['cost'];
        }

        return array_map(fn (float $cost) => round($cost, 2), $costs);
    }

    /**
     * @return array{sales_revenue: float, cost_of_goods: float, gross_profit: float, sold_quantity: float}
     */
    public function profitTotals(?Carbon $start = null, ?Carbon $end = null): array
    {
        $allocations = $this->allocations($start, $end);

        $revenue = round((float) $allocations->sum('revenue'), 2);
        $cost = round((float) $allocations->sum('cost'), 2);

        return [
            'sales_revenue' => $revenue,
            'cost_of_goods' => $cost,
            'gross_profit' => round($revenue - $cost, 2),
            'sold_quantity' => round((float) $allocations->sum('quantity'), 2),
        ];
    }

    /**
     * Realised profit grouped by product.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function profitByProduct(?Carbon $start = null, ?Carbon $end = null): Collection
    {
        return $this->allocations($start, $end)
            ->groupBy(fn (array $row) => (int) $row['product_id'])
            ->map(function (Collection $rows, int $productId) {
                $revenue = round((float) $rows->sum('revenue'), 2);
                $cost = round((float) $rows->sum('cost'), 2);

                return [
                    'product_id' => $productId,
                    'product_name' => $rows->first()['product_name'],
                    'quantity' => round((float) $rows->sum('quantity'), 2),
                    'revenue' => $revenue,
                    'cost' => $cost,
                    'profit' => round($revenue - $cost, 2),
                ];
            })
            ->values();
    }

    /**
     * Realised profit of every purchase invoice, so profit can be attributed to
     * the investor who financed that purchase.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function profitByPurchaseInvoice(?Carbon $start = null, ?Carbon $end = null): Collection
    {
        return $this->allocations($start, $end)
            ->filter(fn (array $row) => $row['purchase_invoice_id'] !== null)
            ->groupBy(fn (array $row) => (int) $row['purchase_invoice_id'])
            ->map(function (Collection $rows) {
                $revenue = round((float) $rows->sum('revenue'), 2);
                $cost = round((float) $rows->sum('cost'), 2);

                return [
                    'purchase_invoice_id' => (int) $rows->first()['purchase_invoice_id'],
                    'purchase_invoice_number' => $rows->first()['purchase_invoice_number'],
                    'purchase_invoice_date' => $rows->first()['purchase_invoice_date'],
                    'investor_id' => $rows->first()['investor_id'],
                    'investor_capital_transaction_id' => $rows->first()['investor_capital_transaction_id'],
                    'quantity' => round((float) $rows->sum('quantity'), 2),
                    'revenue' => $revenue,
                    'cost' => $cost,
                    'profit' => round($revenue - $cost, 2),
                ];
            })
            ->values();
    }

    /**
     * Purchase lots with their remaining quantity on the given date.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function lots(?Carbon $end = null): Collection
    {
        return collect($this->result($end)['lots'])
            ->sortBy([['date', 'asc'], ['purchase_invoice_id', 'asc'], ['id', 'asc']])
            ->values();
    }

    /**
     * Purchase lots that still have stock on the given date, suitable for a
     * manual lot selection on a sale line.
     *
     * When a sale invoice is being edited, its own allocations must be ignored so
     * the lot it already consumed is still offered instead of silently resetting
     * the sale back to FIFO.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function availableLots(?Carbon $asOf = null, ?int $excludingInvoiceId = null): Collection
    {
        return collect($this->result($asOf, $excludingInvoiceId)['lots'])
            ->filter(fn (array $lot) => $lot['remaining'] > 0)
            ->sortBy([['date', 'asc'], ['purchase_invoice_id', 'asc'], ['id', 'asc']])
            ->values();
    }

    /**
     * @return array{allocations: Collection<int, array<string, mixed>>, lots: array<string, array<string, mixed>>}
     */
    private function result(?Carbon $end, ?int $excludingInvoiceId = null): array
    {
        [$fiscalStart, $fiscalEnd] = FiscalYear::findOrFail(getActiveFiscalYear())->range();
        $end = $end?->copy()->endOfDay() ?? $fiscalEnd->copy()->endOfDay();

        // Allocations for an earlier date are made from events up to that date only.
        $key = $end->toDateString().'|'.($excludingInvoiceId ?? 0);

        if (isset($this->results[$key])) {
            return $this->results[$key];
        }

        $invoices = Invoice::query()
            ->when($excludingInvoiceId, fn ($query) => $query->where('id', '!=', $excludingInvoiceId))
            ->whereIn('status', InvoiceStatus::approvedOrSettled())
            ->whereIn('invoice_type', [
                InvoiceType::BUY,
                InvoiceType::BEGINNING_INVENTORY,
                InvoiceType::SELL,
                InvoiceType::RETURN_SELL,
                InvoiceType::RETURN_BUY,
                InvoiceType::VOID,
            ])
            ->whereDate('date', '<=', $end->toDateString())
            ->with([
                'items.itemable',
                'ancillaryCosts.items',
                'voidedInvoice.items',
                'returnedInvoice.items',
            ])
            ->orderBy('date')
            ->orderBy('id')
            ->get();

        $lots = [];
        $lotOrder = [];
        $allocations = [];
        $slices = [];

        foreach ($invoices as $invoice) {
            foreach ($invoice->items as $item) {
                if ($item->itemable_type !== Product::class) {
                    continue;
                }

                match ($invoice->invoice_type) {
                    InvoiceType::BUY, InvoiceType::BEGINNING_INVENTORY => $this->addLot($invoice, $item, $lots, $lotOrder),
                    InvoiceType::RETURN_BUY => $this->removeReturnedBuyQuantity($invoice, $item, $lots, $lotOrder),
                    InvoiceType::SELL => $this->allocateSale($invoice, $item, $lots, $lotOrder, $allocations, $slices),
                    InvoiceType::RETURN_SELL => $this->reverseSale($invoice, $item, $lots, $allocations, $slices),
                    InvoiceType::VOID => $this->handleVoid($invoice, $item, $lots, $lotOrder, $allocations, $slices),
                    default => null,
                };
            }
        }

        return $this->results[$key] = [
            'allocations' => collect($allocations)->sortBy([
                ['date', 'asc'],
                ['sale_invoice_id', 'asc'],
                ['sale_invoice_item_id', 'asc'],
            ])->values(),
            'lots' => $lots,
        ];
    }

    /**
     * @param  array<string, array<string, mixed>>  $lots
     * @param  array<int, array<int, string>>  $lotOrder
     */
    private function addLot(Invoice $invoice, InvoiceItem $item, array &$lots, array &$lotOrder): void
    {
        $quantity = (float) $item->quantity;

        if ($quantity <= 0) {
            return;
        }

        $key = (string) $item->id;

        $lots[$key] = [
            'id' => (int) $item->id,
            'purchase_invoice_id' => (int) $invoice->id,
            'purchase_invoice_number' => $invoice->number,
            'purchase_invoice_item_id' => (int) $item->id,
            'date' => $invoice->date->toDateString(),
            'product_id' => (int) $item->itemable_id,
            'product_name' => $item->itemable?->name,
            'product_code' => $item->itemable?->code,
            'quantity' => round($quantity, 2),
            'remaining' => $quantity,
            'unit_cost' => round($this->purchaseUnitCost($invoice, $item), 2),
            'investor_id' => $invoice->investor_id ? (int) $invoice->investor_id : null,
            'investor_capital_transaction_id' => $invoice->investor_capital_transaction_id
                ? (int) $invoice->investor_capital_transaction_id
                : null,
        ];

        $lotOrder[(int) $item->itemable_id][] = $key;
    }

    /**
     * A buy return removes units from stock. Prefer the lot of the returned buy
     * line, then fall back to the newest lots of the same product.
     *
     * @param  array<string, array<string, mixed>>  $lots
     * @param  array<int, array<int, string>>  $lotOrder
     */
    private function removeReturnedBuyQuantity(Invoice $invoice, InvoiceItem $item, array &$lots, array &$lotOrder): void
    {
        $remaining = (float) $item->quantity;

        if ($remaining <= 0) {
            return;
        }

        $originalItem = $this->originalItem($invoice, $item);

        if ($originalItem !== null && isset($lots[(string) $originalItem->id])) {
            $take = min($remaining, (float) $lots[(string) $originalItem->id]['remaining']);
            $lots[(string) $originalItem->id]['remaining'] -= $take;
            $remaining -= $take;
        }

        if ($remaining <= 0) {
            return;
        }

        foreach (array_reverse($lotOrder[(int) $item->itemable_id] ?? []) as $key) {
            if ($remaining <= 0) {
                break;
            }

            $take = min($remaining, (float) $lots[$key]['remaining']);
            $lots[$key]['remaining'] -= $take;
            $remaining -= $take;
        }
    }

    /**
     * @param  array<string, array<string, mixed>>  $lots
     * @param  array<int, array<int, string>>  $lotOrder
     * @param  array<int, array<string, mixed>>  $allocations
     * @param  array<int, array<int, array{index: int, remaining: float}>>  $slices
     */
    private function allocateSale(Invoice $invoice, InvoiceItem $item, array &$lots, array &$lotOrder, array &$allocations, array &$slices): void
    {
        $quantity = (float) $item->quantity;

        if ($quantity <= 0) {
            return;
        }

        $remaining = $quantity;
        $unitPrice = $this->saleUnitPrice($item);
        $manualKey = $item->purchase_invoice_item_id ? (string) $item->purchase_invoice_item_id : null;

        if ($manualKey !== null && isset($lots[$manualKey])
            && (int) $lots[$manualKey]['product_id'] === (int) $item->itemable_id
            && $lots[$manualKey]['date'] <= $invoice->date->toDateString()
            && $lots[$manualKey]['remaining'] > 0) {
            $take = min($remaining, (float) $lots[$manualKey]['remaining']);
            $this->pushAllocation($allocations, $slices, $invoice, $item, $lots[$manualKey], $take, $unitPrice, 'manual');
            $lots[$manualKey]['remaining'] -= $take;
            $remaining -= $take;
        }

        foreach ($lotOrder[(int) $item->itemable_id] ?? [] as $key) {
            if ($remaining <= 0) {
                break;
            }

            $lot = $lots[$key];

            if ($lot['remaining'] <= 0 || $lot['date'] > $invoice->date->toDateString()) {
                continue;
            }

            $take = min($remaining, (float) $lot['remaining']);
            $this->pushAllocation($allocations, $slices, $invoice, $item, $lot, $take, $unitPrice, 'fifo');
            $lots[$key]['remaining'] -= $take;
            $remaining -= $take;
        }

        if ($remaining > 0) {
            // No purchase lot is left (legacy data or oversell). Keep the report
            // working with the historical cost snapshot instead of inventing cost.
            $this->pushAllocation(
                $allocations,
                $slices,
                $invoice,
                $item,
                [
                    'id' => null,
                    'purchase_invoice_id' => null,
                    'purchase_invoice_number' => null,
                    'purchase_invoice_item_id' => null,
                    'date' => $invoice->date->toDateString(),
                    'product_id' => (int) $item->itemable_id,
                    'product_name' => $item->itemable?->name,
                    'product_code' => $item->itemable?->code,
                    'unit_cost' => $this->fallbackUnitCost($item),
                    'investor_id' => null,
                    'investor_capital_transaction_id' => null,
                ],
                $remaining,
                $unitPrice,
                'fallback'
            );
        }
    }

    /**
     * Reverse the sold units of an original sell line, using the same lots and
     * prices that were used when it was sold.
     *
     * @param  array<string, array<string, mixed>>  $lots
     * @param  array<int, array<string, mixed>>  $allocations
     * @param  array<int, array<int, array{index: int, remaining: float}>>  $slices
     */
    private function reverseSale(Invoice $invoice, InvoiceItem $item, array &$lots, array &$allocations, array &$slices): void
    {
        $quantity = (float) $item->quantity;

        if ($quantity <= 0) {
            return;
        }

        $originalItem = $this->originalItem($invoice, $item);

        if ($originalItem === null) {
            return;
        }

        $this->reverseSlices($invoice, $item, $originalItem, $quantity, $lots, $allocations, $slices);
    }

    /**
     * @param  array<string, array<string, mixed>>  $lots
     * @param  array<int, array<string, mixed>>  $allocations
     * @param  array<int, array<int, array{index: int, remaining: float}>>  $slices
     */
    private function reverseSlices(Invoice $invoice, InvoiceItem $returnItem, InvoiceItem $originalItem, float $quantity, array &$lots, array &$allocations, array &$slices): void
    {
        $remaining = $quantity;
        $itemSlices = $slices[(int) $originalItem->id] ?? [];

        foreach (array_reverse($itemSlices) as $slicePosition => $slice) {
            if ($remaining <= 0) {
                break;
            }

            $take = min($remaining, (float) $slice['remaining']);

            if ($take <= 0) {
                continue;
            }

            $allocation = $allocations[$slice['index']];
            $index = count($allocations);

            $allocations[$index] = [
                ...$allocation,
                'sale_invoice_item_id' => (int) $returnItem->id,
                'sale_invoice_id' => (int) $invoice->id,
                'sale_invoice_number' => $invoice->number,
                'date' => $invoice->date->toDateString(),
                'quantity' => -round($take, 2),
                'revenue' => round(-$take * (float) $allocation['sale_unit_price'], 2),
                'cost' => round(-$take * (float) $allocation['purchase_unit_price'], 2),
                'profit' => round(-$take * ((float) $allocation['sale_unit_price'] - (float) $allocation['purchase_unit_price']), 2),
                'source' => 'return',
            ];

            $sliceIndex = array_key_last($itemSlices) - $slicePosition;
            $slices[(int) $originalItem->id][$sliceIndex]['remaining'] -= $take;
            $remaining -= $take;

            if ($allocation['purchase_invoice_item_id'] !== null && isset($lots[(string) $allocation['purchase_invoice_item_id']])) {
                $lots[(string) $allocation['purchase_invoice_item_id']]['remaining'] += $take;
            }
        }

        if ($remaining > 0) {
            $unitPrice = $this->saleUnitPrice($returnItem);
            $unitCost = $this->fallbackUnitCost($originalItem);
            $index = count($allocations);

            $allocations[$index] = [
                'sale_invoice_item_id' => (int) $returnItem->id,
                'sale_invoice_id' => (int) $invoice->id,
                'sale_invoice_number' => $invoice->number,
                'date' => $invoice->date->toDateString(),
                'product_id' => (int) $returnItem->itemable_id,
                'product_name' => $returnItem->itemable?->name,
                'product_code' => $returnItem->itemable?->code,
                'quantity' => -round($remaining, 2),
                'sale_unit_price' => $unitPrice,
                'purchase_unit_price' => $unitCost,
                'purchase_invoice_item_id' => null,
                'purchase_invoice_id' => null,
                'purchase_invoice_number' => null,
                'purchase_invoice_date' => null,
                'investor_id' => null,
                'investor_capital_transaction_id' => null,
                'revenue' => round(-$remaining * $unitPrice, 2),
                'cost' => round(-$remaining * $unitCost, 2),
                'profit' => round(-$remaining * ($unitPrice - $unitCost), 2),
                'source' => 'return-fallback',
            ];
        }
    }

    /**
     * @param  array<string, array<string, mixed>>  $lots
     * @param  array<int, array<int, string>>  $lotOrder
     * @param  array<int, array<string, mixed>>  $allocations
     * @param  array<int, array<int, array{index: int, remaining: float}>>  $slices
     */
    private function handleVoid(Invoice $invoice, InvoiceItem $item, array &$lots, array &$lotOrder, array &$allocations, array &$slices): void
    {
        $voided = $invoice->voidedInvoice;

        if ($voided === null) {
            return;
        }

        $originalItem = $voided->items->first(
            fn (InvoiceItem $candidate) => (int) $candidate->itemable_id === (int) $item->itemable_id
                && $candidate->itemable_type === $item->itemable_type
        );

        if ($originalItem === null) {
            return;
        }

        if (in_array($voided->invoice_type, [InvoiceType::BUY, InvoiceType::BEGINNING_INVENTORY], true)) {
            $this->removeVoidedBuyQuantity($originalItem, $lots, $lotOrder);

            return;
        }

        if ($voided->invoice_type === InvoiceType::RETURN_BUY) {
            $returnedItem = $this->originalItem($voided, $originalItem);

            if ($returnedItem !== null && isset($lots[(string) $returnedItem->id])) {
                $lots[(string) $returnedItem->id]['remaining'] += (float) $item->quantity;
            }

            return;
        }

        if ($voided->invoice_type === InvoiceType::SELL) {
            $this->reverseSlices($invoice, $item, $originalItem, (float) $item->quantity, $lots, $allocations, $slices);

            return;
        }

        if ($voided->invoice_type === InvoiceType::RETURN_SELL) {
            $this->allocateSale($invoice, $item, $lots, $lotOrder, $allocations, $slices);
        }
    }

    /**
     * @param  array<string, array<string, mixed>>  $lots
     * @param  array<int, array<int, string>>  $lotOrder
     */
    private function removeVoidedBuyQuantity(InvoiceItem $originalItem, array &$lots, array &$lotOrder): void
    {
        if (! isset($lots[(string) $originalItem->id])) {
            return;
        }

        $remaining = (float) $lots[(string) $originalItem->id]['remaining'];
        $lots[(string) $originalItem->id]['remaining'] = 0;

        if ($remaining <= 0) {
            return;
        }

        // The voided lot had already been partly consumed; do not let later
        // sales consume the voided purchase line.
        foreach (array_reverse($lotOrder[(int) $originalItem->itemable_id] ?? []) as $key) {
            if ($key === (string) $originalItem->id) {
                continue;
            }

            if ($remaining <= 0) {
                break;
            }

            $take = min($remaining, (float) $lots[$key]['remaining']);
            $lots[$key]['remaining'] -= $take;
            $remaining -= $take;
        }
    }

    private function originalItem(Invoice $invoice, InvoiceItem $item): ?InvoiceItem
    {
        $originalInvoice = $invoice->returnedInvoice ?? $invoice->voidedInvoice;

        if ($originalInvoice === null) {
            return null;
        }

        return $originalInvoice->items->first(
            fn (InvoiceItem $candidate) => (int) $candidate->itemable_id === (int) $item->itemable_id
                && $candidate->itemable_type === $item->itemable_type
        );
    }

    /**
     * @param  array<int, array<string, mixed>>  $allocations
     * @param  array<int, array<int, array{index: int, remaining: float}>>  $slices
     * @param  array<string, mixed>  $lot
     */
    private function pushAllocation(array &$allocations, array &$slices, Invoice $invoice, InvoiceItem $item, array $lot, float $quantity, float $saleUnitPrice, string $source): void
    {
        if ($quantity <= 0) {
            return;
        }

        $purchaseUnitPrice = (float) $lot['unit_cost'];
        $index = count($allocations);

        $allocations[$index] = [
            'sale_invoice_item_id' => (int) $item->id,
            'sale_invoice_id' => (int) $invoice->id,
            'sale_invoice_number' => $invoice->number,
            'date' => $invoice->date->toDateString(),
            'product_id' => (int) $item->itemable_id,
            'product_name' => $item->itemable?->name,
            'product_code' => $item->itemable?->code,
            'quantity' => round($quantity, 2),
            'sale_unit_price' => round($saleUnitPrice, 2),
            'purchase_unit_price' => round($purchaseUnitPrice, 2),
            'purchase_invoice_item_id' => $lot['id'],
            'purchase_invoice_id' => $lot['purchase_invoice_id'],
            'purchase_invoice_number' => $lot['purchase_invoice_number'],
            'purchase_invoice_date' => $lot['date'],
            'investor_id' => $lot['investor_id'],
            'investor_capital_transaction_id' => $lot['investor_capital_transaction_id'],
            'revenue' => round($quantity * $saleUnitPrice, 2),
            'cost' => round($quantity * $purchaseUnitPrice, 2),
            'profit' => round($quantity * ($saleUnitPrice - $purchaseUnitPrice), 2),
            'source' => $source,
        ];

        $slices[(int) $item->id][] = [
            'index' => $index,
            'remaining' => $quantity,
        ];
    }

    private function purchaseUnitCost(Invoice $invoice, InvoiceItem $item): float
    {
        $quantity = (float) $item->quantity;

        if ($quantity <= 0) {
            return 0.0;
        }

        $net = (float) $item->amount - (float) ($item->vat ?? 0);
        $ancillary = (float) $invoice->ancillaryCosts
            ->where('status', InvoiceStatus::APPROVED)
            ->flatMap->items
            ->where('product_id', $item->itemable_id)
            ->sum('amount');

        return ($net + $ancillary) / $quantity;
    }

    private function saleUnitPrice(InvoiceItem $item): float
    {
        $quantity = (float) $item->quantity;

        if ($quantity <= 0) {
            return 0.0;
        }

        return ((float) $item->amount - (float) ($item->vat ?? 0)) / $quantity;
    }

    private function fallbackUnitCost(InvoiceItem $item): float
    {
        if ((float) $item->cog_after > 0) {
            return (float) $item->cog_after;
        }

        return (float) ($item->unit_cost ?? 0);
    }
}
