<x-app-layout :title="__('Create Service Group')">
    <div id="servicegroups-create-1" class="card bg-base-100 shadow-xl">
        <form action="{{ route('service-groups.store') }}" method="POST">
            @csrf
            <div id="servicegroups-create-2" class="card-body">
                <h2 class="card-title">{{ __('Add service group') }}</h2>
                <x-show-message-bags/>
                @include('serviceGroups.form')
                <div id="servicegroups-create-3" class="card-actions justify-end">
                    <button type="submit" class="btn btn-primary">{{ __('Create') }}</button>
                </div>
            </div>
        </form>
    </div>
</x-app-layout>
