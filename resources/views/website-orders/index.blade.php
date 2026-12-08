<x-app-layout :title="__('Site orders')">
    <x-show-message-bags />

    <div id="website-orders-index-1" class="flex flex-wrap items-center justify-between gap-4 px-1 pb-5">
        <div id="website-orders-index-2">
            <h1 class="text-xl font-bold text-base-content">{{ __('Site orders') }}</h1>
            <p class="mt-0.5 text-sm text-base-content/50">{{ __('Orders read directly from your WooCommerce store.') }}</p>
        </div>
        <form action="{{ route('store-sync.orders') }}" method="POST">
            @csrf
            <button type="submit" class="btn btn-primary btn-sm">{{ __('Sync orders and customers') }}</button>
        </form>
    </div>

    <div id="website-orders-index-3" class="mx-1 mb-4 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <a href="{{ route('website-orders.index', ['paid' => 1]) }}" id="website-orders-index-4"
            class="card border border-base-200 bg-base-100 shadow-sm transition hover:border-primary/40 hover:shadow-md">
            <div id="website-orders-index-5" class="card-body py-4">
                <span class="text-sm text-base-content/60">{{ __('Site sales (Toman)') }}</span>
                <span class="text-2xl font-bold">{{ formatNumber($paidSales) }}</span>
                <span class="text-xs text-base-content/50">{{ localizeNumber($paidOrders) }} {{ __('paid orders') }}</span>
            </div>
        </a>
        <a href="{{ route('website-orders.index') }}" id="website-orders-index-6"
            class="card border border-base-200 bg-base-100 shadow-sm transition hover:border-primary/40 hover:shadow-md">
            <div id="website-orders-index-7" class="card-body py-4">
                <span class="text-sm text-base-content/60">{{ __('All site orders') }}</span>
                <span class="text-2xl font-bold">{{ localizeNumber($totalOrders) }}</span>
            </div>
        </a>
        <a href="{{ route('website-orders.index', ['invoice' => 'invoiced']) }}" id="website-orders-index-8"
            class="card border border-base-200 bg-base-100 shadow-sm transition hover:border-primary/40 hover:shadow-md">
            <div id="website-orders-index-9" class="card-body py-4">
                <span class="text-sm text-base-content/60">{{ __('Invoiced orders') }}</span>
                <span class="text-2xl font-bold">{{ localizeNumber($invoicedOrders) }}</span>
                <span class="text-xs text-base-content/50">
                    {{ __(':percent of them have no purchase invoice (:count orders)', [
                        'percent' => formatNumber($invoicedWithoutPurchaseInvoicePercent).'%',
                        'count' => localizeNumber($invoicedWithoutPurchaseInvoice),
                    ]) }}
                </span>
            </div>
        </a>
        <a href="{{ route('website-customers.index') }}" id="website-orders-index-10"
            class="card border border-base-200 bg-base-100 shadow-sm transition hover:border-primary/40 hover:shadow-md">
            <div id="website-orders-index-11" class="card-body py-4">
                <span class="text-sm text-base-content/60">{{ __('Site customers') }}</span>
                <span class="text-2xl font-bold">{{ localizeNumber($customersCount) }}</span>
                <span class="text-xs font-medium text-primary">{{ __('View customers') }}</span>
            </div>
        </a>
    </div>

    <div id="website-orders-index-12" class="card mx-1 border border-base-200 bg-base-100 shadow-sm">
        <div id="website-orders-index-13" class="card-body gap-4">
            @if ($pendingInvoicesOnly)
                <div id="website-orders-index-14" class="rounded-box border border-warning/40 bg-warning/10 p-4">
                    <div id="website-orders-index-15" class="flex flex-wrap items-center justify-between gap-3">
                        <div id="website-orders-index-16" class="min-w-0">
                            <h2 class="text-sm font-bold">{{ __('Pending invoice orders') }}</h2>
                            <p class="mt-1 text-xs text-base-content/70">
                                {{ __('These completed orders have no sales invoice yet. Only completed orders can be invoiced; the created invoices are unapproved, so approve them to see them in the buy and sell dashboard.') }}
                            </p>
                        </div>
                        <form action="{{ route('website-orders.invoices') }}" method="POST"
                            data-confirm="{{ __('Are you sure?') }}" class="shrink-0">
                            @csrf
                            <button type="submit" class="btn btn-primary btn-sm" @disabled($pendingInvoiceCount === 0)>
                                {{ __('Create sales invoices for these orders') }} ({{ localizeNumber($pendingInvoiceCount) }})
                            </button>
                        </form>
                    </div>
                </div>
            @endif

            <form method="GET" class="flex flex-wrap items-end gap-3">
                @if ($pendingInvoicesOnly)
                    <input type="hidden" name="invoice" value="pending">
                @elseif ($invoicedOrdersOnly)
                    <input type="hidden" name="invoice" value="invoiced">
                @endif
                @if ($paidOnly)
                    <input type="hidden" name="paid" value="1">
                @endif
                <label class="form-control">
                    <span class="label-text text-xs">{{ __('Status') }}</span>
                    <select name="status" class="select select-bordered select-sm">
                        <option value="">{{ __('All') }}</option>
                        @foreach ($statuses as $value => $label)
                            <option value="{{ $value }}" @selected($selectedStatus === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="form-control">
                    <span class="label-text text-xs">{{ __('Search') }}</span>
                    <input type="search" name="search" value="{{ $search }}" class="input input-bordered input-sm" placeholder="{{ __('Order number, name or phone') }}">
                </label>
                <button type="submit" class="btn btn-sm btn-primary">{{ __('Filter') }}</button>
                @if ($search !== '' || $selectedStatus !== '' || $pendingInvoicesOnly || $invoicedOrdersOnly || $paidOnly)
                    <a href="{{ route('website-orders.index') }}" class="btn btn-sm btn-ghost">{{ __('Clear') }}</a>
                @endif
            </form>

            <div id="website-orders-index-17" class="overflow-auto">
                <table class="table w-full">
                    <thead>
                        <tr>
                            <th class="px-4 py-3">{{ __('Order number') }}</th>
                            <th class="px-4 py-3">{{ __('Date') }}</th>
                            <th class="px-4 py-3">{{ __('Customer') }}</th>
                            <th class="px-4 py-3">{{ __('Phone') }}</th>
                            <th class="px-4 py-3">{{ __('Items') }}</th>
                            <th class="px-4 py-3">{{ __('Amount (Toman)') }}</th>
                            <th class="px-4 py-3">{{ __('Status') }}</th>
                            <th class="px-4 py-3"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($orders as $order)
                            <tr>
                                <td class="px-4 py-3 font-semibold" dir="ltr">#{{ localizeNumber($order->number) }}</td>
                                <td class="px-4 py-3 text-sm">
                                    {{ $order->date_created ? formatDate($order->date_created) : '-' }}
                                    <span class="block text-xs text-base-content/45" dir="ltr">{{ $order->date_created ? formatDate($order->date_created, 'H:i') : '' }}</span>
                                </td>
                                <td class="px-4 py-3">{{ $order->billing_name ?: '-' }}</td>
                                <td class="px-4 py-3 text-sm" dir="ltr">{{ $order->billing_phone ?: '-' }}</td>
                                <td class="px-4 py-3">{{ localizeNumber($order->item_count) }}</td>
                                <td class="px-4 py-3 font-semibold">{{ formatNumber($order->total) }}</td>
                                <td class="px-4 py-3">
                                    <span @class(['badge badge-sm', $order->statusBadgeClass()])>{{ $order->statusLabel() }}</span>
                                </td>
                                <td class="px-4 py-3">
                                    <a href="{{ route('website-orders.show', $order) }}" class="btn btn-xs btn-info">{{ __('View') }}</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-4 py-8 text-center text-base-content/50">{{ __('No site orders have been synchronized yet.') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($orders->hasPages())
                <div id="website-orders-index-18" class="border-t border-base-200 pt-3">{{ $orders->links() }}</div>
            @endif
        </div>
    </div>
</x-app-layout>
