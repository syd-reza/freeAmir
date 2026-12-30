<x-app-layout :title="__('My investments') . ' - ' . $investor->name">
    <x-show-message-bags />

    <div id="investor-portal-dashboard-1" class="flex flex-wrap items-center justify-between gap-4 px-1 pb-5">
        <div id="investor-portal-dashboard-2">
            <h1 class="text-xl font-bold text-base-content">{{ __('My investments') }}</h1>
            <p class="mt-0.5 text-sm text-base-content/50">{{ $investor->name }}</p>
        </div>
        <span @class([
            'badge badge-sm',
            'badge-success' => $investor->is_active,
            'badge-ghost' => ! $investor->is_active,
        ])>
            {{ $investor->is_active ? __('Active') : __('Inactive') }}
        </span>
    </div>

    <div id="investor-portal-dashboard-3" class="mx-1 grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-4">
        <div id="investor-portal-dashboard-4" class="card border border-base-200 bg-base-100 shadow-sm">
            <div id="investor-portal-dashboard-5" class="card-body py-4">
                <span class="text-sm text-base-content/60">{{ __('Current capital') }}</span>
                <span class="text-2xl font-bold">{{ formatNumber($investor->capital_amount) }}</span>
            </div>
        </div>
        <div id="investor-portal-dashboard-6" class="card border border-base-200 bg-base-100 shadow-sm">
            <div id="investor-portal-dashboard-7" class="card-body py-4">
                <span class="text-sm text-base-content/60">{{ __('Investment profit') }}</span>
                <span @class(['text-2xl font-bold', 'text-error' => $totals['profit_in_period'] < 0])>{{ formatNumber($totals['profit_in_period']) }}</span>
            </div>
        </div>
        <div id="investor-portal-dashboard-8" class="card border border-base-200 bg-base-100 shadow-sm">
            <div id="investor-portal-dashboard-9" class="card-body py-4">
                <span class="text-sm text-base-content/60">{{ __('Remaining inventory value') }}</span>
                <span class="text-2xl font-bold">{{ formatNumber($totals['remaining_value']) }}</span>
            </div>
        </div>
        <div id="investor-portal-dashboard-10" class="card border border-base-200 bg-base-100 shadow-sm">
            <div id="investor-portal-dashboard-11" class="card-body py-4">
                <span class="text-sm text-base-content/60">{{ __('Sales revenue in period') }}</span>
                <span class="text-2xl font-bold">{{ formatNumber($totals['revenue_in_period']) }}</span>
            </div>
        </div>
    </div>

    <div id="investor-portal-dashboard-12" class="card mx-1 mt-4 border border-base-200 bg-base-100 shadow-sm">
        <div id="investor-portal-dashboard-13" class="card-body p-0">
            <h2 class="px-4 pt-4 text-base font-bold">{{ __('Investment history') }}</h2>
            <div id="investor-portal-dashboard-14" class="overflow-auto">
                <table class="table w-full">
                    <thead>
                        <tr>
                            <th class="px-4 py-3">{{ __('Date') }}</th>
                            <th class="px-4 py-3">{{ __('Type') }}</th>
                            <th class="px-4 py-3">{{ __('Investment amount') }}</th>
                            <th class="px-4 py-3">{{ __('Profit') }}</th>
                            <th class="px-4 py-3">{{ __('Description') }}</th>
                            <th class="px-4 py-3">{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($investor->capitalTransactions as $transaction)
                            @php($capitalProfit = $capitalProfits->get($transaction->id))
                            @php($isInvestment = $transaction->type === 'deposit')
                            <tr>
                                <td class="px-4 py-3">{{ formatDate($transaction->date) }}</td>
                                <td class="px-4 py-3">{{ $transaction->typeLabel() }}</td>
                                <td class="px-4 py-3">{{ formatNumber($transaction->amount) }}</td>
                                <td class="px-4 py-3">
                                    @if ($capitalProfit)
                                        <span @class(['text-error' => $capitalProfit['profit'] < 0])>{{ formatNumber($capitalProfit['profit']) }}</span>
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="px-4 py-3">{{ $transaction->description }}</td>
                                <td class="px-4 py-3">
                                    @if ($isInvestment)
                                        <a href="{{ route('investor-portal.capital', $transaction) }}" class="btn btn-xs btn-info">
                                            {{ __('View investment details') }}
                                        </a>
                                    @else
                                        —
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-8 text-center text-base-content/50">{{ __('No capital transactions yet.') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
