<x-app-layout :title="__('Create Product Group')">
    <div id="productgroups-create-1" class="card bg-base-100 shadow-xl">
        <form action="{{ route('product-groups.store') }}" method="POST">
            @csrf
            <div id="productgroups-create-2" class="card-body">
                <h2 class="card-title">{{ __('Add product group') }}</h2>
                <x-show-message-bags />
                @include('productGroups.form')
                <div id="productgroups-create-3" class="card-actions justify-end">
                    <button type="submit" class="btn btn-primary">{{ __('Create') }}</button>
                </div>
            </div>
        </form>
    </div>
</x-app-layout>
