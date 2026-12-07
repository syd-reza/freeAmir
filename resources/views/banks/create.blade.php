<x-app-layout :title="__('Create Bank')">
    <div id="banks-create-1" class="card bg-base-100 shadow-xl">
        <form action="{{ route('banks.store') }}" method="POST">
            @csrf
            <div id="banks-create-2" class="card-body">
                <div id="banks-create-3" class="card-title">{{ __('Add Bank') }}</div>
                <x-show-message-bags />

                @include('banks.form')
                <div id="banks-create-4" class="card-actions">
                    <button type="submit" class="btn btn-primary"> {{ __('Create') }} </button>
                </div>
            </div>
        </form>
    </div>
</x-app-layout>
