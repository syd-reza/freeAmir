<?php

namespace App\Services;

use App\Enums\InvoiceStatus;
use App\Enums\InvoiceType;
use App\Models\Investor;
use App\Models\InvestorCapitalTransaction;
use App\Models\InvestorPurchase;
use App\Models\InvoiceItem;
use App\Models\Product;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class InvestorPortfolioService
{
    /**
     * Build the investor product portfolio, its FIFO sales allocation and the profit of a period.
     *
     * Purchased products are kept as separate lots so every capital injection can be traced to the
     * products it bought. Sales are allocated first-in-first-out: the investor who purchased a
     * product earliest is the first one to have that product sold on their behalf.
     *
     * @return array{
     *     start: Carbon,
     *     end: Carbon,
     *     rows: Collection,
     *     allocations: Collection,
     *     capitalGroups: Collection,
     *     totals: array<string, float>
     * }
     */
    public function summary(Investor $investor, Carbon $start, Carbon $end): array
    {
        // Priority between investors is only meaningful when every lot of the product takes part
        // in the allocation, so all purchase lots of the fiscal year are allocated together.
        $allPurchases = InvestorPurchase::query()
            ->whereDate('date', '<=', $end->toDateString())
            ->with(['product', 'capitalTransaction'])
            ->orderBy('date')
            ->orderBy('id')
            ->get();

        [$allocations, $remaining] = $this->allocateSales($allPurchases, $end);

        $purchases = $allPurchases->where('investor_id', $investor->id)->values();
        $lotIds = $purchases->pluck('id')->map(fn ($id) => (int) $id)->all();

        $allocations = collect($allocations)
            ->filter(fn (array $allocation) => in_array((int) $allocation['purchase_id'], $lotIds, true))
            ->values();

        $rows = $purchases->map(function (InvestorPurchase $purchase) use ($allocations, $remaining, $start, $end) {
            $purchaseAllocations = $allocations->where('purchase_id', $purchase->id);
            $periodAllocations = $purchaseAllocations->filter(
                fn (array $allocation) => $allocation['date'] >= $start->toDateString()
                    && $allocation['date'] <= $end->toDateString()
            );

            $revenue = round($periodAllocations->sum(fn (array $allocation) => $allocation['quantity'] * $allocation['sale_unit_price']), 2);
            $cost = round($periodAllocations->sum(fn (array $allocation) => $allocation['quantity'] * $allocation['purchase_unit_price']), 2);

            return [
                'id' => $purchase->id,
                'date' => $purchase->date,
                'product_name' => $purchase->product?->name,
                'product_code' => $purchase->product?->code,
                'capital' => $purchase->capitalTransaction,
                'quantity' => (float) $purchase->quantity,
                'unit_price' => (float) $purchase->unit_price,
                'cost' => $purchase->totalPrice(),
                'sold_quantity' => round((float) $purchaseAllocations->sum('quantity'), 2),
                'remaining_quantity' => round((float) ($remaining[$purchase->id] ?? 0), 2),
                'sold_in_period' => round((float) $periodAllocations->sum('quantity'), 2),
                'revenue_in_period' => $revenue,
                'cost_in_period' => $cost,
                'profit_in_period' => round($revenue - $cost, 2),
            ];
        });

        $rows = collect($rows);

        $periodAllocations = $allocations->filter(
            fn (array $allocation) => $allocation['date'] >= $start->toDateString()
                && $allocation['date'] <= $end->toDateString()
        );

        $totals = [
            'purchased_cost' => round((float) $rows->sum('cost'), 2),
            'purchased_quantity' => round((float) $rows->sum('quantity'), 2),
            'sold_quantity' => round((float) $rows->sum('sold_quantity'), 2),
            'remaining_quantity' => round((float) $rows->sum('remaining_quantity'), 2),
            'remaining_value' => round($rows->sum(fn (array $row) => $row['remaining_quantity'] * $row['unit_price']), 2),
            'sold_in_period' => round((float) $periodAllocations->sum('quantity'), 2),
            'revenue_in_period' => round((float) $rows->sum('revenue_in_period'), 2),
            'cost_in_period' => round((float) $rows->sum('cost_in_period'), 2),
            'profit_in_period' => round((float) $rows->sum('profit_in_period'), 2),
        ];

        return [
            'start' => $start,
            'end' => $end,
            'rows' => $rows,
            'allocations' => $periodAllocations->sortBy('date')->values(),
            'capitalGroups' => $this->capitalGroups($investor, $rows),
            'totals' => $totals,
        ];
    }

    /**
     * Allocate every sold unit of a product to the earliest purchase lot that still has stock.
     *
     * @param  Collection<int, InvestorPurchase>  $purchases
     * @return array{0: array<int, array<string, mixed>>, 1: array<int, float>}
     */
    private function allocateSales(Collection $purchases, Carbon $end): array
    {
        $remaining = [];
        foreach ($purchases as $purchase) {
            $remaining[$purchase->id] = (float) $purchase->quantity;
        }

        $productIds = $purchases->pluck('product_id')->unique()->values();

        if ($productIds->isEmpty()) {
            return [[], $remaining];
        }

        $saleItems = InvoiceItem::query()
            ->where('itemable_type', Product::class)
            ->whereIn('itemable_id', $productIds)
            ->whereHas('invoice', fn ($query) => $query
                ->where('invoice_type', InvoiceType::SELL)
                ->whereIn('status', InvoiceStatus::approvedOrSettled())
                ->whereDate('date', '<=', $end->toDateString()))
            ->with('invoice')
            ->get()
            ->sortBy([
                fn (InvoiceItem $item) => $item->invoice->date->toDateString(),
                fn (InvoiceItem $item) => (int) $item->invoice->id,
                fn (InvoiceItem $item) => (int) $item->id,
            ]);

        $lots = $purchases->groupBy(fn (InvestorPurchase $purchase) => (string) $purchase->product_id);

        $allocations = [];

        foreach ($saleItems as $item) {
            $quantity = (float) $item->quantity;

            if ($quantity <= 0) {
                continue;
            }

            $saleDate = $item->invoice->date->toDateString();
            $saleUnitPrice = (((float) $item->unit_price * $quantity) - (float) $item->discount) / $quantity;

            foreach ($lots->get((string) $item->itemable_id, collect()) as $lot) {
                if ($quantity <= 0) {
                    break;
                }

                if ($lot->date->toDateString() > $saleDate) {
                    continue;
                }

                $available = $remaining[$lot->id] ?? 0;
                if ($available <= 0) {
                    continue;
                }

                $take = min($available, $quantity);
                $remaining[$lot->id] = $available - $take;
                $quantity -= $take;

                $allocations[] = [
                    'purchase_id' => $lot->id,
                    'date' => $saleDate,
                    'invoice_number' => $item->invoice->number,
                    'product_id' => (int) $lot->product_id,
                    'product_name' => $lot->product?->name,
                    'quantity' => round($take, 2),
                    'sale_unit_price' => round($saleUnitPrice, 2),
                    'purchase_unit_price' => (float) $lot->unit_price,
                    'profit' => round(($saleUnitPrice - (float) $lot->unit_price) * $take, 2),
                ];
            }
        }

        return [$allocations, $remaining];
    }

    /**
     * Group purchases by the capital deposit that financed them.
     *
     * @param  Collection<int, array<string, mixed>>  $rows
     * @return Collection<int, array<string, mixed>>
     */
    private function capitalGroups(Investor $investor, Collection $rows): Collection
    {
        $deposits = InvestorCapitalTransaction::query()
            ->where('investor_id', $investor->id)
            ->where('type', 'deposit')
            ->orderBy('date')
            ->orderBy('id')
            ->get();

        $groups = $deposits->map(function (InvestorCapitalTransaction $deposit) use ($rows) {
            $purchases = $rows->filter(fn (array $row) => (int) ($row['capital']?->id ?? 0) === (int) $deposit->id)->values();
            $spent = round((float) $purchases->sum('cost'), 2);

            return [
                'capital' => $deposit,
                'amount' => (float) $deposit->amount,
                'spent' => $spent,
                'remaining' => round((float) $deposit->amount - $spent, 2),
                'purchases' => $purchases,
            ];
        });

        $unassigned = $rows->filter(fn (array $row) => $row['capital'] === null)->values();

        if ($unassigned->isNotEmpty()) {
            $groups = $groups->push([
                'capital' => null,
                'amount' => null,
                'spent' => round((float) $unassigned->sum('cost'), 2),
                'remaining' => null,
                'purchases' => $unassigned,
            ]);
        }

        return $groups;
    }
}
