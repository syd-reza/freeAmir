<x-app-layout :title="__('Edit Products')">
    <div id="products-edit-1" class="card bg-base-100 shadow-xl">
        <form action="{{ route('products.update', $product) }}" method="POST">
            @csrf
            @method('PUT')
            <div id="products-edit-2" class="card-body">
                <div id="products-edit-3" class="card-title">{{ __('Edit product') }}</div>
                <x-show-message-bags />

                @include('products.form')
                <div id="products-edit-4" class="card-actions justify-end">
                    <button class="btn btn-pr"> {{ __('Edit') }} </button>
                </div>
            </div>
        </form>
    </div>
</x-app-layout>
