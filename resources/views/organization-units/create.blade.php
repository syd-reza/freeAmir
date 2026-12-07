<x-app-layout :title="__('Create Organization Unit')">
    <div id="organization-units-create-1" class="card bg-base-100 shadow-xl">
        <form action="{{ route('hr.organization-units.store') }}" method="POST">
            @csrf
            <div id="organization-units-create-2" class="card-body">
                <h2 class="card-title">{{ __('Create Organization Unit') }}</h2>
                <x-show-message-bags />

                @include('organization-units.form')

                <div id="organization-units-create-3" class="card-actions justify-end">
                    <a href="{{ route('hr.organization-units.index') }}" class="btn btn-ghost">{{ __('Cancel') }}</a>
                    <button type="submit" class="btn btn-primary">{{ __('Create') }}</button>
                </div>
            </div>
        </form>
    </div>
</x-app-layout>
