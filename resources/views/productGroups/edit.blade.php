<x-app-layout :title="__('Edit Product Groups')">
    <div id="productgroups-edit-1" class="card bg-base-100 shadow-xl">
        <form action="{{ route('product-groups.update', $productGroup) }}" method="POST">
            @method('PUT')
            @csrf
            <div id="productgroups-edit-2" class="card-body">
                <h2 class="card-title">{{ __('Edit product group') }}</h2>
                <x-show-message-bags />
                @include('productGroups.form')
                <div id="productgroups-edit-3" class="card-actions justify-end">
                    <button type="submit" class="btn btn-primary">{{ __('Edit') }}</button>
                </div>
            </div>
        </form>
    </div>
</x-app-layout>
