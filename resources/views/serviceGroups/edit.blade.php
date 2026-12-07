<x-app-layout :title="__('Edit Service Groups')">
    <div id="servicegroups-edit-1" class="card bg-base-100 shadow-xl">
        <form action="{{ route('service-groups.update', $serviceGroup) }}" method="POST">
            @method('PUT')
            @csrf
            <div id="servicegroups-edit-2" class="card-body">
                <h2 class="card-title">{{ __('Edit service group') }}</h2>
                <x-show-message-bags/>
                @include('serviceGroups.form')
                <div id="servicegroups-edit-3" class="card-actions justify-end">
                    <button type="submit" class="btn btn-primary">{{ __('Edit') }}</button>
                </div>
            </div>
        </form>
    </div>
</x-app-layout>
