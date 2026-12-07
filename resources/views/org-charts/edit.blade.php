<x-app-layout :title="__('Edit Organization Chart Node')">
    <div id="org-charts-edit-1" class="card bg-base-100 shadow-xl">
        <form action="{{ route('hr.org-charts.update', $orgChart) }}" method="POST">
            @csrf
            @method('PUT')
            <div id="org-charts-edit-2" class="card-body">
                <h2 class="card-title">{{ __('Edit Node') }}</h2>
                <x-show-message-bags />

                @include('org-charts.form')

                <div id="org-charts-edit-3" class="card-actions justify-end">
                    <a href="{{ route('hr.org-charts.index') }}" class="btn btn-ghost">{{ __('Cancel') }}</a>
                    <button type="submit" class="btn btn-primary">{{ __('Update') }}</button>
                </div>
            </div>
        </form>
    </div>
</x-app-layout>
