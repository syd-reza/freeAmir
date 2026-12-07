<x-app-layout :title="__('Edit Work Site')">
    <div id="work-sites-edit-1" class="card bg-base-100 shadow-xl">
        <form action="{{ route('salary.work-sites.update', $workSite) }}" method="POST">
            @csrf
            @method('PUT')
            <div id="work-sites-edit-2" class="card-body">
                <h2 class="card-title">{{ __('Edit Work Site') }}</h2>
                <x-show-message-bags />

                @include('work-sites.form')

                <div id="work-sites-edit-3" class="card-actions justify-end">
                    <a href="{{ route('salary.work-sites.index') }}" class="btn btn-ghost">{{ __('Cancel') }}</a>
                    <button type="submit" class="btn btn-primary">{{ __('Update') }}</button>
                </div>
            </div>
        </form>
    </div>
</x-app-layout>
