<x-app-layout :title="__('Create Bank Account')">
    <div id="bankaccounts-create-1" class="card bg-base-100 shadow-xl">
        <form action="{{ route('bank-accounts.store') }}" method="POST">
            @csrf
            <div id="bankaccounts-create-2" class="card-body">
                <div id="bankaccounts-create-3" class="card-title">{{ __('Add bank account') }}</div>
                <x-show-message-bags />

                @include('bankAccounts.form')
                <div id="bankaccounts-create-4" class="card-actions">
                    <button type="submit" class="btn btn-pr"> {{ __('Create') }} </button>
                </div>
            </div>
        </form>
    </div>
</x-app-layout>
