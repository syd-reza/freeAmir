@isset($storeOverview)
    @if ($storeOverview['count'] > 0)
        <section aria-labelledby="store-overview-title" class="relative overflow-hidden rounded-3xl border border-base-300 bg-base-100 p-5 shadow-sm sm:p-6">
            <div id="home-store-overview-1" aria-hidden="true" class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-success via-info to-primary"></div>

            <div id="home-store-overview-2" class="flex flex-col gap-1 sm:flex-row sm:items-end sm:justify-between">
                <div id="home-store-overview-3">
                    <h2 id="store-overview-title" class="text-base font-bold text-base-content">{{ __('Store overview') }}</h2>
                    <p class="mt-1 text-xs leading-5 text-base-content/55">
                        {{ __('These values come directly from the products synchronized with your website.') }}
                    </p>
                </div>
                <div id="home-store-overview-4" class="mt-2 flex flex-wrap items-center gap-2 sm:mt-0">
                    <a href="{{ route('store-sync.index') }}" class="inline-flex w-fit items-center gap-1.5 rounded-full bg-base-200 px-2.5 py-1 text-xs text-base-content/70 transition hover:bg-base-300">
                        {{ __('Store sync') }}
                        <span aria-hidden="true">{{ app()->isLocale('fa') ? '←' : '→' }}</span>
                    </a>
                    @if ($storeOverview['purchase_price_missing'] > 0)
                        @can('products.index')
                            <a href="{{ route('products.index', ['needs_purchase_price' => 1]) }}"
                                class="inline-flex w-fit items-center gap-1.5 rounded-full bg-warning/15 px-2.5 py-1 text-xs font-medium text-warning transition hover:bg-warning/25">
                                <svg xmlns="http://www.w3.org/2000/svg" class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 6v6l4 2m6-2a10 10 0 1 1-20 0 10 10 0 0 1 20 0Z" />
                                </svg>
                                {{ __('Set purchase prices') }}
                            </a>
                        @endcan
                    @endif
                </div>
            </div>

            <div id="home-store-overview-5" class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-5">
                <div id="home-store-overview-6" class="rounded-2xl border border-base-200 bg-base-100 p-4">
                    <div id="home-store-overview-7" class="text-xs text-base-content/55">{{ __('Store products') }}</div>
                    <div id="home-store-overview-8" class="mt-1 text-xl font-bold text-base-content">{{ localizeNumber($storeOverview['count']) }}</div>
                </div>
                <div id="home-store-overview-9" class="rounded-2xl border border-base-200 bg-base-100 p-4">
                    <div id="home-store-overview-10" class="text-xs text-base-content/55">{{ __('Average site price') }}</div>
                    <div id="home-store-overview-11" class="mt-1 text-xl font-bold text-base-content">{{ formatNumber($storeOverview['average_price']) }}</div>
                </div>
                <div id="home-store-overview-12" class="rounded-2xl border border-base-200 bg-base-100 p-4">
                    <div id="home-store-overview-13" class="text-xs text-base-content/55">{{ __('Lowest site price') }}</div>
                    <div id="home-store-overview-14" class="mt-1 text-xl font-bold text-base-content">{{ formatNumber($storeOverview['min_price']) }}</div>
                </div>
                <div id="home-store-overview-15" class="rounded-2xl border border-base-200 bg-base-100 p-4">
                    <div id="home-store-overview-16" class="text-xs text-base-content/55">{{ __('Highest site price') }}</div>
                    <div id="home-store-overview-17" class="mt-1 text-xl font-bold text-base-content">{{ formatNumber($storeOverview['max_price']) }}</div>
                </div>
                <div id="home-store-overview-18" class="rounded-2xl border border-base-200 bg-base-100 p-4">
                    <div id="home-store-overview-19" class="text-xs text-base-content/55">{{ __('Out of stock on the site') }}</div>
                    <div id="home-store-overview-20" class="mt-1 text-xl font-bold text-base-content">{{ localizeNumber($storeOverview['out_of_stock']) }}</div>
                </div>
            </div>

            <div id="home-store-overview-21" class="mt-3 flex flex-wrap items-center gap-x-5 gap-y-2 text-xs text-base-content/55">
                <span>{{ __('In stock on the site') }}: <strong class="text-base-content">{{ localizeNumber($storeOverview['in_stock']) }}</strong></span>
                <span>{{ __('Stock not published by the site') }}: <strong class="text-base-content">{{ localizeNumber($storeOverview['unknown_stock']) }}</strong></span>
                <span>{{ __('Last sync') }}: <strong class="text-base-content">{{ $storeOverview['last_synced_at'] ? formatDate($storeOverview['last_synced_at'], 'Y/m/d H:i') : __('Never') }}</strong></span>
                @if ($storeOverview['purchase_price_missing'] > 0)
                    <span class="text-warning">
                        {{ __(':count products still need a purchase price; profit reports stay inaccurate until it is filled.', ['count' => localizeNumber($storeOverview['purchase_price_missing'])]) }}
                    </span>
                @endif
            </div>
        </section>
    @endif
@endisset
