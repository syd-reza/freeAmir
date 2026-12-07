<x-app-layout :title="__('Create Service')">
    <div id="services-create-1" class="card bg-base-100 shadow-xl">
        <form action="{{ route('services.store') }}" method="POST">
            @csrf
            <div id="services-create-2" class="card-body">
                <h2 class="card-title">{{ __('Add service') }}</h2>
                <x-show-message-bags />

                @include('services.form')
                <div id="services-create-3" class="card-actions justify-end">
                    <button type="submit" class="btn btn-pr"> {{ __('Create') }} </button>
                </div>
            </div>
        </form>
    </div>

</x-app-layout>
