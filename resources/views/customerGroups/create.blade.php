<x-app-layout :title="__('Create Customer Group')">
    <div id="customergroups-create-1" class="card bg-base-100 shadow-xl">
        <form action="{{ route('customer-groups.store') }}" method="POST">
            @csrf
            <div id="customergroups-create-2" class="card-body">
                <div id="customergroups-create-3" class="card-title">{{ __('Add customer group') }}</div>
                <x-show-message-bags />

                @include('customerGroups.form')
                <div id="customergroups-create-4" class="card-actions">
                    <button type="submit" class="btn btn-success"> {{ __('Create') }} </button>
                </div>
            </div>
        </form>
    </div>
</x-app-layout>
