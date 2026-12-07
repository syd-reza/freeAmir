<x-app-layout :title="__('Edit warehouse')">
    <div id="warehouses-edit-1" class="card bg-base-100 shadow">
        <form method="POST" action="{{ route('warehouses.update', $warehouse) }}">
            @csrf
            @method('PUT')
            <div id="warehouses-edit-2" class="card-body">
                <h1 class="card-title">{{ __('Edit warehouse') }}</h1>
                <x-show-message-bags />
                @include('warehouses.form')
                <div id="warehouses-edit-3" class="card-actions justify-end">
                    <a href="{{ route('warehouses.index') }}" class="btn btn-ghost">{{ __('Cancel') }}</a>
                    <button type="submit" class="btn btn-primary">{{ __('Edit') }}</button>
                </div>
            </div>
        </form>
    </div>
</x-app-layout>
