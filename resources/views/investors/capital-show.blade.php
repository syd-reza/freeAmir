<x-app-layout :title="__('Investment details') . ' - ' . $investor->name">
    <x-show-message-bags />
    @php
        $readOnly = $readOnly ?? false;
        $filterUrl = fn () => $readOnly ? route('investor-portal.capital', $capital) : route('investors.capital', [$investor, $capital]);
    @endphp

    <div id="investors-capital-show-1" class="flex flex-wrap items-center justify-between gap-4 px-1 pb-5">
        <div id="investors-capital-show-2">
            <h1 class="text-xl font-bold text-base-content">{{ $investor->name }}</h1>
            <p class="mt-0.5 text-sm text-base-content/50">
                {{ __('Investment details') }} - {{ formatDate($capital->date) }} - {{ formatNumber($capital->amount) }}
            </p>
        </div>
        <div id="investors-capital-show-3" class="flex gap-2">
            <a href="{{ $readOnly ? route('investor-portal.dashboard') : route('investors.show', $investor) }}" class="btn btn-ghost btn-sm">{{ __('Back') }}</a>
            @unless ($readOnly)
                <a href="{{ route('investors.index') }}" class="btn btn-ghost btn-sm">{{ __('Investors') }}</a>
            @endunless
        </div>
    </div>

    <div id="investors-capital-show-4" class="mx-1 grid grid-cols-1 gap-4 md:grid-cols-4">
        <div id="investors-capital-show-5" class="card border border-base-200 bg-base-100 shadow-sm">
            <div id="investors-capital-show-6" class="card-body py-4">
                <span class="text-sm text-base-content/60">{{ __('Investment amount') }}</span>
                <span class="text-2xl font-bold">{{ formatNumber($investment['totals']['capital']) }}</span>
            </div>
        </div>
        <div id="investors-capital-show-7" class="card border border-base-200 bg-base-100 shadow-sm">
            <div id="investors-capital-show-8" class="card-body py-4">
                <span class="text-sm text-base-content/60">{{ __('Spent from this capital') }}</span>
                <span class="text-2xl font-bold">{{ formatNumber($investment['totals']['purchased_cost']) }}</span>
            </div>
        </div>
        <div id="investors-capital-show-9" class="card border border-base-200 bg-base-100 shadow-sm">
            <div id="investors-capital-show-10" class="card-body py-4">
                <span class="text-sm text-base-content/60">{{ __('Remaining capital of this investment') }}</span>
                <span @class(['text-2xl font-bold', 'text-error' => $investment['totals']['capital_remaining'] < 0])>{{ formatNumber($investment['totals']['capital_remaining']) }}</span>
            </div>
        </div>
        <div id="investors-capital-show-11" class="card border border-base-200 bg-base-100 shadow-sm">
            <div id="investors-capital-show-12" class="card-body py-4">
                <span class="text-sm text-base-content/60">{{ __('Profit in period') }}</span>
                <span @class(['text-2xl font-bold', 'text-error' => $investment['totals']['profit_in_period'] < 0])>{{ formatNumber($investment['totals']['profit_in_period']) }}</span>
            </div>
        </div>
    </div>

    <div id="investors-capital-show-13" class="mx-1 mt-4 grid grid-cols-1 gap-4 md:grid-cols-3">
        <div id="investors-capital-show-14" class="card border border-base-200 bg-base-100 shadow-sm">
            <div id="investors-capital-show-15" class="card-body py-4">
                <span class="text-sm text-base-content/60">{{ __('Sales revenue in period') }}</span>
                <span class="text-2xl font-bold">{{ formatNumber($investment['totals']['revenue_in_period']) }}</span>
            </div>
        </div>
        <div id="investors-capital-show-16" class="card border border-base-200 bg-base-100 shadow-sm">
            <div id="investors-capital-show-17" class="card-body py-4">
                <span class="text-sm text-base-content/60">{{ __('Cost of goods sold in period') }}</span>
                <span class="text-2xl font-bold">{{ formatNumber($investment['totals']['cost_in_period']) }}</span>
            </div>
        </div>
        <div id="investors-capital-show-18" class="card border border-base-200 bg-base-100 shadow-sm">
            <div id="investors-capital-show-19" class="card-body py-4">
                <span class="text-sm text-base-content/60">{{ __('Remaining inventory value') }}</span>
                <span class="text-2xl font-bold">{{ formatNumber($investment['totals']['remaining_value']) }}</span>
                <span class="text-xs text-base-content/50">{{ __('Remaining quantity') }}: {{ localizeNumber($investment['totals']['remaining_quantity']) }}</span>
            </div>
        </div>
    </div>

    <div id="investors-capital-show-20" class="card mx-1 mt-4 border border-base-200 bg-base-100 shadow-sm">
        <div id="investors-capital-show-21" class="card-body">
            <div id="investors-capital-show-30" class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="card-title text-base">{{ __('Filter period') }}</h2>
                @if ($filterActive)
                    <span class="badge badge-sm badge-info">{{ __('Filter active') }}</span>
                @endif
            </div>
            <p class="text-xs text-base-content/50">
                {{ __('The earliest purchase of a product is settled first (FIFO).') }}
                {{ __('Remaining inventory is calculated up to the end of the selected period.') }}
            </p>
            <form action="{{ $filterUrl() }}" method="GET" class="mt-2 flex flex-wrap items-end gap-3">
                <div id="investors-capital-show-22" class="w-44 [&_.input]:input-sm">
                    <x-text-input data-jdp title="{{ __('Start date') }}" input_name="start_date"
                        placeholder="{{ __('Start date') }}" readonly label_class="text-sm"
                        input_value="{{ old('start_date', $periodStart) }}"
                        label_text_class="text-gray-500 text-nowrap" input_class="datePicker"></x-text-input>
                </div>
                <div id="investors-capital-show-23" class="w-44 [&_.input]:input-sm">
                    <x-text-input data-jdp title="{{ __('End date') }}" input_name="end_date"
                        placeholder="{{ __('End date') }}" readonly label_class="text-sm"
                        input_value="{{ old('end_date', $periodEnd) }}"
                        label_text_class="text-gray-500 text-nowrap" input_class="datePicker"></x-text-input>
                </div>
                <button type="submit" class="btn btn-primary btn-sm">{{ __('Apply filter') }}</button>
                @if ($filterActive)
                    <a href="{{ $filterUrl() }}" class="btn btn-ghost btn-sm">{{ __('Clear filter') }}</a>
                @endif
            </form>
            <p id="investors-capital-show-31" class="mt-2 text-xs text-base-content/60">
                {{ __('The figures below are calculated for the period :start to :end.', ['start' => $periodStart, 'end' => $periodEnd]) }}
            </p>
        </div>
    </div>

    <div id="investors-capital-show-24" class="card mx-1 mt-4 border border-base-200 bg-base-100 shadow-sm">
        <div id="investors-capital-show-25" class="card-body p-0">
            <div id="investors-capital-show-26" class="flex flex-wrap items-start justify-between gap-3 px-4 pt-4">
                <div id="investors-capital-show-27" class="min-w-0">
                    <h2 class="text-base font-bold">{{ __('Purchase lots financed by this capital') }}</h2>
                    <p class="text-xs text-base-content/50">{{ __('Every purchase invoice line is a lot; profit is its sale amount minus the amount paid on that purchase invoice.') }}</p>
                </div>
                @can('invoices.index')
                    <a href="{{ route('invoices.index', ['invoice_type' => 'buy']) }}"
                        class="btn btn-primary btn-sm shrink-0">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8"
                            stroke="currentColor" aria-hidden="true" class="h-4 w-4">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                        </svg>
                        {{ __('Record purchase for this investment') }}
                    </a>
                @endcan
            </div>
            <div id="investors-capital-show-28" class="overflow-auto">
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
                            @unless ($readOnly)
                                <th class="px-4 py-3">{{ __('Action') }}</th>
                            @endunless
                        </tr>
                    </thead>
                    <tbody>
                        @php($shownInvoiceIds = [])
                        @php($canDeleteInvestmentInvoice = auth()->user()->can('invoices.destroy') || auth()->user()->can('invoices.*'))
                        @forelse ($investment['rows'] as $row)
                            @php($isFirstInvoiceLot = ! in_array($row['purchase_invoice_id'], $shownInvoiceIds, true))
                            @php($shownInvoiceIds[] = $row['purchase_invoice_id'])
                            <tr>
                                <td class="px-4 py-3">{{ formatDate($row['date']) }}</td>
                                <td class="px-4 py-3">{{ localizeNumber($row['purchase_invoice_number']) }}</td>
                                <td class="px-4 py-3">
                                    {{ $row['product_name'] }}
                                    @if ($row['product_code'])
                                        <div id="investors-capital-show-29" class="text-xs text-base-content/40">{{ $row['product_code'] }}</div>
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
                                @unless ($readOnly)
                                <td class="px-4 py-3">
                                    @if ($isFirstInvoiceLot)
                                        <span class="tooltip" data-tip="{{ __('Delete purchase invoice') }}">
                                            <button type="button" class="btn btn-ghost btn-circle btn-xs text-error"
                                                aria-label="{{ __('Delete purchase invoice') }}"
                                                onclick="openInvestmentInvoiceDialog(
                                                    @js(route('investors-capital.detach-invoice', [$investor, $capital, $row['purchase_invoice_id']])),
                                                    @js(route('investors-capital.destroy-invoice', [$investor, $capital, $row['purchase_invoice_id']])),
                                                    @js(localizeNumber($row['purchase_invoice_number'])),
                                                    @js($canDeleteInvestmentInvoice)
                                                )">
                                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                                    stroke-width="1.8" stroke="currentColor" aria-hidden="true" class="h-4 w-4">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                                                </svg>
                                            </button>
                                        </span>
                                    @endif
                                </td>
                                @endunless
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $readOnly ? 9 : 10 }}" class="px-4 py-8 text-center text-base-content/50">{{ __('No purchase invoice lots have been financed by this capital yet.') }}</td>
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
                                @unless ($readOnly)
                                    <th class="px-4 py-3"></th>
                                @endunless
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </div>
    </div>

    <div id="investors-capital-show-30" class="card mx-1 mt-4 border border-base-200 bg-base-100 shadow-sm">
        <div id="investors-capital-show-31" class="card-body p-0">
            <h2 class="px-4 pt-4 text-base font-bold">{{ __('Product sales allocated to this investor') }}</h2>
            <div id="investors-capital-show-32" class="overflow-auto">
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

    @unless ($readOnly)
    <dialog id="investment-invoice-dialog" class="modal">
        <div class="modal-box max-w-xl">
            <h3 class="text-lg font-bold">
                {{ __('Delete purchase invoice') }}
                <span id="investment-invoice-number"></span>
            </h3>
            <p class="mt-2 text-sm text-base-content/70">
                {{ __('Do you want to delete this invoice completely, or keep it and only cut its link with this investment?') }}
            </p>
            <div class="modal-action">
                <form method="dialog">
                    <button class="btn btn-sm btn-ghost">{{ __('Cancel') }}</button>
                </form>
                <form method="POST" id="investment-invoice-detach-form">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-sm btn-warning">{{ __('Only cut the link with this investment') }}</button>
                </form>
                <form method="POST" id="investment-invoice-delete-form">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-sm btn-error">{{ __('Delete the invoice too') }}</button>
                </form>
            </div>
        </div>
        <form method="dialog" class="modal-backdrop">
            <button aria-label="{{ __('Close') }}"></button>
        </form>
    </dialog>
    @endunless

    @unless ($readOnly)
    @pushOnce('scripts')
        @if (session()->has('investment_invoice_undo'))
            <script type="application/json" data-investment-invoice-undo>@json(session()->pull('investment_invoice_undo'))</script>
        @endif
        <script type="module">
            jalaliDatepicker.startWatch({
                'persianDigits': true
            });
        </script>
        <script>
            function openInvestmentInvoiceDialog(detachUrl, destroyUrl, invoiceNumber, canDeleteInvoice) {
                document.getElementById('investment-invoice-detach-form').action = detachUrl;

                const destroyForm = document.getElementById('investment-invoice-delete-form');
                destroyForm.action = destroyUrl;
                destroyForm.classList.toggle('hidden', !canDeleteInvoice);

                document.getElementById('investment-invoice-number').textContent = invoiceNumber ? `(${invoiceNumber})` : '';
                document.getElementById('investment-invoice-dialog').showModal();
            }

            function showInvestmentInvoiceUndoToast() {
                const node = document.querySelector('script[data-investment-invoice-undo]');

                if (!node) return;

                let data = {};

                try {
                    data = JSON.parse(node.textContent || '{}');
                } catch (error) {
                    data = {};
                }

                node.remove();

                if (!data.url) return;

                if (typeof window.freeAmirToast !== 'function') {
                    setTimeout(showInvestmentInvoiceUndoToast, 50);

                    return;
                }

                window.freeAmirToast({
                    type: 'success',
                    title: data.message,
                    actionLabel: data.action_label,
                    duration: 8000,
                    onAction: function () {
                        const form = document.createElement('form');
                        form.method = 'POST';
                        form.action = data.url;
                        form.hidden = true;

                        const fields = { _token: document.querySelector('meta[name="csrf_token"]')?.content, _method: data.method || 'PATCH' };

                        Object.entries(fields).forEach(function ([name, value]) {
                            const input = document.createElement('input');
                            input.type = 'hidden';
                            input.name = name;
                            input.value = value || '';
                            form.appendChild(input);
                        });

                        document.body.appendChild(form);
                        form.submit();
                    },
                });
            }

            showInvestmentInvoiceUndoToast();
        </script>
    @endPushOnce
    @endunless
</x-app-layout>
