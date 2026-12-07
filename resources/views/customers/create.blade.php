<x-app-layout :title="__('Create Customer')">
    <div id="customers-create-1" class="card-title">{{ __('Create Customer') }}</div>
    <form action="{{ route('customers.store') }}" method="POST" class="relative">
        <div id="customers-create-2" class="card bg-base-100 shadow-xl rounded-xl">

            @csrf
            <div id="customers-create-3" class="card-body p-4  ">

                <x-show-message-bags />

                @include('customers.form')
                <div id="customers-create-4" class="flex justify-end">
                    <button type="submit" class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded">
                        {{ __('Create') }}
                    </button>
                </div>
            </div>
        </div>

    </form>
</x-app-layout>
