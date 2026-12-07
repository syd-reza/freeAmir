<x-app-layout :title="__('Edit bank account')">
    <div id="bankaccounts-edit-1" class="card bg-base-100 shadow-xl">
        <form action="{{ route('bank-accounts.update', $bankAccount) }}" method="POST">
            @csrf
            @method('PUT')
            <div id="bankaccounts-edit-2" class="card-body">
                <div id="bankaccounts-edit-3" class="card-title">{{ __('Edit bank account') }}</div>
                <x-show-message-bags />

                @include('bankAccounts.form')
                <div id="bankaccounts-edit-4" class="card-actions">
                    <button class="btn btn-pr"> {{ __('Edit') }} </button>
                </div>
            </div>
        </form>
    </div>
</x-app-layout>
