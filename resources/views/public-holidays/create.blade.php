<x-app-layout :title="__('Create Public Holiday')">
    <div id="public-holidays-create-1" class="card bg-base-100 shadow-xl">
        <form action="{{ route('salary.public-holidays.store') }}" method="POST">
            @csrf
            <div id="public-holidays-create-2" class="card-body">
                <h2 class="card-title">{{ __('Add Public Holiday') }}</h2>
                <x-show-message-bags />

                @include('public-holidays.form')

                <div id="public-holidays-create-3" class="card-actions justify-end">
                    <a href="{{ route('salary.public-holidays.index') }}" class="btn btn-ghost">{{ __('Cancel') }}</a>
                    <button type="submit" class="btn btn-primary">{{ __('Create') }}</button>
                </div>
            </div>
        </form>
    </div>
</x-app-layout>
