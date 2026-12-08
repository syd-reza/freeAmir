<x-app-layout :title="__('Home')">
    <x-show-message-bags />

    <main class="home-dashboard w-full px-2 pb-6 text-sm sm:px-4 sm:text-base md:px-5 lg:px-6">
        @include('home._header', compact('homeVariant'))

        @include('home._financial-values')

        @include('home._store-overview')

        @include('home._store-sales')

        @include('home._access-sections')
    </main>

    @push('scripts')
        <script>
            window.privateHomeMetric = function (url) {
                // Kept outside the reactive state on purpose: an aborted request
                // must not keep a connection busy while the next page loads.
                let controller = null;

                return {
                    revealed: true,
                    loaded: false,
                    loading: false,
                    error: false,
                    formattedValue: '',
                    unit: '',
                    hideLabel: @js(__('Hide')),
                    showLabel: @js(__('Reveal')),

                    init() {
                        this.revealed = true;
                        this.load();
                    },

                    async toggle() {
                        if (this.revealed) {
                            this.revealed = false;
                            return;
                        }

                        this.revealed = true;
                        if (!this.loaded && !this.loading) {
                            await this.load();
                        }
                    },

                    // The SPA router tears the component down when it swaps the
                    // page; the pending request has to go with it.
                    destroy() {
                        controller?.abort();
                        controller = null;
                    },

                    async load() {
                        controller?.abort();

                        const current = controller = new AbortController();
                        this.loading = true;
                        this.error = false;

                        try {
                            const response = await fetch(url, {
                                cache: 'no-store',
                                signal: current.signal,
                                headers: {
                                    'Accept': 'application/json',
                                    'X-Requested-With': 'XMLHttpRequest',
                                },
                            });

                            if (!response.ok) {
                                throw new Error(`Metric request failed with status ${response.status}`);
                            }

                            const data = await response.json();
                            this.formattedValue = data.formattedValue;
                            this.unit = data.unit;
                            this.loaded = true;
                        } catch (error) {
                            if (error?.name === 'AbortError') {
                                return;
                            }

                            this.error = true;
                        } finally {
                            if (controller === current) {
                                controller = null;
                                this.loading = false;
                            }
                        }
                    },

                    async retry() {
                        await this.load();
                    },

                    reset() {
                        this.revealed = true;
                        this.loaded = false;
                        this.loading = false;
                        this.error = false;
                        this.formattedValue = '';
                        this.unit = '';
                        this.load();
                    },
                };
            };

            window.addEventListener('pageshow', (event) => {
                if (event.persisted) {
                    window.dispatchEvent(new CustomEvent('home-private-reset'));
                }
            });
        </script>
    @endpush
</x-app-layout>
