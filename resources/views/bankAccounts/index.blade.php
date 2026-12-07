<x-app-layout :title="__('Bank Accounts')">
    <x-show-message-bags />
    <div id="bankaccounts-index-1" class="card bg-base-100 shadow-xl">
        <div id="bankaccounts-index-2" class="card-body">
            <div id="bankaccounts-index-3" class="flex items-center gap-2">
                <h1 class="text-xl font-bold text-base-content">{{ __('Bank Accounts') }}</h1>
                <x-user-guide-link source="management/finance/bank-accounts/bank-accounts.md" />
            </div>
            <x-section-tabs :tabs="[
                ['label' => __('Bank Accounts'), 'href' => route('bank-accounts.index'), 'pattern' => 'bank-accounts.*', 'permission' => 'bank-accounts.index'],
                ['label' => __('Banks'), 'href' => route('banks.index'), 'pattern' => 'banks.*', 'permission' => 'banks.index'],
            ]" />
            <div id="bankaccounts-index-4" class="card-actions">
                <x-closed-year-action-link :fiscal-year-closed="$fiscalYearClosed" href="{{ route('bank-accounts.create') }}" class="btn btn-primary">{{ __('Create Bank Account') }}</x-closed-year-action-link>
            </div>
            <div id="bankaccounts-index-5" class="overflow-auto">
                <table class="table w-full mt-4">
                    <thead>
                        <tr>
                            <th class="px-4 py-2">{{ __('Account name') }}</th>
                            <th class="px-4 py-2">{{ __('Account number') }}</th>
                            <th class="px-4 py-2">{{ __('Account owner') }}</th>
                            <th class="px-4 py-2">{{ __('Account type') }}</th>
                            <th class="px-4 py-2">{{ __('IBAN') }}</th>
                            <th class="px-4 py-2">{{ __('Bank name') }}</th>
                            <th class="px-4 py-2">{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody>

                        @foreach ($bankAccounts as $bankAccount)
                            <tr>
                                <td class="px-4 py-2">
                                    <a href="{{ route('bank-accounts.show', $bankAccount) }}">{{ $bankAccount->name }}</a>
                                </td>
                                <td class="px-4 py-2">{{ $bankAccount->number }}</td>
                                <td class="px-4 py-2">{{ $bankAccount->owner }}</td>
                                <td class="px-4 py-2">{{ $bankAccount->type?->label() }}</td>
                                <td class="px-4 py-2">{{ $bankAccount->iban ?? '-' }}</td>
                                <td class="px-4 py-2">{{ $bankAccount->bank ? $bankAccount->bank->name : '' }}</td>
                                <td class="px-4 py-2">
                                    <div id="bankaccounts-index-6" class="inline-flex gap-2">
                                        <a href="{{ route('bank-accounts.show', $bankAccount) }}"
                                            class="btn btn-sm btn-info">{{ __('View') }}</a>
                                        <x-closed-year-action-link :fiscal-year-closed="$fiscalYearClosed" href="{{ route('bank-accounts.edit', $bankAccount) }}"
                                            class="btn btn-sm btn-info">{{ __('Edit') }}</x-closed-year-action-link>
                                        <form action="{{ route('bank-accounts.destroy', $bankAccount) }}" method="POST" data-confirm="{{ __('Are you sure?') }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-error" @disabled($fiscalYearClosed) title="{{ $fiscalYearClosed ? __('This fiscal year is already closed.') : '' }}">{{ __('Delete') }}</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {!! $bankAccounts->links() !!}
        </div>
    </div>
</x-app-layout>
