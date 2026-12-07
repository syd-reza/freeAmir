<x-app-layout :title="__('Create Product')">
    <div id="products-create-1" class="card bg-base-100 shadow-xl">
        <form action="{{ route('products.store') }}" method="POST">
            @csrf
            <div id="products-create-2" class="card-body">
                <h2 class="card-title">{{ __('Add product') }}</h2>
                <x-show-message-bags />

                @include('products.form')
                <div id="products-create-3" class="card-actions justify-end">
                    <button type="submit" class="btn btn-pr"> {{ __('Create') }} </button>
                </div>
            </div>
        </form>
    </div>

</x-app-layout>
