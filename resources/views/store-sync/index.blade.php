<x-app-layout :title="__('Store sync')">
    <x-show-message-bags />

    @php
        $linkedPercent = $totalProducts > 0 ? (int) round(min($syncedProducts, $totalProducts) / $totalProducts * 100) : 0;
        $lastSyncAt = $lastSync['finished_at'] ?? null;
        $adminUrl = rtrim($baseUrl, '/').'/wp-admin';
        $pill = 'inline-flex items-center gap-1 rounded-full border border-base-300 bg-base-100 px-3 py-1 text-xs font-medium text-base-content/70 transition hover:border-primary/40 hover:text-primary';
        $chip = 'grid size-9 shrink-0 place-items-center rounded-xl bg-primary/10 text-primary';
        $tile = 'rounded-2xl bg-base-200/50 px-3 py-4 text-center';
        $tileIcon = 'mx-auto grid size-9 place-items-center rounded-xl';
        $row = 'flex items-center justify-between gap-2 text-[11px] text-base-content/60';
        $rowValue = 'font-semibold text-base-content';
        $arrow = '<svg class="size-3.5 shrink-0 rtl:rotate-180" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m9 6 6 6-6 6" /></svg>';
    @endphp

    {{-- Store status --}}
    <section class="rounded-3xl border border-base-200 bg-gradient-to-l from-success/10 via-base-100 to-primary/5 p-5 shadow-sm">
        <div id="store-sync-index-1" class="flex flex-wrap items-center justify-between gap-4">
            <div id="store-sync-index-2" class="flex min-w-0 items-center gap-3">
                <div id="store-sync-status" data-status-url="{{ route('store-sync.status') }}"
                    class="grid size-12 shrink-0 cursor-pointer place-items-center rounded-full bg-success text-success-content shadow-sm transition-colors"
                    role="button" tabindex="0" title="{{ __('Check status') }}"
                    aria-live="polite">
                    <svg id="store-sync-status-icon" class="size-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                        stroke-width="2.2" aria-hidden="true">
                        <path id="store-sync-status-check" stroke-linecap="round" stroke-linejoin="round"
                            d="m4.5 12.75 6 6 9-13.5" />
                        <path id="store-sync-status-spinner" class="hidden" stroke-linecap="round" d="M12 3a9 9 0 1 0 9 9" />
                    </svg>
                </div>
                <div id="store-sync-index-3" class="min-w-0">
                    <h1 id="store-sync-status-text" class="text-lg font-bold text-base-content">
                        {{ __('Checking store status…') }}
                    </h1>
                    <p class="mt-1 text-xs text-base-content/55">
                        {{ __('Last update') }}:
                        {{ $lastSyncAt ? formatDate($lastSyncAt).' - '.formatDate($lastSyncAt, 'H:i:s') : __('Never') }}
                    </p>
                </div>
            </div>

            <div id="store-sync-index-4" class="flex flex-wrap items-center gap-2">
                <form action="{{ route('store-sync.store') }}" method="POST">
                    @csrf
                    <button type="submit" class="btn btn-primary rounded-full">
                        <svg id="store-sync-index-4-icon" class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M9 12.75 11.25 15 15 9.75M21 12c0 1.268-.63 2.39-1.593 3.068a3.745 3.745 0 0 1-1.043 3.296 3.745 3.745 0 0 1-3.296 1.043A3.745 3.745 0 0 1 12 21c-1.268 0-2.39-.63-3.068-1.593a3.746 3.746 0 0 1-3.296-1.043 3.745 3.745 0 0 1-1.043-3.296A3.745 3.745 0 0 1 3 12c0-1.268.63-2.39 1.593-3.068a3.745 3.745 0 0 1 1.043-3.296 3.746 3.746 0 0 1 3.296-1.043A3.746 3.746 0 0 1 12 3c1.268 0 2.39.63 3.068 1.593a3.746 3.746 0 0 1 3.296 1.043 3.746 3.746 0 0 1 1.043 3.296A3.745 3.745 0 0 1 21 12Z" />
                        </svg>
                        {{ __('Apply sync') }}
                    </button>
                </form>
            </div>
        </div>
    </section>

    {{-- Address and linked products --}}
    <div id="store-sync-index-5" class="mt-4 grid grid-cols-1 gap-4 lg:grid-cols-2">
        <article class="card rounded-3xl border border-base-200 bg-base-100 shadow-sm">
            <div id="store-sync-index-6" class="card-body gap-4">
                <header class="flex items-center justify-between gap-3">
                    <h2 class="text-sm font-bold text-base-content">{{ __('Store address') }}</h2>
                    <span class="{{ $chip }}">
                        <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                            <circle cx="12" cy="12" r="9" />
                            <path stroke-linecap="round" d="M3.6 9h16.8M3.6 15h16.8M12 3c2.5 2.6 2.5 15.4 0 18M12 3c-2.5 2.6-2.5 15.4 0 18" />
                        </svg>
                    </span>
                </header>

                <div id="store-sync-index-7" class="space-y-2">
                    @foreach ([['value' => $baseUrl, 'href' => $baseUrl], ['value' => $apiUrl, 'href' => $apiUrl], ['value' => $adminUrl, 'href' => $adminUrl]] as $address)
                        <div id="store-sync-index-8" class="flex items-center gap-2 rounded-xl bg-base-200/60 px-3 py-2" x-data>
                            <button type="button" class="text-base-content/45 transition hover:text-primary"
                                data-copy="{{ $address['value'] }}"
                                x-on:click="navigator.clipboard?.writeText($el.dataset.copy)"
                                title="{{ __('Copy') }}" aria-label="{{ __('Copy') }}">
                                <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                                    <rect x="9" y="9" width="11" height="11" rx="2.5" />
                                    <path stroke-linecap="round" d="M15 5.5A2.5 2.5 0 0 0 12.5 3H6.5A3.5 3.5 0 0 0 3 6.5v6A2.5 2.5 0 0 0 5.5 15" />
                                </svg>
                            </button>
                            <a href="{{ $address['href'] }}" target="_blank" rel="noopener" dir="ltr"
                                class="min-w-0 flex-1 truncate text-xs text-base-content/70 transition hover:text-primary">{{ $address['value'] }}</a>
                        </div>
                    @endforeach
                </div>
            </div>
        </article>

        <article class="card rounded-3xl border border-base-200 bg-base-100 shadow-sm">
            <div id="store-sync-index-9" class="card-body gap-4">
                <header class="flex items-center justify-between gap-3">
                    <h2 class="text-sm font-bold text-base-content">{{ __('Products linked to the store') }}</h2>
                    <span class="{{ $chip }}">
                        <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m12 3 8 4.5v9L12 21l-8-4.5v-9L12 3Z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="m4 7.5 8 4.5 8-4.5M12 12v9" />
                        </svg>
                    </span>
                </header>

                <div id="store-sync-index-10" class="flex items-baseline justify-center gap-1 text-2xl font-bold text-base-content">
                    <span>{{ localizeNumber($syncedProducts) }}</span>
                    <span class="text-base-content/35">/</span>
                    <span>{{ localizeNumber($totalProducts) }}</span>
                </div>

                <div id="store-sync-index-11">
                    <div id="store-sync-index-12" class="flex items-center justify-between text-[11px] text-success">
                        <span>{{ localizeNumber($linkedPercent) }}%</span>
                    </div>
                    <div id="store-sync-index-13" class="mt-1 h-2 w-full overflow-hidden rounded-full bg-base-200">
                        <div id="store-sync-index-14" class="h-full rounded-full bg-success" style="width: {{ $linkedPercent }}%"></div>
                    </div>
                </div>

                <p class="text-center text-[11px] leading-5 text-base-content/50">
                    {{ __('Products are matched by website ID, product link, then SKU.') }}
                </p>
            </div>
        </article>
    </div>

    {{-- Last sync result --}}
    <article class="card mt-4 rounded-3xl border border-base-200 bg-base-100 shadow-sm">
        <div id="store-sync-index-15" class="card-body gap-4">
            <header class="flex flex-wrap items-center justify-between gap-3">
                <div id="store-sync-index-16" class="flex items-center gap-2">
                    <h2 class="text-sm font-bold text-base-content">{{ __('Last sync result') }}</h2>
                    <span class="{{ $chip }}">
                        <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                            <path stroke-linecap="round" d="M5 20V10M12 20V4M19 20v-6" />
                        </svg>
                    </span>
                </div>
            </header>

            @if ($lastSync)
                <div id="store-sync-index-17" class="grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-5">
                    <div id="store-sync-index-18" class="{{ $tile }}">
                        <span class="{{ $tileIcon }} bg-success/10 text-success">
                            <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                                <path stroke-linecap="round" d="M12 5v14M5 12h14" />
                            </svg>
                        </span>
                        <div id="store-sync-index-19" class="mt-2 text-xl font-bold">{{ localizeNumber($lastSync['created'] ?? 0) }}</div>
                        <div id="store-sync-index-20" class="mt-0.5 text-[11px] text-base-content/60">{{ __('Created') }}</div>
                    </div>
                    <div id="store-sync-index-21" class="{{ $tile }}">
                        <span class="{{ $tileIcon }} bg-info/10 text-info">
                            <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m16 4 4 4-4 4M20 8H8a4 4 0 0 0-4 4M8 20l-4-4 4-4M4 16h12a4 4 0 0 0 4-4" />
                            </svg>
                        </span>
                        <div id="store-sync-index-22" class="mt-2 text-xl font-bold">{{ localizeNumber($lastSync['updated'] ?? 0) }}</div>
                        <div id="store-sync-index-23" class="mt-0.5 text-[11px] text-base-content/60">{{ __('Updated') }}</div>
                    </div>
                    <div id="store-sync-index-24" class="{{ $tile }}">
                        <span class="{{ $tileIcon }} bg-warning/10 text-warning">
                            <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" d="M4 7h16M9 7V5h6v2M6 7l1 13h10l1-13M10 11v6M14 11v6" />
                            </svg>
                        </span>
                        <div id="store-sync-index-25" class="mt-2 text-xl font-bold">{{ localizeNumber($lastSync['skipped'] ?? 0) }}</div>
                        <div id="store-sync-index-26" class="mt-0.5 text-[11px] text-base-content/60">{{ __('Skipped') }}</div>
                    </div>
                    <div id="store-sync-index-27" class="{{ $tile }}">
                        <span class="{{ $tileIcon }} bg-primary/10 text-primary">
                            <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m12 3 9 5-9 5-9-5 9-5ZM3 13l9 5 9-5M3 17l9 5 9-5" />
                            </svg>
                        </span>
                        <div id="store-sync-index-28" class="mt-2 text-xl font-bold">{{ localizeNumber($lastSync['pages'] ?? 0) }}</div>
                        <div id="store-sync-index-29" class="mt-0.5 text-[11px] text-base-content/60">{{ __('Pages') }}</div>
                    </div>
                    <div id="store-sync-index-30" class="{{ $tile }}">
                        <span class="{{ $tileIcon }} bg-primary/10 text-primary">
                            <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m12 3 8 4.5v9L12 21l-8-4.5v-9L12 3Z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="m4 7.5 8 4.5 8-4.5M12 12v9" />
                            </svg>
                        </span>
                        <div id="store-sync-index-31" class="mt-2 text-xl font-bold">{{ localizeNumber($lastSync['total'] ?? 0) }}</div>
                        <div id="store-sync-index-32" class="mt-0.5 text-[11px] text-base-content/60">{{ __('Store products') }}</div>
                    </div>
                </div>

                @if (! empty($lastSync['errors']))
                    <div id="store-sync-index-33" class="rounded-2xl bg-warning/10 p-3 text-xs leading-6">
                        <div id="store-sync-index-34" class="mb-1 font-semibold">{{ __('Skipped rows') }}</div>
                        <ul class="list-inside list-disc space-y-1">
                            @foreach (array_slice($lastSync['errors'], 0, 10) as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            @else
                <p class="text-xs text-base-content/50">{{ __('Never') }}</p>
            @endif
        </div>
    </article>

    {{-- Site orders and customers --}}
    <article class="card mt-4 rounded-3xl border border-base-200 bg-base-100 shadow-sm">
        <div id="store-sync-index-35" class="card-body gap-4">
            <header class="flex flex-wrap items-start justify-between gap-3">
                <div id="store-sync-index-36" class="min-w-0">
                    <h2 class="text-sm font-bold text-base-content">{{ __('Site orders and customers') }}</h2>
                    @if ($ordersConfigured)
                        <p class="mt-1 text-xs text-base-content/55">
                            {{ __('The store REST API is connected: :orders orders and :customers customers are synchronized.', ['orders' => localizeNumber($syncedOrders), 'customers' => localizeNumber($syncedCustomers)]) }}
                        </p>
                    @else
                        <p class="mt-1 text-xs text-warning">
                            {{ __('Connect the store REST API by adding WOOCOMMERCE_CONSUMER_KEY and WOOCOMMERCE_CONSUMER_SECRET to the .env file.') }}
                        </p>
                    @endif
                </div>
                <span class="{{ $chip }}">
                    <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 8h12l-1 12H7L6 8Zm3 0V6a3 3 0 0 1 6 0v2" />
                    </svg>
                </span>
            </header>

            @if ($ordersConfigured)
                <div id="store-sync-index-37" class="flex flex-wrap items-center justify-end gap-2">
                    <form action="{{ route('store-sync.orders') }}" method="POST">
                        @csrf
                        <button type="submit" class="btn btn-primary rounded-full">
                            <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M16.023 9.348h4.992V4.356m-4.992 4.992 3.181-3.183a8.25 8.25 0 0 0-13.803 3.7M3.01 14.652H8.001v4.992m-4.99-4.992 3.18 3.183a8.25 8.25 0 0 0 13.804-3.7" />
                            </svg>
                            {{ __('Sync orders and customers') }}
                        </button>
                    </form>
                    <form action="{{ route('store-sync.invoices') }}" method="POST">
                        @csrf
                        <button type="submit" class="btn rounded-full border-base-300 bg-base-100">
                            <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                                <circle cx="12" cy="12" r="9" />
                                <path stroke-linecap="round" d="M3.6 9h16.8M3.6 15h16.8M12 3c2.5 2.6 2.5 15.4 0 18M12 3c-2.5 2.6-2.5 15.4 0 18" />
                            </svg>
                            {{ __('Sync store data and sales invoices') }}
                        </button>
                    </form>
                    <form action="{{ route('store-sync.stock') }}" method="POST">
                        @csrf
                        <button type="submit" class="btn rounded-full border-base-300 bg-base-100">
                            <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                                <ellipse cx="12" cy="6" rx="8" ry="3" />
                                <path stroke-linecap="round" d="M4 6v6c0 1.7 3.6 3 8 3s8-1.3 8-3V6M4 12v6c0 1.7 3.6 3 8 3s8-1.3 8-3v-6" />
                            </svg>
                            {{ __('Apply manual sell invoices to website stock') }}
                        </button>
                    </form>
                </div>

                <div id="store-sync-index-38" class="flex items-start gap-2 rounded-2xl bg-primary/5 p-3 text-[11px] leading-6 text-base-content/70">
                    <span class="mt-0.5 grid size-4 shrink-0 place-items-center rounded-full bg-primary text-[10px] font-bold text-primary-content">i</span>
                    <p>{{ __('Approved sell invoices that were not created from site orders reduce the website stock of their products. Unapproving an invoice restores it.') }}</p>
                </div>

                @if (! empty($lastStockPush) && ! empty($lastStockPush['errors']))
                    <ul class="list-inside list-disc text-xs text-warning">
                        @foreach (array_slice($lastStockPush['errors'], 0, 5) as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                @endif
                @if (! empty($lastOrderSync['errors']))
                    <ul class="list-inside list-disc text-xs text-warning">
                        @foreach (array_slice($lastOrderSync['errors'], 0, 5) as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                @endif
            @endif
        </div>
    </article>

    {{-- Detailed report --}}
    <details id="detailed-report" class="group card mt-4 scroll-mt-24 rounded-3xl border border-base-200 bg-base-100 shadow-sm" open>
        <summary class="flex cursor-pointer list-none flex-wrap items-center justify-between gap-3 p-5 [&::-webkit-details-marker]:hidden">
            <div id="store-sync-index-39" class="flex items-center gap-2">
                <h2 class="text-sm font-bold text-base-content">{{ __('Detailed sync report') }}</h2>
                <span class="{{ $chip }}">
                    <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                        <path stroke-linecap="round" d="M5 20V10M12 20V4M19 20v-6" />
                    </svg>
                </span>
            </div>
            <span class="{{ $pill }}">
                {{ __('View full report') }}
                <svg class="size-3.5 shrink-0 transition-transform group-open:rotate-90 rtl:rotate-180 rtl:group-open:-rotate-90" fill="none"
                    viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m15 6-6 6 6 6" />
                </svg>
            </span>
        </summary>

        <div id="store-sync-index-40" class="px-5 pb-5">
            <div id="store-sync-index-41" class="grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-4">
                <div id="store-sync-index-42" class="rounded-2xl border border-base-200 p-4">
                    <div id="store-sync-index-43" class="mb-3 flex items-center justify-between gap-2">
                        <h3 class="text-xs font-bold text-base-content">{{ __('Product sync') }}</h3>
                        <span class="grid size-8 place-items-center rounded-lg bg-primary/10 text-primary">
                            <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m12 3 8 4.5v9L12 21l-8-4.5v-9L12 3Z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="m4 7.5 8 4.5 8-4.5M12 12v9" />
                            </svg>
                        </span>
                    </div>
                    @if ($lastSync)
                        <p class="text-[11px] text-base-content/50">{{ __('Last sync') }}: {{ $lastSync['finished_at'] ?? '-' }}</p>
                        <div id="store-sync-index-44" class="mt-2 space-y-1.5">
                            <div id="store-sync-index-45" class="{{ $row }}"><span>{{ __('Created') }}</span><span class="{{ $rowValue }}">{{ localizeNumber($lastSync['created'] ?? 0) }}</span></div>
                            <div id="store-sync-index-46" class="{{ $row }}"><span>{{ __('Updated') }}</span><span class="{{ $rowValue }}">{{ localizeNumber($lastSync['updated'] ?? 0) }}</span></div>
                            <div id="store-sync-index-47" class="{{ $row }}"><span>{{ __('Skipped') }}</span><span class="{{ $rowValue }}">{{ localizeNumber($lastSync['skipped'] ?? 0) }}</span></div>
                            <div id="store-sync-index-48" class="{{ $row }}"><span>{{ __('Pages') }}</span><span class="{{ $rowValue }}">{{ localizeNumber($lastSync['pages'] ?? 0) }}</span></div>
                            <div id="store-sync-index-49" class="{{ $row }}"><span>{{ __('Store products') }}</span><span class="{{ $rowValue }}">{{ localizeNumber($lastSync['total'] ?? 0) }}</span></div>
                        </div>
                        @if (! empty($lastSync['errors']))
                            <div id="store-sync-index-50" class="mt-2 text-[11px] text-warning">{{ __('Errors') }}: {{ localizeNumber(count($lastSync['errors'])) }}</div>
                        @endif
                    @else
                        <p class="text-[11px] text-base-content/45">{{ __('Never') }}</p>
                    @endif
                </div>

                <div id="store-sync-index-51" class="rounded-2xl border border-base-200 p-4">
                    <div id="store-sync-index-52" class="mb-3 flex items-center justify-between gap-2">
                        <h3 class="text-xs font-bold text-base-content">{{ __('Orders sync') }}</h3>
                        <span class="grid size-8 place-items-center rounded-lg bg-primary/10 text-primary">
                            <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 4h2l2.4 10.2a2 2 0 0 0 2 1.6h7.2a2 2 0 0 0 2-1.5L20 8H6" />
                                <circle cx="10" cy="19" r="1.4" /><circle cx="17" cy="19" r="1.4" />
                            </svg>
                        </span>
                    </div>
                    @if ($lastOrderSync)
                        <p class="text-[11px] text-base-content/50">{{ __('Last orders sync') }}: {{ $lastOrderSync['finished_at'] ?? '-' }}</p>
                        <div id="store-sync-index-53" class="mt-2 space-y-1.5">
                            <div id="store-sync-index-54" class="{{ $row }}"><span>{{ __('Created') }}</span><span class="{{ $rowValue }}">{{ localizeNumber($lastOrderSync['created'] ?? 0) }}</span></div>
                            <div id="store-sync-index-55" class="{{ $row }}"><span>{{ __('Updated') }}</span><span class="{{ $rowValue }}">{{ localizeNumber($lastOrderSync['updated'] ?? 0) }}</span></div>
                            <div id="store-sync-index-56" class="{{ $row }}"><span>{{ __('Items') }}</span><span class="{{ $rowValue }}">{{ localizeNumber($lastOrderSync['items'] ?? 0) }}</span></div>
                            <div id="store-sync-index-57" class="{{ $row }}"><span>{{ __('Pages') }}</span><span class="{{ $rowValue }}">{{ localizeNumber($lastOrderSync['pages'] ?? 0) }}</span></div>
                            <div id="store-sync-index-58" class="{{ $row }}"><span>{{ __('Total orders') }}</span><span class="{{ $rowValue }}">{{ localizeNumber($lastOrderSync['total'] ?? 0) }}</span></div>
                        </div>
                        @if (! empty($lastOrderSync['errors']))
                            <div id="store-sync-index-59" class="mt-2 text-[11px] text-warning">{{ __('Errors') }}: {{ localizeNumber(count($lastOrderSync['errors'])) }}</div>
                        @endif
                    @else
                        <p class="text-[11px] text-base-content/45">{{ __('Never') }}</p>
                    @endif
                </div>

                <div id="store-sync-index-60" class="rounded-2xl border border-base-200 p-4">
                    <div id="store-sync-index-61" class="mb-3 flex items-center justify-between gap-2">
                        <h3 class="text-xs font-bold text-base-content">{{ __('Customers sync') }}</h3>
                        <span class="grid size-8 place-items-center rounded-lg bg-primary/10 text-primary">
                            <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                                <circle cx="9" cy="8" r="3.2" />
                                <path stroke-linecap="round" d="M3 20c0-3.2 2.7-5.2 6-5.2s6 2 6 5.2M16 5.5a3.2 3.2 0 0 1 0 6M18 20c0-2.6-.8-4.2-2.2-5.2" />
                            </svg>
                        </span>
                    </div>
                    @if ($lastCustomerSync)
                        <p class="text-[11px] text-base-content/50">{{ __('Last customer sync') }}: {{ $lastCustomerSync['finished_at'] ?? '-' }}</p>
                        <div id="store-sync-index-62" class="mt-2 space-y-1.5">
                            <div id="store-sync-index-63" class="{{ $row }}"><span>{{ __('Created') }}</span><span class="{{ $rowValue }}">{{ localizeNumber($lastCustomerSync['created'] ?? 0) }}</span></div>
                            <div id="store-sync-index-64" class="{{ $row }}"><span>{{ __('Updated') }}</span><span class="{{ $rowValue }}">{{ localizeNumber($lastCustomerSync['updated'] ?? 0) }}</span></div>
                            <div id="store-sync-index-65" class="{{ $row }}"><span>{{ __('Pages') }}</span><span class="{{ $rowValue }}">{{ localizeNumber($lastCustomerSync['pages'] ?? 0) }}</span></div>
                            <div id="store-sync-index-66" class="{{ $row }}"><span>{{ __('Total customers') }}</span><span class="{{ $rowValue }}">{{ localizeNumber($lastCustomerSync['total'] ?? 0) }}</span></div>
                        </div>
                        @if (! empty($lastCustomerSync['errors']))
                            <div id="store-sync-index-67" class="mt-2 text-[11px] text-warning">{{ __('Errors') }}: {{ localizeNumber(count($lastCustomerSync['errors'])) }}</div>
                        @endif
                    @else
                        <p class="text-[11px] text-base-content/45">{{ __('Never') }}</p>
                    @endif
                </div>

                <div id="store-sync-index-68" class="rounded-2xl border border-base-200 p-4">
                    <div id="store-sync-index-69" class="mb-3 flex items-center justify-between gap-2">
                        <h3 class="text-xs font-bold text-base-content">{{ __('Invoice sync') }}</h3>
                        <span class="grid size-8 place-items-center rounded-lg bg-primary/10 text-primary">
                            <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 3h12v18l-3-2-3 2-3-2-3 2V3Z" />
                                <path stroke-linecap="round" d="M9 8h6M9 12h6" />
                            </svg>
                        </span>
                    </div>
                    @if ($lastInvoiceSync)
                        <p class="text-[11px] text-base-content/50">{{ __('Last invoice sync') }}: {{ $lastInvoiceSync['finished_at'] ?? '-' }}</p>
                        <div id="store-sync-index-70" class="mt-2 space-y-1.5">
                            <div id="store-sync-index-71" class="{{ $row }}"><span>{{ __('Created') }}</span><span class="{{ $rowValue }}">{{ localizeNumber($lastInvoiceSync['created'] ?? 0) }}</span></div>
                            <div id="store-sync-index-72" class="{{ $row }}"><span>{{ __('Skipped') }}</span><span class="{{ $rowValue }}">{{ localizeNumber($lastInvoiceSync['skipped'] ?? 0) }}</span></div>
                            <div id="store-sync-index-73" class="{{ $row }}"><span>{{ __('Total orders') }}</span><span class="{{ $rowValue }}">{{ localizeNumber($lastInvoiceSync['total'] ?? 0) }}</span></div>
                        </div>
                        @if (! empty($lastInvoiceSync['errors']))
                            <div id="store-sync-index-74" class="mt-2 text-[11px] text-warning">{{ __('Errors') }}: {{ localizeNumber(count($lastInvoiceSync['errors'])) }}</div>
                        @endif
                    @else
                        <p class="text-[11px] text-base-content/45">{{ __('Never') }}</p>
                    @endif
                    <a href="{{ route('website-orders.index', ['invoice' => 'pending']) }}"
                        class="btn btn-sm mt-3 w-full rounded-xl border-base-300 bg-base-100">
                        {{ __('Manage invoices') }} {!! $arrow !!}
                    </a>
                </div>
            </div>

            <div id="store-sync-index-75" class="mt-3 grid grid-cols-2 gap-3 xl:grid-cols-4">
                <a href="{{ route('website-orders.index') }}" id="store-sync-index-76"
                    class="flex items-center justify-between gap-2 rounded-2xl bg-primary/5 px-4 py-3 transition hover:bg-primary/10">
                    <div id="store-sync-index-77">
                        <div id="store-sync-index-78" class="text-[11px] text-base-content/55">{{ __('Total orders') }}</div>
                        <div id="store-sync-index-79" class="mt-1 text-xl font-bold">{{ localizeNumber($syncedOrders) }}</div>
                    </div>
                    <span class="grid size-8 place-items-center rounded-lg bg-primary/10 text-primary">
                        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 3h8l4 4v14H6V3Z" />
                            <path stroke-linecap="round" d="M9 12h6M9 16h4" />
                        </svg>
                    </span>
                </a>
                <a href="{{ route('website-orders.index', ['paid' => 1]) }}" id="store-sync-index-80"
                    class="flex items-center justify-between gap-2 rounded-2xl bg-success/10 px-4 py-3 transition hover:bg-success/15">
                    <div id="store-sync-index-81">
                        <div id="store-sync-index-82" class="text-[11px] text-base-content/55">{{ __('Paid orders') }}</div>
                        <div id="store-sync-index-83" class="mt-1 text-xl font-bold">{{ localizeNumber($paidOrders) }}</div>
                    </div>
                    <span class="grid size-8 place-items-center rounded-lg bg-success/15 text-success">
                        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                        </svg>
                    </span>
                </a>
                <a href="{{ route('website-orders.index', ['invoice' => 'invoiced']) }}" id="store-sync-index-84"
                    class="flex items-center justify-between gap-2 rounded-2xl bg-warning/10 px-4 py-3 transition hover:bg-warning/15">
                    <div id="store-sync-index-85">
                        <div id="store-sync-index-86" class="text-[11px] text-base-content/55">{{ __('Invoiced orders') }}</div>
                        <div id="store-sync-index-87" class="mt-1 text-xl font-bold">{{ localizeNumber($invoicedOrders) }}</div>
                    </div>
                    <span class="grid size-8 place-items-center rounded-lg bg-warning/15 text-warning">
                        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <circle cx="12" cy="12" r="9" />
                            <path stroke-linecap="round" d="M12 7v5l3 2" />
                        </svg>
                    </span>
                </a>
                <a href="{{ route('website-orders.index', ['invoice' => 'pending']) }}"
                    class="flex items-center justify-between gap-2 rounded-2xl bg-info/10 px-4 py-3 transition hover:bg-info/15">
                    <div id="store-sync-index-88">
                        <div id="store-sync-index-89" class="text-[11px] text-base-content/55">{{ __('Pending invoice orders') }}</div>
                        <div id="store-sync-index-90" class="mt-1 text-xl font-bold">{{ localizeNumber($pendingInvoiceOrders) }}</div>
                    </div>
                    <span class="grid size-8 place-items-center rounded-lg bg-info/15 text-info">
                        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M7 3h10M7 21h10M8 3c0 4 8 5 8 9s-8 5-8 9M16 3c0 4-8 5-8 9s8 5 8 9" />
                        </svg>
                    </span>
                </a>
            </div>
        </div>
    </details>

    {{-- Website stock changes --}}
    <article class="card mt-4 rounded-3xl border border-base-200 bg-base-100 shadow-sm">
        <div id="store-sync-index-91" class="card-body gap-4">
            <div id="store-sync-index-92" class="flex flex-wrap items-start justify-between gap-3">
                <div id="store-sync-index-93" class="min-w-0">
                    <div id="store-sync-index-94" class="flex items-center gap-2">
                        <h2 class="text-sm font-bold text-base-content">{{ __('Website stock changes') }}</h2>
                        <span class="{{ $chip }}">
                            <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                                <ellipse cx="12" cy="6" rx="8" ry="3" />
                                <path stroke-linecap="round" d="M4 6v6c0 1.7 3.6 3 8 3s8-1.3 8-3V6M4 12v6c0 1.7 3.6 3 8 3s8-1.3 8-3v-6" />
                            </svg>
                        </span>
                    </div>
                    <p class="mt-1 text-[11px] leading-5 text-base-content/50">
                        {{ __('Every manual sell, return or void invoice is listed here with its effect on the website stock.') }}
                        @if (! empty($lastStockPush))
                            <span class="block">
                                {{ __('Last website stock sync') }}: {{ $lastStockPush['finished_at'] ?? '-' }} —
                                {{ localizeNumber($lastStockPush['invoices'] ?? 0) }} {{ __('invoices') }}،
                                {{ localizeNumber($lastStockPush['products'] ?? 0) }} {{ __('products') }}
                            </span>
                        @endif
                    </p>
                </div>
                <a href="#stock-changes" class="{{ $pill }}">{{ __('View all changes') }} {!! $arrow !!}</a>
            </div>

            <div id="stock-changes" class="scroll-mt-24 overflow-auto">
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
                <div id="store-sync-index-95" class="border-t border-base-200 pt-3">{{ $stockLogs->links() }}</div>
            @endif
        </div>
    </article>

    @push('scripts')
        <script>
            (() => {
                const status = document.getElementById('store-sync-status');
                const icon = document.getElementById('store-sync-status-icon');
                const text = document.getElementById('store-sync-status-text');
                const checkIcon = document.getElementById('store-sync-status-check');
                const spinnerIcon = document.getElementById('store-sync-status-spinner');
                const spinning = 'animate-[spin_1s_linear_infinite_reverse]';
                const tones = {
                    success: ['bg-success', 'text-success-content'],
                    warning: ['bg-warning', 'text-warning-content'],
                    error: ['bg-error', 'text-error-content'],
                };

                if (!status || !icon || !text) {
                    return;
                }

                const paint = (tone) => {
                    Object.values(tones).flat().forEach((name) => status.classList.remove(name));
                    tones[tone].forEach((name) => status.classList.add(name));
                };

                const setBusy = (busy) => {
                    icon.classList.toggle(spinning, busy);
                    checkIcon?.classList.toggle('hidden', busy);
                    spinnerIcon?.classList.toggle('hidden', !busy);
                };

                let controller = null;
                let busy = false;
                let settledText = window.__storeSyncState?.message ?? @js(__('Check status'));
                let settledTone = window.__storeSyncState?.tone ?? 'success';

                const settle = (message, tone) => {
                    settledText = message;
                    settledTone = tone;
                    window.__storeSyncState = { message, tone };
                    text.textContent = message;
                    paint(tone);
                };

                const check = () => {
                    const current = controller = new AbortController();
                    busy = true;
                    setBusy(true);
                    text.textContent = @js(__('Checking store status…'));

                    fetch(status.dataset.statusUrl, {
                            cache: 'no-store',
                            signal: current.signal,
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
                        .then((data) => settle(data.message, data.needs_sync ? 'warning' : 'success'))
                        .catch((error) => {
                            if (error?.name === 'AbortError') {
                                text.textContent = settledText;
                                paint(settledTone);

                                return;
                            }

                            settle(@js(__('Could not check the store status.')), 'error');
                        })
                        .finally(() => {
                            if (controller !== current) {
                                return;
                            }

                            controller = null;
                            busy = false;
                            setBusy(false);
                        });
                };

                // A second click while the check is running cancels it; once it
                // has finished, a click starts a new check.
                const toggle = () => {
                    if (busy) {
                        controller?.abort();

                        return;
                    }

                    check();
                };

                status.addEventListener('click', toggle);
                status.addEventListener('keydown', (event) => {
                    if (event.key !== 'Enter' && event.key !== ' ') {
                        return;
                    }

                    event.preventDefault();
                    toggle();
                });

                // The SPA router re-runs page scripts whenever it swaps a page in,
                // including pagination and back/forward of this same page, so a
                // check only starts on its own when the page is opened (a real
                // load, a fresh visit or a refresh). A re-render keeps the last
                // known result and waits for a click.
                const pageWasOpen = window.__storeSyncPageOpen === true;
                window.__storeSyncPageOpen = true;

                if (!window.__storeSyncPageWatch) {
                    window.__storeSyncPageWatch = true;
                    document.addEventListener('spa:navigated', () => {
                        window.__storeSyncPageOpen = !!document.getElementById('store-sync-status');
                    });
                }

                if (!pageWasOpen || document.readyState === 'loading') {
                    check();
                } else {
                    text.textContent = settledText;
                    paint(settledTone);
                }
            })();
        </script>
    @endpush
</x-app-layout>
