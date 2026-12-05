<?php

namespace App\Services;

use App\Models\Investor;
use App\Models\InvestorCapitalTransaction;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class InvestorPortfolioService
{
    public function __construct(private readonly SalesProfitService $salesProfit) {}

    /**
     * Build the investor portfolio from the purchase invoices financed by that investor.
     *
     * Every purchase-invoice line is a separate lot, so the profit of each lot is the
     * amount it was sold for minus the amount actually paid on that purchase invoice.
     * Sales are allocated first-in-first-out, and a sale line may pin a lot manually.
     *
     * @return array{
     *     start: Carbon,
     *     end: Carbon,
     *     rows: Collection,
     *     allocations: Collection,
     *     totals: array<string, float>
     * }
     */
    public function summary(Investor $investor, Carbon $start, Carbon $end): array
    {
        $capitalTransactions = $investor->capitalTransactions()->get()->keyBy('id');

        $lots = $this->salesProfit->lots($end)
            ->filter(fn (array $lot) => (int) ($lot['investor_id'] ?? 0) === (int) $investor->id)
            ->values();

        $lotIds = $lots->pluck('id')->map(fn ($id) => (int) $id)->all();

        $allAllocations = $this->salesProfit->allocations(null, $end)
            ->filter(fn (array $allocation) => in_array((int) ($allocation['purchase_invoice_item_id'] ?? 0), $lotIds, true))
            ->values();

        $allocations = $allAllocations
            ->filter(fn (array $allocation) => $allocation['date'] >= $start->toDateString() && $allocation['date'] <= $end->toDateString())
            ->values();

        $rows = $lots->map(function (array $lot) use ($allAllocations, $allocations, $capitalTransactions) {
            $lotAllocations = $allAllocations->where('purchase_invoice_item_id', $lot['id']);
            $periodAllocations = $allocations->where('purchase_invoice_item_id', $lot['id']);

            $revenue = round((float) $periodAllocations->sum('revenue'), 2);
            $cost = round((float) $periodAllocations->sum('cost'), 2);
            $capitalId = (int) ($lot['investor_capital_transaction_id'] ?? 0);

            return [
                'id' => (int) $lot['id'],
                'purchase_invoice_id' => (int) $lot['purchase_invoice_id'],
                'purchase_invoice_number' => $lot['purchase_invoice_number'],
                'date' => $lot['date'],
                'product_name' => $lot['product_name'],
                'product_code' => $lot['product_code'],
                'capital' => $capitalTransactions->get($capitalId),
                'quantity' => (float) $lot['quantity'],
                'unit_price' => (float) $lot['unit_cost'],
                'cost' => round((float) $lot['quantity'] * (float) $lot['unit_cost'], 2),
                'sold_quantity' => round((float) $lot['quantity'] - (float) $lot['remaining'], 2),
                'remaining_quantity' => round((float) $lot['remaining'], 2),
                'sold_in_period' => round((float) $periodAllocations->sum('quantity'), 2),
                'revenue_in_period' => $revenue,
                'cost_in_period' => $cost,
                'profit_in_period' => round($revenue - $cost, 2),
            ];
        });

        $allocations = $allocations->sortBy('date')->values();

        return [
            'start' => $start,
            'end' => $end,
            'rows' => $rows,
            'allocations' => $allocations,
            'totals' => $this->totals($rows, $allocations),
        ];
    }

    /**
     * Profit, spent capital and sold quantity of every capital deposit of the investor.
     *
     * @return Collection<int, array{spent: float, profit: float, sold: float, remaining_value: float}>
     */
    public function capitalProfits(Investor $investor, Carbon $start, Carbon $end): Collection
    {
        return collect($this->summary($investor, $start, $end)['rows'])
            ->groupBy(fn (array $row) => (int) ($row['capital']?->id ?? 0))
            ->map(fn (Collection $rows) => [
                'spent' => round((float) $rows->sum('cost'), 2),
                'profit' => round((float) $rows->sum('profit_in_period'), 2),
                'sold' => round((float) $rows->sum('sold_quantity'), 2),
                'remaining_value' => round($rows->sum(fn (array $row) => $row['remaining_quantity'] * $row['unit_price']), 2),
            ]);
    }

    /**
     * Portfolio of a single capital deposit: the purchase-invoice lots it financed and their sales result.
     *
     * @return array{capital: InvestorCapitalTransaction, start: Carbon, end: Carbon, rows: Collection, allocations: Collection, totals: array<string, float>}
     */
    public function investmentSummary(Investor $investor, InvestorCapitalTransaction $capital, Carbon $start, Carbon $end): array
    {
        $summary = $this->summary($investor, $start, $end);

        $rows = $summary['rows']
            ->filter(fn (array $row) => (int) ($row['capital']?->id ?? 0) === (int) $capital->id)
            ->values();

        $lotIds = $rows->pluck('id')->map(fn ($id) => (int) $id)->all();
        $allocations = $summary['allocations']
            ->filter(fn (array $allocation) => in_array((int) $allocation['purchase_invoice_item_id'], $lotIds, true))
            ->values();

        $totals = $this->totals($rows, $allocations);
        $totals['capital'] = (float) $capital->amount;
        $totals['capital_remaining'] = round((float) $capital->amount - $totals['purchased_cost'], 2);

        return [
            'capital' => $capital,
            'start' => $start,
            'end' => $end,
            'rows' => $rows,
            'allocations' => $allocations->sortBy('date')->values(),
            'totals' => $totals,
        ];
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $rows
     * @param  Collection<int, array<string, mixed>>  $allocations
     * @return array<string, float>
     */
    private function totals(Collection $rows, Collection $allocations): array
    {
        return [
            'purchased_cost' => round((float) $rows->sum('cost'), 2),
            'purchased_quantity' => round((float) $rows->sum('quantity'), 2),
            'sold_quantity' => round((float) $rows->sum('sold_quantity'), 2),
            'remaining_quantity' => round((float) $rows->sum('remaining_quantity'), 2),
            'remaining_value' => round($rows->sum(fn (array $row) => $row['remaining_quantity'] * $row['unit_price']), 2),
            'sold_in_period' => round((float) $allocations->sum('quantity'), 2),
            'revenue_in_period' => round((float) $allocations->sum('revenue'), 2),
            'cost_in_period' => round((float) $allocations->sum('cost'), 2),
            'profit_in_period' => round((float) $allocations->sum('profit'), 2),
        ];
    }
}
