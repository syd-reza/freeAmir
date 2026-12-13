<x-app-layout :title="__('Investor') . ' - ' . $investor->name">
    <x-show-message-bags />

    <div id="investors-show-1" class="flex flex-wrap items-center justify-between gap-4 px-1 pb-5">
        <div id="investors-show-2">
            <h1 class="text-xl font-bold text-base-content">{{ $investor->name }}</h1>
            <p class="mt-0.5 text-sm text-base-content/50">{{ __('Investment history') }}</p>
        </div>
        <div id="investors-show-3" class="flex flex-wrap gap-2">
            <button type="button" class="btn btn-primary btn-sm"
                onclick="document.getElementById('capital-transaction-modal').showModal()">{{ __('Record capital transaction') }}</button>
            <a href="{{ route('investors.index') }}" class="btn btn-ghost btn-sm">{{ __('Back') }}</a>
            <a href="{{ route('investors.edit', $investor) }}" class="btn btn-warning btn-sm">{{ __('Edit') }}</a>
        </div>
    </div>

    <div id="investors-show-4" class="mx-1 grid grid-cols-1 gap-4 md:grid-cols-3">
        <div id="investors-show-5" class="card border border-base-200 bg-base-100 shadow-sm">
            <div id="investors-show-6" class="card-body py-4">
                <span class="text-sm text-base-content/60">{{ __('Current capital') }}</span>
                <span class="text-2xl font-bold">{{ formatNumber($investor->capital_amount) }}</span>
            </div>
        </div>
        <div id="investors-show-7" class="card border border-base-200 bg-base-100 shadow-sm">
            <div id="investors-show-8" class="card-body py-4">
                <span class="text-sm text-base-content/60">{{ __('Profit share percent') }}</span>
                <span class="text-2xl font-bold">{{ localizeNumber($investor->share_percent) }}%</span>
            </div>
        </div>
        <div id="investors-show-9" class="card border border-base-200 bg-base-100 shadow-sm">
            <div id="investors-show-10" class="card-body py-4">
                <span class="text-sm text-base-content/60">{{ __('Phone') }}</span>
                <span class="text-lg font-semibold" dir="ltr">{{ $investor->phone ?: '-' }}</span>
            </div>
        </div>
    </div>

    <div id="investors-show-11" class="card mx-1 mt-4 border border-base-200 bg-base-100 shadow-sm">
        <div id="investors-show-12" class="card-body p-0">
            <h2 class="px-4 pt-4 text-base font-bold">{{ __('Investment history') }}</h2>
            <div id="investors-show-13" class="overflow-auto">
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
                            <tr @class([
                                'cursor-pointer transition-colors hover:bg-base-200/60' => $isInvestment,
                            ])
                                @if ($isInvestment)
                                    onclick="window.location.href = '{{ route('investors.capital', [$investor, $transaction]) }}'"
                                @endif>
                                <td class="px-4 py-3">{{ formatDate($transaction->date) }}</td>
                                <td class="px-4 py-3">{{ $transaction->typeLabel() }}</td>
                                <td class="px-4 py-3">{{ formatNumber($transaction->amount) }}</td>
                                <td class="px-4 py-3">
                                    @if ($capitalProfit)
                                        <span @class(['text-error' => $capitalProfit['profit'] < 0])>{{ formatNumber($capitalProfit['profit']) }}</span>
                                    @else
                                        -
                                    @endif
                                </td>
                                <td class="px-4 py-3">{{ $transaction->description }}</td>
                                <td class="px-4 py-3" onclick="event.stopPropagation()">
                                    <div id="investors-show-14" class="flex items-center justify-end gap-1">
                                        @if ($isInvestment)
                                            <span class="tooltip" data-tip="{{ __('View investment details') }}">
                                                <a href="{{ route('investors.capital', [$investor, $transaction]) }}"
                                                    class="btn btn-ghost btn-circle btn-xs text-info"
                                                    aria-label="{{ __('View investment details') }}">
                                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                                        stroke-width="1.8" stroke="currentColor" aria-hidden="true" class="h-4 w-4">
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                            d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                                    </svg>
                                                </a>
                                            </span>
                                        @endif
                                        @php($invoiceCount = (int) ($invoiceCounts[$transaction->id] ?? 0))
                                        <form action="{{ route('investors-capital.destroy', [$investor, $transaction]) }}{{ $invoiceCount > 0 ? '?confirm=1' : '' }}" method="POST"
                                            data-confirm="{{ $invoiceCount > 0
                                                ? __('This investment has :count purchase invoices. They will stay without any investment. Are you sure?', ['count' => localizeNumber($invoiceCount)])
                                                : __('Are you sure?') }}">
                                            @csrf
                                            @method('DELETE')
                                            <span class="tooltip" data-tip="{{ __('Delete') }}">
                                                <button type="submit" class="btn btn-ghost btn-circle btn-xs text-error"
                                                    aria-label="{{ __('Delete') }}">
                                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                                        stroke-width="1.8" stroke="currentColor" aria-hidden="true" class="h-4 w-4">
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                            d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                                                    </svg>
                                                </button>
                                            </span>
                                        </form>
                                    </div>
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

    <dialog id="capital-transaction-modal" class="modal">
        <div id="investors-show-15" class="modal-box max-w-2xl">
            <form method="dialog">
                <button class="btn btn-sm btn-circle btn-ghost absolute end-3 top-3" aria-label="{{ __('Close') }}">✕</button>
            </form>

            <h3 class="text-lg font-bold">{{ __('Record capital transaction') }}</h3>
            <p class="mt-1 text-sm text-base-content/60">{{ __('Current capital') }}: {{ formatNumber($investor->capital_amount) }}</p>

            <form action="{{ route('investors-capital.store', $investor) }}" method="POST" class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-2">
                @csrf
                <label class="fieldset">
                    <span class="label">{{ __('Type') }}</span>
                    <select name="type" class="select select-bordered w-full">
                        <option value="deposit" @selected(old('type') === 'deposit')>{{ __('Capital deposit') }}</option>
                        <option value="withdraw" @selected(old('type') === 'withdraw')>{{ __('Capital withdrawal') }}</option>
                    </select>
                </label>
                <x-input name="amount" title="{{ __('Amount') }}" :value="old('amount')" placeholder="0" />
                <x-input name="date" title="{{ __('Date (Jalali)') }}" :value="old('date')" placeholder="1405/08/25" />
                <x-input name="description" title="{{ __('Description') }}" :value="old('description')" placeholder="{{ __('Optional') }}" />
                <div id="investors-show-16" class="modal-action md:col-span-2">
                    <button type="button" class="btn btn-sm lg:btn-md"
                        onclick="document.getElementById('capital-transaction-modal').close()">{{ __('Cancel') }}</button>
                    <button type="submit" class="btn btn-sm lg:btn-md btn-primary">{{ __('Save') }}</button>
                </div>
            </form>
        </div>
        <form method="dialog" class="modal-backdrop">
            <button aria-label="{{ __('Close') }}"></button>
        </form>
    </dialog>

    @if ($errors->any())
        @push('scripts')
            <script>
                document.getElementById('capital-transaction-modal')?.showModal();
            </script>
        @endpush
    @endif
</x-app-layout>
