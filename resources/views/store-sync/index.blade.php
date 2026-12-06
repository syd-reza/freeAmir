<x-app-layout :title="__('Store sync')">
    <x-show-message-bags />

    <div class="flex flex-wrap items-center justify-between gap-4 px-1 pb-5">
        <div>
            <h1 class="text-xl font-bold text-base-content">{{ __('Store sync') }}</h1>
            <p class="mt-0.5 text-sm text-base-content/50">{{ __('Import product prices and website stock from your WooCommerce store automatically.') }}</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <div id="store-sync-status" data-status-url="{{ route('store-sync.status') }}"
                class="flex items-center gap-2 rounded-full border border-base-200 bg-base-100 px-3 py-1.5 text-xs text-base-content/70"
                aria-live="polite">
                <svg id="store-sync-status-icon" class="size-4 animate-[spin_1s_linear_infinite_reverse] text-primary" xmlns="http://www.w3.org/2000/svg"
                    fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                        d="M4 4v5h5M20 20v-5h-5M5.6 9a7.5 7.5 0 0 1 13.4-.5M18.4 15a7.5 7.5 0 0 1-13.4.5" />
                </svg>
                <span id="store-sync-status-text">{{ __('Checking store status…') }}</span>
            </div>

            <form id="store-sync-form" action="{{ route('store-sync.store') }}" method="POST" class="hidden">
                @csrf
                <button type="submit" class="btn btn-primary btn-sm">{{ __('Sync now') }}</button>
            </form>
        </div>
    </div>

    <div class="mx-1 grid grid-cols-1 gap-4 md:grid-cols-3">
        <div class="card border border-base-200 bg-base-100 shadow-sm">
            <div class="card-body">
                <span class="text-sm text-base-content/60">{{ __('Store address') }}</span>
                <a href="{{ $baseUrl }}" target="_blank" class="link link-primary break-all" dir="ltr">{{ $baseUrl }}</a>
                <span class="mt-2 text-xs text-base-content/50" dir="ltr">{{ $apiUrl }}</span>
            </div>
        </div>
        <div class="card border border-base-200 bg-base-100 shadow-sm">
            <div class="card-body">
                <span class="text-sm text-base-content/60">{{ __('Products linked to the store') }}</span>
                <span class="text-2xl font-bold">{{ localizeNumber($syncedProducts) }} / {{ localizeNumber($totalProducts) }}</span>
                <span class="text-xs text-base-content/50">{{ __('Products are matched by website ID, product link, then SKU.') }}</span>
            </div>
        </div>
        <div class="card border border-base-200 bg-base-100 shadow-sm">
            <div class="card-body">
                <span class="text-sm text-base-content/60">{{ __('Last sync') }}</span>
                <span class="text-lg font-semibold">{{ $lastSync['finished_at'] ?? __('Never') }}</span>
                <span class="text-xs text-base-content/50">{{ __('Automatic sync runs every 30 minutes.') }}</span>
            </div>
        </div>
    </div>

    @if ($lastSync)
        <div class="card mx-1 mt-4 border border-base-200 bg-base-100 shadow-sm">
            <div class="card-body">
                <h2 class="card-title text-base">{{ __('Last sync result') }}</h2>
                <div class="grid grid-cols-2 gap-3 md:grid-cols-5">
                    <div class="rounded-lg bg-base-200/60 p-3">
                        <div class="text-xs text-base-content/60">{{ __('Created') }}</div>
                        <div class="text-lg font-bold">{{ localizeNumber($lastSync['created'] ?? 0) }}</div>
                    </div>
                    <div class="rounded-lg bg-base-200/60 p-3">
                        <div class="text-xs text-base-content/60">{{ __('Updated') }}</div>
                        <div class="text-lg font-bold">{{ localizeNumber($lastSync['updated'] ?? 0) }}</div>
                    </div>
                    <div class="rounded-lg bg-base-200/60 p-3">
                        <div class="text-xs text-base-content/60">{{ __('Skipped') }}</div>
                        <div class="text-lg font-bold">{{ localizeNumber($lastSync['skipped'] ?? 0) }}</div>
                    </div>
                    <div class="rounded-lg bg-base-200/60 p-3">
                        <div class="text-xs text-base-content/60">{{ __('Pages') }}</div>
                        <div class="text-lg font-bold">{{ localizeNumber($lastSync['pages'] ?? 0) }}</div>
                    </div>
                    <div class="rounded-lg bg-base-200/60 p-3">
                        <div class="text-xs text-base-content/60">{{ __('Store products') }}</div>
                        <div class="text-lg font-bold">{{ localizeNumber($lastSync['total'] ?? 0) }}</div>
                    </div>
                </div>

                @if (! empty($lastSync['errors']))
                    <div class="mt-4 rounded-lg bg-warning/10 p-3 text-sm">
                        <div class="mb-1 font-semibold">{{ __('Skipped rows') }}</div>
                        <ul class="list-inside list-disc space-y-1">
                            @foreach (array_slice($lastSync['errors'], 0, 10) as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>
        </div>
    @endif

    <div class="mx-1 mt-4 rounded-lg border border-info/30 bg-info/10 p-4 text-sm leading-6">
        <p class="font-semibold">{{ __('How the sync works') }}</p>
        <p>{{ __('The sale price is taken from the store. The website stock is stored separately and never overwrites the accounting stock; warehouse quantities still change only through buy and sell invoices.') }}</p>
        <p>{{ __('Enter the purchase price on each product so the weekly profit report can calculate the real margin.') }}</p>
    </div>

    <div class="mx-1 mt-4 rounded-lg border border-success/30 bg-success/10 p-4 text-sm leading-6">
        <p class="font-semibold">{{ __('Site orders and customers') }}</p>
        @if ($ordersConfigured)
            <p>{{ __('The store REST API is connected: :orders orders and :customers customers are synchronized.', ['orders' => localizeNumber($syncedOrders), 'customers' => localizeNumber($syncedCustomers)]) }}</p>
            <form action="{{ route('store-sync.orders') }}" method="POST" class="mt-2">
                @csrf
                <button type="submit" class="btn btn-sm btn-primary">{{ __('Sync orders and customers') }}</button>
            </form>
            <form action="{{ route('store-sync.invoices') }}" method="POST" class="mt-2">
                @csrf
                <button type="submit" class="btn btn-sm btn-secondary">{{ __('Sync store data and sales invoices') }}</button>
            </form>
            <form action="{{ route('store-sync.stock') }}" method="POST" class="mt-2">
                @csrf
                <button type="submit" class="btn btn-sm btn-outline">{{ __('Apply manual sell invoices to website stock') }}</button>
            </form>
            <p class="mt-2 text-xs text-base-content/60">{{ __('Approved sell invoices that were not created from site orders reduce the website stock of their products. Unapproving an invoice restores it.') }}</p>
            @if (! empty($lastStockPush))
                <p class="mt-2 text-xs text-base-content/60">
                    {{ __('Last website stock sync') }}: {{ $lastStockPush['finished_at'] ?? '-' }} — {{ localizeNumber($lastStockPush['invoices'] ?? 0) }} {{ __('invoices') }}، {{ localizeNumber($lastStockPush['products'] ?? 0) }} {{ __('products') }}
                </p>
                @if (! empty($lastStockPush['errors']))
                    <ul class="mt-2 list-inside list-disc text-xs text-warning">
                        @foreach (array_slice($lastStockPush['errors'], 0, 5) as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                @endif
            @endif
            @if ($lastOrderSync)
                <p class="mt-2 text-xs text-base-content/60">
                    {{ __('Last orders sync') }}: {{ $lastOrderSync['finished_at'] ?? '-' }} — {{ localizeNumber($lastOrderSync['total'] ?? 0) }} {{ __('orders') }}، {{ localizeNumber($lastCustomerSync['total'] ?? $syncedCustomers) }} {{ __('customers') }}
                </p>
            @endif
            @if (! empty($lastOrderSync['errors']))
                <ul class="mt-2 list-inside list-disc text-xs text-warning">
                    @foreach (array_slice($lastOrderSync['errors'], 0, 5) as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            @endif
        @else
            <p>{{ __('Connect the store REST API by adding WOOCOMMERCE_CONSUMER_KEY and WOOCOMMERCE_CONSUMER_SECRET to the .env file.') }}</p>
        @endif
    </div>
    <div class="mx-1 mt-4 card border border-base-200 bg-base-100 shadow-sm">
        <div class="card-body gap-4">
            <h2 class="card-title text-base">{{ __('Detailed sync report') }}</h2>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-4">
                <div class="rounded-lg border border-base-200 bg-base-200/40 p-3">
                    <div class="mb-2 text-sm font-semibold">{{ __('Product sync') }}</div>
                    @if ($lastSync)
                        <div class="text-xs text-base-content/60">{{ __('Last sync') }}: {{ $lastSync['finished_at'] ?? '-' }}</div>
                        <div class="mt-2 grid grid-cols-2 gap-2 text-xs">
                            <div>{{ __('Created') }}: {{ localizeNumber($lastSync['created'] ?? 0) }}</div>
                            <div>{{ __('Updated') }}: {{ localizeNumber($lastSync['updated'] ?? 0) }}</div>
                            <div>{{ __('Skipped') }}: {{ localizeNumber($lastSync['skipped'] ?? 0) }}</div>
                            <div>{{ __('Pages') }}: {{ localizeNumber($lastSync['pages'] ?? 0) }}</div>
                            <div>{{ __('Store products') }}: {{ localizeNumber($lastSync['total'] ?? 0) }}</div>
                        </div>
                        @if (! empty($lastSync['errors']))
                            <div class="mt-2 text-xs text-warning">{{ __('Errors') }}: {{ localizeNumber(count($lastSync['errors'])) }}</div>
                        @endif
                    @else
                        <div class="text-xs text-base-content/50">{{ __('Never') }}</div>
                    @endif
                </div>

                <div class="rounded-lg border border-base-200 bg-base-200/40 p-3">
                    <div class="mb-2 text-sm font-semibold">{{ __('Orders sync') }}</div>
                    @if ($lastOrderSync)
                        <div class="text-xs text-base-content/60">{{ __('Last orders sync') }}: {{ $lastOrderSync['finished_at'] ?? '-' }}</div>
                        <div class="mt-2 grid grid-cols-2 gap-2 text-xs">
                            <div>{{ __('Created') }}: {{ localizeNumber($lastOrderSync['created'] ?? 0) }}</div>
                            <div>{{ __('Updated') }}: {{ localizeNumber($lastOrderSync['updated'] ?? 0) }}</div>
                            <div>{{ __('Items') }}: {{ localizeNumber($lastOrderSync['items'] ?? 0) }}</div>
                            <div>{{ __('Pages') }}: {{ localizeNumber($lastOrderSync['pages'] ?? 0) }}</div>
                            <div>{{ __('Total orders') }}: {{ localizeNumber($lastOrderSync['total'] ?? 0) }}</div>
                        </div>
                        @if (! empty($lastOrderSync['errors']))
                            <div class="mt-2 text-xs text-warning">{{ __('Errors') }}: {{ localizeNumber(count($lastOrderSync['errors'])) }}</div>
                        @endif
                    @else
                        <div class="text-xs text-base-content/50">{{ __('Never') }}</div>
                    @endif
                </div>

                <div class="rounded-lg border border-base-200 bg-base-200/40 p-3">
                    <div class="mb-2 text-sm font-semibold">{{ __('Customers sync') }}</div>
                    @if ($lastCustomerSync)
                        <div class="text-xs text-base-content/60">{{ __('Last customers sync') }}: {{ $lastCustomerSync['finished_at'] ?? '-' }}</div>
                        <div class="mt-2 grid grid-cols-2 gap-2 text-xs">
                            <div>{{ __('Created') }}: {{ localizeNumber($lastCustomerSync['created'] ?? 0) }}</div>
                            <div>{{ __('Updated') }}: {{ localizeNumber($lastCustomerSync['updated'] ?? 0) }}</div>
                            <div>{{ __('Pages') }}: {{ localizeNumber($lastCustomerSync['pages'] ?? 0) }}</div>
                            <div>{{ __('Total customers') }}: {{ localizeNumber($lastCustomerSync['total'] ?? 0) }}</div>
                        </div>
                        @if (! empty($lastCustomerSync['errors']))
                            <div class="mt-2 text-xs text-warning">{{ __('Errors') }}: {{ localizeNumber(count($lastCustomerSync['errors'])) }}</div>
                        @endif
                    @else
                        <div class="text-xs text-base-content/50">{{ __('Never') }}</div>
                    @endif
                </div>

                <div class="rounded-lg border border-base-200 bg-base-200/40 p-3">
                    <div class="mb-2 text-sm font-semibold">{{ __('Invoice sync') }}</div>
                    @if ($lastInvoiceSync)
                        <div class="text-xs text-base-content/60">{{ __('Last invoice sync') }}: {{ $lastInvoiceSync['finished_at'] ?? '-' }}</div>
                        <div class="mt-2 grid grid-cols-2 gap-2 text-xs">
                            <div>{{ __('Created') }}: {{ localizeNumber($lastInvoiceSync['created'] ?? 0) }}</div>
                            <div>{{ __('Skipped') }}: {{ localizeNumber($lastInvoiceSync['skipped'] ?? 0) }}</div>
                            <div>{{ __('Total orders') }}: {{ localizeNumber($lastInvoiceSync['total'] ?? 0) }}</div>
                        </div>
                        @if (! empty($lastInvoiceSync['errors']))
                            <div class="mt-2 text-xs text-warning">{{ __('Errors') }}: {{ localizeNumber(count($lastInvoiceSync['errors'])) }}</div>
                            <ul class="mt-1 list-inside list-disc text-xs text-warning">
                                @foreach (array_slice($lastInvoiceSync['errors'], 0, 5) as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        @endif
                    @else
                        <div class="text-xs text-base-content/50">{{ __('Never') }}</div>
                    @endif
                </div>
            </div>

            <div class="mt-2 grid grid-cols-2 gap-3 md:grid-cols-4">
                <div class="rounded-lg bg-base-200/60 p-3">
                    <div class="text-xs text-base-content/60">{{ __('Total orders') }}</div>
                    <div class="text-lg font-bold">{{ localizeNumber($syncedOrders) }}</div>
                </div>
                <div class="rounded-lg bg-base-200/60 p-3">
                    <div class="text-xs text-base-content/60">{{ __('Paid orders') }}</div>
                    <div class="text-lg font-bold">{{ localizeNumber($paidOrders) }}</div>
                </div>
                <div class="rounded-lg bg-base-200/60 p-3">
                    <div class="text-xs text-base-content/60">{{ __('Invoiced orders') }}</div>
                    <div class="text-lg font-bold">{{ localizeNumber($invoicedOrders) }}</div>
                </div>
                <a href="{{ route('website-orders.index', ['invoice' => 'pending']) }}"
                    class="group rounded-lg bg-base-200/60 p-3 transition hover:bg-base-200 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
                    title="{{ __('View the orders waiting for a sales invoice') }}">
                    <div class="flex items-center justify-between gap-2 text-xs text-base-content/60">
                        <span>{{ __('Pending invoice orders') }}</span>
                        <svg class="h-3.5 w-3.5 shrink-0 rtl:rotate-180" fill="none" stroke="currentColor" stroke-width="2"
                            viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m9 6 6 6-6 6" />
                        </svg>
                    </div>
                    <div class="text-lg font-bold transition-colors group-hover:text-primary">{{ localizeNumber($pendingInvoiceOrders) }}</div>
                </a>
            </div>

            <div class="mt-2 border-t border-base-200 pt-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h3 class="text-sm font-semibold">{{ __('Website stock changes') }}</h3>
                    <span class="text-xs text-base-content/50">{{ __('Every manual sell, return or void invoice is listed here with its effect on the website stock.') }}</span>
                </div>

                <div class="mt-2 overflow-auto">
                    <table class="table w-full table-sm">
                        <thead>
                            <tr>
                                <th class="px-3 py-2">{{ __('Date') }}</th>
                                <th class="px-3 py-2">{{ __('Invoice') }}</th>
                                <th class="px-3 py-2">{{ __('Product') }}</th>
                                <th class="px-3 py-2">{{ __('Change') }}</th>
                                <th class="px-3 py-2">{{ __('Website stock') }}</th>
                                <th class="px-3 py-2">{{ __('Status') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($stockLogs as $log)
                                <tr>
                                    <td class="px-3 py-2 text-xs">
                                        {{ formatDate($log->created_at) }}
                                        <span class="block text-base-content/45" dir="ltr">{{ formatDate($log->created_at, 'H:i') }}</span>
                                    </td>
                                    <td class="px-3 py-2 text-sm">
                                        @if ($log->invoice)
                                            <a href="{{ route('invoices.show', $log->invoice_id) }}" class="link link-primary" dir="ltr">#{{ $log->invoice_number }}</a>
                                        @else
                                            <span dir="ltr">#{{ $log->invoice_number ?: '-' }}</span>
                                        @endif
                                        <span class="block text-xs text-base-content/50">{{ \App\Enums\InvoiceType::tryFromName($log->invoice_type)?->label() }}</span>
                                    </td>
                                    <td class="px-3 py-2 text-sm">
                                        {{ $log->product_name }}
                                        @if ($log->website_id)
                                            <span class="block text-xs text-base-content/45" dir="ltr">#{{ $log->website_id }}</span>
                                        @endif
                                    </td>
                                    <td @class(['px-3 py-2 text-sm font-semibold', 'text-error' => (float) $log->quantity < 0, 'text-success' => (float) $log->quantity > 0])>
                                        {{ (float) $log->quantity < 0 ? '-' : '+' }}{{ formatNumber($log->quantity) }}
                                    </td>
                                    <td class="px-3 py-2 text-sm" dir="ltr">
                                        {{ $log->stock_before !== null ? formatNumber($log->stock_before) : '-' }}
                                        &larr;
                                        {{ $log->stock_after !== null ? formatNumber($log->stock_after) : '-' }}
                                    </td>
                                    <td class="px-3 py-2">
                                        <span @class(['badge badge-sm', $log->statusBadgeClass()]) title="{{ $log->message }}">{{ $log->statusLabel() }}</span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-3 py-6 text-center text-base-content/50">{{ __('No website stock changes have been recorded yet.') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($stockLogs->hasPages())
                    <div class="border-t border-base-200 pt-3">{{ $stockLogs->links() }}</div>
                @endif
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            (() => {
                const status = document.getElementById('store-sync-status');
                const icon = document.getElementById('store-sync-status-icon');
                const text = document.getElementById('store-sync-status-text');
                const form = document.getElementById('store-sync-form');
                const spinning = 'animate-[spin_1s_linear_infinite_reverse]';

                if (!status || !icon || !text || !form) {
                    return;
                }

                icon.classList.add(spinning);

                fetch(status.dataset.statusUrl, {
                        cache: 'no-store',
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                    })
                    .then((response) => {
                        if (!response.ok) {
                            throw new Error(`Store status request failed with status ${response.status}`);
                        }

                        return response.json();
                    })
                    .then((data) => {
                        icon.classList.remove(spinning, 'text-primary');
                        text.textContent = data.message;

                        if (data.needs_sync) {
                            icon.classList.add('text-warning');
                            status.classList.add('border-warning/40', 'bg-warning/10', 'text-warning');
                            form.classList.remove('hidden');
                        } else {
                            icon.classList.add('text-success');
                            status.classList.add('border-success/40', 'bg-success/10', 'text-success');
                            form.classList.add('hidden');
                        }
                    })
                    .catch(() => {
                        icon.classList.remove(spinning, 'text-primary');
                        icon.classList.add('text-error');
                        status.classList.add('border-error/40', 'bg-error/10', 'text-error');
                        text.textContent = @js(__('Could not check the store status.'));
                        form.classList.remove('hidden');
                    });
            })();
        </script>
    @endpush
</x-app-layout>
