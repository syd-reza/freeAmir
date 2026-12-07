<x-app-layout :title="__('Edit Customer Group')">
    <div id="customergroups-edit-1" class="card bg-base-100 shadow-xl">
        <form action="{{ route('customer-groups.update', $customerGroup) }}" method="POST">
            @csrf
            @method('PUT')
            <div id="customergroups-edit-2" class="card-body">
                <div id="customergroups-edit-3" class="card-title">{{ __('Edit Customer Group') }}</div>
                <x-show-message-bags />

                @include('customerGroups.form')
                <div id="customergroups-edit-4" class="card-actions">
                    <button class="btn btn-success"> {{ __('Edit') }} </button>
                </div>
            </div>
        </form>

    </div>
</x-app-layout>
