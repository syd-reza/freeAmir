<x-app-layout :title="__('Edit Services')">
    <div id="services-edit-1" class="card bg-base-100 shadow-xl">
        <form action="{{ route('services.update', $service) }}" method="POST">
            @csrf
            @method('PUT')
            <div id="services-edit-2" class="card-body">
                <div id="services-edit-3" class="card-title">{{ __('Edit service') }}</div>
                <x-show-message-bags />

                @include('services.form')
                <div id="services-edit-4" class="card-actions justify-end">
                    <button class="btn btn-pr"> {{ __('Edit') }} </button>
                </div>
            </div>
        </form>
    </div>
</x-app-layout>
