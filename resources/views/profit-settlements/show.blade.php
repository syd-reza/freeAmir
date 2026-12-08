<x-app-layout :title="__('Weekly settlement') . ' ' . $settlement->documentNumber()">
    <x-show-message-bags />

    <div id="profit-settlements-show-1" class="flex flex-wrap items-center justify-between gap-4 px-1 pb-5">
        <div id="profit-settlements-show-2">
            <h1 class="text-xl font-bold text-base-content">{{ __('Weekly settlement') }} {{ $settlement->documentNumber() }}</h1>
            <p class="mt-0.5 text-sm text-base-content/50">
                {{ formatDate($settlement->week_start) }} - {{ formatDate($settlement->week_end) }}
                <span class="badge badge-sm badge-ghost">{{ $settlement->statusLabel() }}</span>
            </p>
        </div>
        <div id="profit-settlements-show-3" class="flex flex-wrap gap-2">
            <a href="{{ route('profit-settlements.index') }}" class="btn btn-ghost btn-sm">{{ __('Back') }}</a>
            <a href="{{ route('profit-settlements.print', [$settlement, 'team']) }}" target="_blank" class="btn btn-outline btn-sm">{{ __('Team invoice') }}</a>
            <a href="{{ route('profit-settlements.print', [$settlement, 'investor']) }}" target="_blank" class="btn btn-outline btn-sm">{{ __('Investor invoice') }}</a>
            @if ($settlement->status === 'draft')
                <form action="{{ route('profit-settlements.confirm', $settlement) }}" method="POST">
                    @csrf
                    <button type="submit" class="btn btn-primary btn-sm">{{ __('Confirm') }}</button>
                </form>
            @elseif ($settlement->status === 'confirmed')
                <form action="{{ route('profit-settlements.mark-paid', $settlement) }}" method="POST">
                    @csrf
                    <button type="submit" class="btn btn-success btn-sm">{{ __('Mark as paid') }}</button>
                </form>
            @endif
            @if ($settlement->status === 'draft')
                <form action="{{ route('profit-settlements.store') }}" method="POST">
                    @csrf
                    <input type="hidden" name="week_start" value="{{ convertToJalali($settlement->week_start) }}">
                    <button type="submit" class="btn btn-warning btn-sm">{{ __('Recalculate') }}</button>
                </form>
            @endif
        </div>
    </div>

    <div id="profit-settlements-show-4" class="mx-1 grid grid-cols-1 gap-4 md:grid-cols-3">
        <div id="profit-settlements-show-5" class="card border border-base-200 bg-base-100 shadow-sm">
            <div id="profit-settlements-show-6" class="card-body py-4">
                <span class="text-sm text-base-content/60">{{ __('Sales revenue') }}</span>
                <span class="text-2xl font-bold">{{ formatNumber($settlement->sales_revenue) }}</span>
            </div>
        </div>
        <div id="profit-settlements-show-7" class="card border border-base-200 bg-base-100 shadow-sm">
            <div id="profit-settlements-show-8" class="card-body py-4">
                <span class="text-sm text-base-content/60">{{ __('Cost of goods') }}</span>
                <span class="text-2xl font-bold">{{ formatNumber($settlement->sales_cost) }}</span>
            </div>
        </div>
        <div id="profit-settlements-show-9" class="card border border-base-200 bg-base-100 shadow-sm">
            <div id="profit-settlements-show-10" class="card-body py-4">
                <span class="text-sm text-base-content/60">{{ __('Gross profit') }}</span>
                <span class="text-2xl font-bold">{{ formatNumber($settlement->gross_profit) }}</span>
            </div>
        </div>
    </div>

    <div id="profit-settlements-show-11" class="card mx-1 mt-4 border border-base-200 bg-base-100 shadow-sm">
        <div id="profit-settlements-show-12" class="card-body p-0">
            <h2 class="px-4 pt-4 text-base font-bold">{{ __('Profit split') }}</h2>
            <div id="profit-settlements-show-13" class="overflow-auto">
                <table class="table w-full">
                    <thead>
                        <tr>
                            <th class="px-4 py-3">{{ __('Party') }}</th>
                            <th class="px-4 py-3">{{ __('Share') }}</th>
                            <th class="px-4 py-3">{{ __('VAT') }}</th>
                            <th class="px-4 py-3">{{ __('Payable') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td class="px-4 py-3">{{ __('Team') }} ({{ localizeNumber($settlement->team_percent) }}%)</td>
                            <td class="px-4 py-3">{{ formatNumber($settlement->team_share) }}</td>
                            <td class="px-4 py-3">{{ formatNumber($settlement->team_vat) }}</td>
                            <td class="px-4 py-3 font-semibold">{{ formatNumber($settlement->totalTeamPayable()) }}</td>
                        </tr>
                        <tr>
                            <td class="px-4 py-3">{{ __('Investor') }} ({{ localizeNumber(100 - (float) $settlement->team_percent) }}%)</td>
                            <td class="px-4 py-3">{{ formatNumber($settlement->investor_share) }}</td>
                            <td class="px-4 py-3">{{ formatNumber($settlement->investor_vat) }}</td>
                            <td class="px-4 py-3 font-semibold">{{ formatNumber($settlement->totalInvestorPayable()) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <p class="px-4 pb-4 text-xs text-base-content/50">{{ __('VAT rate') }}: {{ localizeNumber($settlement->vat_percent) }}%</p>
        </div>
    </div>

    <div id="profit-settlements-show-14" class="card mx-1 mt-4 border border-base-200 bg-base-100 shadow-sm">
        <div id="profit-settlements-show-15" class="card-body p-0">
            <h2 class="px-4 pt-4 text-base font-bold">{{ __('Investor allocation') }}</h2>
            <div id="profit-settlements-show-16" class="overflow-auto">
                <table class="table w-full">
                    <thead>
                        <tr>
                            <th class="px-4 py-3">{{ __('Name') }}</th>
                            <th class="px-4 py-3">{{ __('Share percent') }}</th>
                            <th class="px-4 py-3">{{ __('Amount') }}</th>
                            <th class="px-4 py-3">{{ __('VAT') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($investors as $investor)
                            <tr>
                                <td class="px-4 py-3">{{ $investor->name }}</td>
                                <td class="px-4 py-3">{{ localizeNumber($investor->share_percent) }}%</td>
                                <td class="px-4 py-3">{{ formatNumber($investor->allocated_share) }}</td>
                                <td class="px-4 py-3">{{ formatNumber($investor->allocated_vat) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-4 py-6 text-center text-base-content/50">{{ __('Register an investor so the profit share can be allocated.') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div id="profit-settlements-show-18" class="card mx-1 mt-4 border border-base-200 bg-base-100 shadow-sm">
        <div id="profit-settlements-show-19" class="card-body p-0">
            <div id="profit-settlements-show-20" class="flex flex-wrap items-center justify-between gap-2 px-4 pt-4">
                <h2 class="text-base font-bold">{{ __('Profit deposits') }}</h2>
                <p class="text-xs text-base-content/60">
                    {{ __('Paid total') }}: <span class="font-semibold">{{ formatNumber($paidTotal) }}</span>
                    · {{ __('Remaining') }}: <span class="font-semibold">{{ formatNumber($remainingTotal) }}</span>
                </p>
            </div>

            <form action="{{ route('profit-settlements.deposit', $settlement) }}" method="POST"
                class="grid grid-cols-1 items-end gap-3 px-4 pt-3 md:grid-cols-2 xl:grid-cols-4">
                @csrf
                <label class="form-control w-full">
                    <span class="label">{{ __('Party') }}</span>
                    <select name="party" class="select select-bordered w-full">
                        <option value="team" @selected(old('party', 'team') === 'team')>{{ __('Team') }}</option>
                        <option value="investor" @selected(old('party') === 'investor')>{{ __('Investor') }}</option>
                    </select>
                    @error('party')
                        <span class="label text-xs text-rose-700">{{ $message }}</span>
                    @enderror
                </label>

                <label class="form-control w-full">
                    <span class="label">{{ __('Investor') }}</span>
                    <select name="investor_id" class="select select-bordered w-full">
                        <option value="">-</option>
                        @foreach ($investors as $investor)
                            <option value="{{ $investor->id }}" @selected((string) old('investor_id') === (string) $investor->id)>{{ $investor->name }}</option>
                        @endforeach
                    </select>
                    @error('investor_id')
                        <span class="label text-xs text-rose-700">{{ $message }}</span>
                    @enderror
                </label>

                <x-input name="amount" title="{{ __('Amount') }}" :value="old('amount')" placeholder="0" />
                <x-input name="reference" title="{{ __('Deposit reference') }}" :value="old('reference')" />

                <x-input name="paid_date" title="{{ __('Deposit date (Jalali)') }}" :value="old('paid_date', convertToJalali(now()))" placeholder="1405/08/25" />
                <x-input name="paid_time" type="time" title="{{ __('Deposit time') }}" :value="old('paid_time', now()->format('H:i'))" />

                <x-input name="source_account_name" title="{{ __('Source account name') }}" :value="old('source_account_name')" />
                <x-input name="source_account_number" title="{{ __('Source card, SHEBA or account number') }}" :value="old('source_account_number')" />
                <x-input name="destination_account_name" title="{{ __('Destination account name') }}" :value="old('destination_account_name')" />
                <x-input name="destination_account_number" title="{{ __('Destination card, SHEBA or account number') }}" :value="old('destination_account_number')" />

                <div id="profit-settlements-show-21" class="md:col-span-2 xl:col-span-4">
                    <button type="submit" class="btn btn-primary btn-sm">{{ __('Record deposit') }}</button>
                </div>
            </form>

            <div id="profit-settlements-show-22" class="overflow-auto pt-3">
                <table class="table w-full">
                    <thead>
                        <tr>
                            <th class="px-4 py-3">{{ __('Date') }}</th>
                            <th class="px-4 py-3">{{ __('Time') }}</th>
                            <th class="px-4 py-3">{{ __('Party') }}</th>
                            <th class="px-4 py-3">{{ __('Amount') }}</th>
                            <th class="px-4 py-3">{{ __('Deposit reference') }}</th>
                            <th class="px-4 py-3">{{ __('Source account') }}</th>
                            <th class="px-4 py-3">{{ __('Destination account') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($payments as $payment)
                            <tr>
                                <td class="px-4 py-3">{{ formatDate($payment->paid_at) }}</td>
                                <td class="px-4 py-3" dir="ltr">{{ $payment->paid_at?->format('H:i') }}</td>
                                <td class="px-4 py-3">
                                    {{ $payment->partyLabel() }}
                                    @if ($payment->investor)
                                        <span class="block text-xs text-base-content/50">{{ $payment->investor->name }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 font-semibold">{{ formatNumber($payment->amount) }}</td>
                                <td class="px-4 py-3" dir="ltr">{{ $payment->reference }}</td>
                                <td class="px-4 py-3">
                                    {{ $payment->source_account_name }}
                                    <span class="block text-xs text-base-content/50" dir="ltr">{{ $payment->source_account_number }}</span>
                                </td>
                                <td class="px-4 py-3">
                                    {{ $payment->destination_account_name }}
                                    <span class="block text-xs text-base-content/50" dir="ltr">{{ $payment->destination_account_number }}</span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-6 text-center text-base-content/50">{{ __('No deposits have been recorded yet.') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    @if ($settlement->notes)
        <div id="profit-settlements-show-17" class="mx-1 mt-4 rounded-lg bg-base-200/60 p-4 text-sm">{{ $settlement->notes }}</div>
    @endif
</x-app-layout>
