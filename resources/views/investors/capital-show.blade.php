<x-app-layout :title="__('Investment details') . ' - ' . $investor->name">
    <x-show-message-bags />

    <div class="flex flex-wrap items-center justify-between gap-4 px-1 pb-5">
        <div>
            <h1 class="text-xl font-bold text-base-content">{{ $investor->name }}</h1>
            <p class="mt-0.5 text-sm text-base-content/50">
                {{ __('Investment details') }} - {{ convertToJalali($capital->date) }} - {{ formatNumber($capital->amount) }}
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
        <div class="card-body">
            <h2 class="card-title text-base">{{ __('Register product purchase') }}</h2>
            <form action="{{ route('investors-capital.purchase', $investor) }}" method="POST" class="grid grid-cols-1 gap-4 md:grid-cols-5">
                @csrf
                <input type="hidden" name="investor_capital_transaction_id" value="{{ $capital->id }}">
                <label class="fieldset md:col-span-2">
                    <span class="label">{{ __('Product') }}</span>
                    <select name="product_id" class="select select-bordered w-full" required>
                        <option value="">{{ __('Select product') }}</option>
                        @foreach ($products as $product)
                            <option value="{{ $product->id }}" @selected((string) old('product_id') === (string) $product->id)>
                                {{ $product->name }}@if ($product->code) ({{ $product->code }})@endif
                            </option>
                        @endforeach
                    </select>
                </label>
                <x-input name="quantity" title="{{ __('Quantity') }}" :value="old('quantity')" placeholder="0" />
                <x-input name="unit_price" title="{{ __('Purchase unit price') }}" :value="old('unit_price')" placeholder="0" />
                <x-input name="date" title="{{ __('Date (Jalali)') }}" :value="old('date', convertToJalali(now()))" placeholder="1405/08/25" />
                <div class="md:col-span-5">
                    <button type="submit" class="btn btn-primary btn-sm">{{ __('Save') }}</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card mx-1 mt-4 border border-base-200 bg-base-100 shadow-sm">
        <div class="card-body p-0">
            <h2 class="px-4 pt-4 text-base font-bold">{{ __('Products purchased with this capital') }}</h2>
            <div class="overflow-auto">
                <table class="table w-full">
                    <thead>
                        <tr>
                            <th class="px-4 py-3">{{ __('Date') }}</th>
                            <th class="px-4 py-3">{{ __('Product') }}</th>
                            <th class="px-4 py-3">{{ __('Purchased quantity') }}</th>
                            <th class="px-4 py-3">{{ __('Purchase unit price') }}</th>
                            <th class="px-4 py-3">{{ __('Total purchase cost') }}</th>
                            <th class="px-4 py-3">{{ __('Sold quantity') }}</th>
                            <th class="px-4 py-3">{{ __('Remaining quantity') }}</th>
                            <th class="px-4 py-3">{{ __('Profit in period') }}</th>
                            <th class="px-4 py-3">{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($investment['rows'] as $row)
                            <tr>
                                <td class="px-4 py-3">{{ convertToJalali($row['date']) }}</td>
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
                                <td class="px-4 py-3">
                                    <form action="{{ route('investors-capital.purchase-delete', [$investor, $row['id']]) }}" method="POST" onsubmit="return confirm('{{ __('Are you sure?') }}')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-xs btn-error">{{ __('Delete') }}</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="px-4 py-8 text-center text-base-content/50">{{ __('No product purchases have been recorded yet.') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if ($investment['rows']->isNotEmpty())
                        <tfoot>
                            <tr>
                                <th class="px-4 py-3" colspan="2">{{ __('Total') }}</th>
                                <th class="px-4 py-3">{{ localizeNumber($investment['totals']['purchased_quantity']) }}</th>
                                <th class="px-4 py-3"></th>
                                <th class="px-4 py-3">{{ formatNumber($investment['totals']['purchased_cost']) }}</th>
                                <th class="px-4 py-3">{{ localizeNumber($investment['totals']['sold_quantity']) }}</th>
                                <th class="px-4 py-3">{{ localizeNumber($investment['totals']['remaining_quantity']) }}</th>
                                <th class="px-4 py-3">{{ formatNumber($investment['totals']['profit_in_period']) }}</th>
                                <th class="px-4 py-3"></th>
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
                                <td class="px-4 py-3">{{ convertToJalali($allocation['date']) }}</td>
                                <td class="px-4 py-3">{{ localizeNumber($allocation['invoice_number']) }}</td>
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
