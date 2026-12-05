<x-app-layout :title="__('Investment details') . ' - ' . $investor->name">
    <x-show-message-bags />

    <div class="flex flex-wrap items-center justify-between gap-4 px-1 pb-5">
        <div>
            <h1 class="text-xl font-bold text-base-content">{{ $investor->name }}</h1>
            <p class="mt-0.5 text-sm text-base-content/50">
                {{ __('Investment details') }} - {{ formatDate($capital->date) }} - {{ formatNumber($capital->amount) }}
            </p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('investors.show', $investor) }}" class="btn btn-ghost btn-sm">{{ __('Back') }}</a>
            <a href="{{ route('investors.index') }}" class="btn btn-ghost btn-sm">{{ __('Investors') }}</a>
        </div>
    </div>

    <div class="mx-1 grid grid-cols-1 gap-4 md:grid-cols-4">
        <div class="card border border-base-200 bg-base-100 shadow-sm">
            <div class="card-body py-4">
                <span class="text-sm text-base-content/60">{{ __('Investment amount') }}</span>
                <span class="text-2xl font-bold">{{ formatNumber($investment['totals']['capital']) }}</span>
            </div>
        </div>
        <div class="card border border-base-200 bg-base-100 shadow-sm">
            <div class="card-body py-4">
                <span class="text-sm text-base-content/60">{{ __('Spent from this capital') }}</span>
                <span class="text-2xl font-bold">{{ formatNumber($investment['totals']['purchased_cost']) }}</span>
            </div>
        </div>
        <div class="card border border-base-200 bg-base-100 shadow-sm">
            <div class="card-body py-4">
                <span class="text-sm text-base-content/60">{{ __('Remaining capital of this investment') }}</span>
                <span @class(['text-2xl font-bold', 'text-error' => $investment['totals']['capital_remaining'] < 0])>{{ formatNumber($investment['totals']['capital_remaining']) }}</span>
            </div>
        </div>
        <div class="card border border-base-200 bg-base-100 shadow-sm">
            <div class="card-body py-4">
                <span class="text-sm text-base-content/60">{{ __('Profit in period') }}</span>
                <span @class(['text-2xl font-bold', 'text-error' => $investment['totals']['profit_in_period'] < 0])>{{ formatNumber($investment['totals']['profit_in_period']) }}</span>
            </div>
        </div>
    </div>

    <div class="mx-1 mt-4 grid grid-cols-1 gap-4 md:grid-cols-3">
        <div class="card border border-base-200 bg-base-100 shadow-sm">
            <div class="card-body py-4">
                <span class="text-sm text-base-content/60">{{ __('Sales revenue in period') }}</span>
                <span class="text-2xl font-bold">{{ formatNumber($investment['totals']['revenue_in_period']) }}</span>
            </div>
        </div>
        <div class="card border border-base-200 bg-base-100 shadow-sm">
            <div class="card-body py-4">
                <span class="text-sm text-base-content/60">{{ __('Cost of goods sold in period') }}</span>
                <span class="text-2xl font-bold">{{ formatNumber($investment['totals']['cost_in_period']) }}</span>
            </div>
        </div>
        <div class="card border border-base-200 bg-base-100 shadow-sm">
            <div class="card-body py-4">
                <span class="text-sm text-base-content/60">{{ __('Remaining inventory value') }}</span>
                <span class="text-2xl font-bold">{{ formatNumber($investment['totals']['remaining_value']) }}</span>
                <span class="text-xs text-base-content/50">{{ __('Remaining quantity') }}: {{ localizeNumber($investment['totals']['remaining_quantity']) }}</span>
            </div>
        </div>
    </div>

    <div class="card mx-1 mt-4 border border-base-200 bg-base-100 shadow-sm">
        <div class="card-body">
            <h2 class="card-title text-base">{{ __('Filter period') }}</h2>
            <p class="text-xs text-base-content/50">
                {{ __('The earliest purchase of a product is settled first (FIFO).') }}
                {{ __('Remaining inventory is calculated up to the end of the selected period.') }}
            </p>
            <form action="{{ route('investors.capital', [$investor, $capital]) }}" method="GET" class="mt-2 flex flex-wrap items-end gap-3">
                <div class="w-44">
                    <x-input name="start_date" title="{{ __('Start date') }}" :value="$periodStart" placeholder="1405/01/01" />
                </div>
                <div class="w-44">
                    <x-input name="end_date" title="{{ __('End date') }}" :value="$periodEnd" placeholder="1405/12/29" />
                </div>
                <button type="submit" class="btn btn-primary btn-sm">{{ __('Apply filter') }}</button>
                <a href="{{ route('investors.capital', [$investor, $capital]) }}" class="btn btn-ghost btn-sm">{{ __('Clear filter') }}</a>
            </form>
        </div>
    </div>

    <div class="card mx-1 mt-4 border border-base-200 bg-base-100 shadow-sm">
        <div class="card-body p-0">
            <div class="flex flex-wrap items-start justify-between gap-3 px-4 pt-4">
                <div class="min-w-0">
                    <h2 class="text-base font-bold">{{ __('Purchase lots financed by this capital') }}</h2>
                    <p class="text-xs text-base-content/50">{{ __('Every purchase invoice line is a lot; profit is its sale amount minus the amount paid on that purchase invoice.') }}</p>
                </div>
                @can('invoices.create')
                    <a href="{{ route('invoices.create', ['invoice_type' => 'buy', 'investor_id' => $investor->id, 'investor_capital_transaction_id' => $capital->id]) }}"
                        class="btn btn-primary btn-sm shrink-0">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8"
                            stroke="currentColor" aria-hidden="true" class="h-4 w-4">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                        </svg>
                        {{ __('Record purchase for this investment') }}
                    </a>
                @endcan
            </div>
            <div class="overflow-auto">
                <table class="table w-full">
                    <thead>
                        <tr>
                            <th class="px-4 py-3">{{ __('Date') }}</th>
                            <th class="px-4 py-3">{{ __('Purchase invoice') }}</th>
                            <th class="px-4 py-3">{{ __('Product') }}</th>
                            <th class="px-4 py-3">{{ __('Purchased quantity') }}</th>
                            <th class="px-4 py-3">{{ __('Purchase unit price') }}</th>
                            <th class="px-4 py-3">{{ __('Total purchase cost') }}</th>
                            <th class="px-4 py-3">{{ __('Sold quantity') }}</th>
                            <th class="px-4 py-3">{{ __('Remaining quantity') }}</th>
                            <th class="px-4 py-3">{{ __('Profit in period') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($investment['rows'] as $row)
                            <tr>
                                <td class="px-4 py-3">{{ formatDate($row['date']) }}</td>
                                <td class="px-4 py-3">{{ localizeNumber($row['purchase_invoice_number']) }}</td>
                                <td class="px-4 py-3">
                                    {{ $row['product_name'] }}
                                    @if ($row['product_code'])
                                        <div class="text-xs text-base-content/40">{{ $row['product_code'] }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3">{{ localizeNumber($row['quantity']) }}</td>
                                <td class="px-4 py-3">{{ formatNumber($row['unit_price']) }}</td>
                                <td class="px-4 py-3">{{ formatNumber($row['cost']) }}</td>
                                <td class="px-4 py-3">{{ localizeNumber($row['sold_quantity']) }}</td>
                                <td class="px-4 py-3">
                                    <span @class(['badge badge-sm', 'badge-success' => $row['remaining_quantity'] > 0, 'badge-ghost' => $row['remaining_quantity'] <= 0])>
                                        {{ localizeNumber($row['remaining_quantity']) }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <span @class(['text-error' => $row['profit_in_period'] < 0])>{{ formatNumber($row['profit_in_period']) }}</span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="px-4 py-8 text-center text-base-content/50">{{ __('No purchase invoice lots have been financed by this capital yet.') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if ($investment['rows']->isNotEmpty())
                        <tfoot>
                            <tr>
                                <th class="px-4 py-3" colspan="2">{{ __('Total') }}</th>
                                <th class="px-4 py-3"></th>
                                <th class="px-4 py-3">{{ localizeNumber($investment['totals']['purchased_quantity']) }}</th>
                                <th class="px-4 py-3"></th>
                                <th class="px-4 py-3">{{ formatNumber($investment['totals']['purchased_cost']) }}</th>
                                <th class="px-4 py-3">{{ localizeNumber($investment['totals']['sold_quantity']) }}</th>
                                <th class="px-4 py-3">{{ localizeNumber($investment['totals']['remaining_quantity']) }}</th>
                                <th class="px-4 py-3">{{ formatNumber($investment['totals']['profit_in_period']) }}</th>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </div>
    </div>

    <div class="card mx-1 mt-4 border border-base-200 bg-base-100 shadow-sm">
        <div class="card-body p-0">
            <h2 class="px-4 pt-4 text-base font-bold">{{ __('Product sales allocated to this investor') }}</h2>
            <div class="overflow-auto">
                <table class="table w-full">
                    <thead>
                        <tr>
                            <th class="px-4 py-3">{{ __('Date') }}</th>
                            <th class="px-4 py-3">{{ __('Invoice number') }}</th>
                            <th class="px-4 py-3">{{ __('Product') }}</th>
                            <th class="px-4 py-3">{{ __('Quantity') }}</th>
                            <th class="px-4 py-3">{{ __('Sale unit price') }}</th>
                            <th class="px-4 py-3">{{ __('Purchase unit price') }}</th>
                            <th class="px-4 py-3">{{ __('Profit') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($investment['allocations'] as $allocation)
                            <tr>
                                <td class="px-4 py-3">{{ formatDate($allocation['date']) }}</td>
                                <td class="px-4 py-3">{{ localizeNumber($allocation['sale_invoice_number']) }}</td>
                                <td class="px-4 py-3">{{ $allocation['product_name'] }}</td>
                                <td class="px-4 py-3">{{ localizeNumber($allocation['quantity']) }}</td>
                                <td class="px-4 py-3">{{ formatNumber($allocation['sale_unit_price']) }}</td>
                                <td class="px-4 py-3">{{ formatNumber($allocation['purchase_unit_price']) }}</td>
                                <td class="px-4 py-3">
                                    <span @class(['text-error' => $allocation['profit'] < 0])>{{ formatNumber($allocation['profit']) }}</span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-8 text-center text-base-content/50">{{ __('No sales were recorded in this period.') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
