<x-app-layout :title="__('Create Subject')">
    <div id="subjects-create-1" class="card bg-base-100 shadow-xl">
        <form action="{{ route('subjects.store') }}" method="POST">
            @csrf
            <div id="subjects-create-2" class="card-body">
                <div id="subjects-create-3" class="card-title">{{ __('Add subject') }}</div>
                <x-show-message-bags />

                @include('subjects.form')
                <div id="subjects-create-4" class="mb-6">
                    <button class="btn btn-pr"> {{ __('Create') }} </button>
                </div>
            </div>
        </form>
    </div>
</x-app-layout>
