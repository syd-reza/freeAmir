<x-app-layout :title="__('Investors')">
    <x-show-message-bags />

    <div class="flex flex-wrap items-center justify-between gap-4 px-1 pb-5">
        <div>
            <h1 class="text-xl font-bold text-base-content">{{ __('Investors') }}</h1>
            <p class="mt-0.5 text-sm text-base-content/50">{{ __('Manage investors, their capital and profit share.') }}</p>
        </div>
        <a href="{{ route('investors.create') }}" class="btn btn-primary btn-sm">{{ __('Create investor') }}</a>
    </div>

    <div class="mx-1 mb-4 grid grid-cols-1 gap-4 md:grid-cols-3">
        <div class="card border border-base-200 bg-base-100 shadow-sm">
            <div class="card-body py-4">
                <span class="text-sm text-base-content/60">{{ __('Total invested capital') }}</span>
                <span class="text-2xl font-bold">{{ formatNumber($totalCapital) }}</span>
            </div>
        </div>
        <div class="card border border-base-200 bg-base-100 shadow-sm">
            <div class="card-body py-4">
                <span class="text-sm text-base-content/60">{{ __('Active investors') }}</span>
                <span class="text-2xl font-bold">{{ localizeNumber($investors->where('is_active', true)->count()) }}</span>
            </div>
        </div>
        <div class="card border border-base-200 bg-base-100 shadow-sm">
            <div class="card-body py-4">
                <a href="{{ route('profit-settlements.index') }}" class="link link-primary text-sm">{{ __('Weekly profit settlements') }}</a>
            </div>
        </div>
    </div>

    <div class="mx-1 grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
        @forelse ($investors as $investor)
            @php($initial = mb_substr(trim((string) $investor->name), 0, 1, 'UTF-8'))

            {{-- کارت سرمایه‌گذار، در قالبی شبیه کارت ملی هوشمند --}}
            <article
                class="group relative isolate flex h-full flex-col overflow-hidden rounded-3xl border border-base-300/80 bg-gradient-to-br from-base-100 via-base-100 to-base-200/70 shadow-sm transition duration-200 hover:-translate-y-0.5 hover:border-primary/40 hover:shadow-lg focus-within:border-primary/40">
                <span aria-hidden="true"
                    class="pointer-events-none absolute inset-x-0 top-0 h-1 bg-gradient-to-l from-primary via-primary/40 to-transparent"></span>
                <span aria-hidden="true" class="adla-dots pointer-events-none absolute inset-0 opacity-60"></span>
                <span aria-hidden="true"
                    class="pointer-events-none absolute -top-20 -end-16 h-48 w-48 rounded-full bg-primary/10 blur-2xl"></span>

                <a href="{{ route('investors.show', $investor) }}"
                    class="absolute inset-0 z-20 rounded-3xl focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
                    aria-label="{{ __('View') }} {{ $investor->name }}"></a>

                <div class="relative z-10 flex h-full flex-col gap-3.5 p-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-center gap-2">
                            <span aria-hidden="true"
                                class="flex h-7 w-9 flex-col justify-center gap-[3px] rounded-md border border-warning/40 bg-gradient-to-br from-warning/30 via-warning/10 to-base-100 px-1.5">
                                <span class="block h-px bg-warning/60"></span>
                                <span class="block h-px bg-warning/60"></span>
                                <span class="block h-px bg-warning/60"></span>
                            </span>
                            <span class="text-[11px] font-semibold tracking-wide text-base-content/50">{{ __('Investor') }}</span>
                        </div>
                        <span @class([
                            'badge badge-sm',
                            'badge-success' => $investor->is_active,
                            'badge-ghost' => !$investor->is_active,
                        ])>
                            {{ $investor->is_active ? __('Active') : __('Inactive') }}
                        </span>
                    </div>

                    <div class="flex items-center gap-3">
                        <span aria-hidden="true"
                            class="grid h-14 w-14 shrink-0 place-items-center rounded-2xl border border-base-300 bg-base-100/80 text-xl font-bold text-primary shadow-inner">
                            {{ $initial }}
                        </span>
                        <div class="min-w-0 flex-1">
                            <h2 class="truncate text-lg font-bold leading-7 text-base-content">{{ $investor->name }}</h2>
                            <p class="mt-0.5 flex items-center gap-1.5 text-xs text-base-content/50">
                                <span>{{ __('National ID') }}</span>
                                <span class="font-semibold tabular-nums text-base-content/80" dir="ltr">{{ $investor->national_id ?: '—' }}</span>
                            </p>
                        </div>
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2"
                            stroke="currentColor" aria-hidden="true"
                            class="hidden h-4 w-4 shrink-0 text-base-content/30 transition-transform duration-200 group-hover:-translate-x-0.5 group-hover:text-primary sm:block">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5" />
                        </svg>
                    </div>

                    <dl class="grid grid-cols-2 gap-x-3 gap-y-2 rounded-2xl border border-base-300/70 bg-base-100/70 p-3">
                        <div class="min-w-0">
                            <dt class="text-[10px] font-medium text-base-content/50">{{ __('Phone') }}</dt>
                            <dd class="truncate text-sm font-semibold tabular-nums text-base-content" dir="ltr">{{ $investor->phone ?: '—' }}</dd>
                        </div>
                        <div class="min-w-0">
                            <dt class="text-[10px] font-medium text-base-content/50">{{ __('Profit share percent') }}</dt>
                            <dd class="text-sm font-semibold tabular-nums text-base-content">{{ localizeNumber($investor->share_percent) }}%</dd>
                        </div>
                        <div class="min-w-0">
                            <dt class="text-[10px] font-medium text-base-content/50">{{ __('Capital') }}</dt>
                            <dd class="truncate text-sm font-semibold tabular-nums text-base-content">{{ formatNumber($investor->capital_amount) }}</dd>
                        </div>
                        <div class="min-w-0">
                            <dt class="text-[10px] font-medium text-base-content/50">{{ __('Transactions') }}</dt>
                            <dd class="text-sm font-semibold tabular-nums text-base-content">{{ localizeNumber($investor->capital_transactions_count) }}</dd>
                        </div>
                    </dl>

                    <div class="mt-auto flex items-center justify-between gap-2 border-t border-dashed border-base-300 pt-3">
                        <span class="flex min-w-0 items-center gap-1.5 text-xs font-semibold text-primary/80 transition-colors group-hover:text-primary">
                            {{ __('View') }}
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2"
                                stroke="currentColor" aria-hidden="true" class="h-3.5 w-3.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5" />
                            </svg>
                        </span>

                        <div class="relative z-30 flex shrink-0 items-center gap-1">
                            <a href="{{ route('investors.edit', $investor) }}" class="btn btn-ghost btn-xs rounded-xl text-warning"
                                aria-label="{{ __('Edit') }} {{ $investor->name }}" title="{{ __('Edit') }}">
                                {{ __('Edit') }}
                            </a>
                            <form action="{{ route('investors.destroy', $investor) }}" method="POST"
                                onsubmit="return confirm('{{ __('Are you sure?') }}')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-ghost btn-xs rounded-xl text-error"
                                    aria-label="{{ __('Delete') }} {{ $investor->name }}" title="{{ __('Delete') }}">{{ __('Delete') }}</button>
                            </form>
                        </div>
                    </div>
                </div>
            </article>
        @empty
            <div class="col-span-full rounded-3xl border border-dashed border-base-300 bg-base-100/60 px-4 py-12 text-center">
                <p class="text-sm text-base-content/50">{{ __('No investors have been registered yet.') }}</p>
            </div>
        @endforelse
    </div>
</x-app-layout>
