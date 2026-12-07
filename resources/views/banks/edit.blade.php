<x-app-layout :title="__('Edit Bank')">
    <div id="banks-edit-1" class="card bg-base-100 shadow-xl">
        <form action="{{ route('banks.update', $bank) }}" method="POST">
            @csrf
            @method('PUT')
            <div id="banks-edit-2" class="card-body">
                <div id="banks-edit-3" class="card-title">{{ __('Edit bank') }}</div>
                <x-show-message-bags />

                @include('banks.form')
                <div id="banks-edit-4" class="card-actions">
                    <button class="btn btn-primary"> {{ __('Edit') }} </button>
                </div>
            </div>
        </form>
    </div>
</x-app-layout>
