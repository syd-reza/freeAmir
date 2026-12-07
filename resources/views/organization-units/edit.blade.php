<x-app-layout :title="__('Edit Organization Unit')">
    <div id="organization-units-edit-1" class="card bg-base-100 shadow-xl">
        <form action="{{ route('hr.organization-units.update', $organizationUnit) }}" method="POST">
            @csrf
            @method('PUT')
            <div id="organization-units-edit-2" class="card-body">
                <h2 class="card-title">{{ __('Edit Organization Unit') }}</h2>
                <x-show-message-bags />

                @include('organization-units.form')

                <div id="organization-units-edit-3" class="card-actions justify-end">
                    <a href="{{ route('hr.organization-units.index') }}" class="btn btn-ghost">{{ __('Cancel') }}</a>
                    <button type="submit" class="btn btn-primary">{{ __('Update') }}</button>
                </div>
            </div>
        </form>
    </div>
</x-app-layout>
