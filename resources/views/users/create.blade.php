<x-platform-layout :title="__('Create User')">
    <div id="users-create-1" class="card bg-base-100">
        <div id="users-create-2" class="card-body">
            <form method="post" action="{{ route('users.store') }}">
                @csrf
                <x-show-message-bags />

                @include('users.form', ['user' => null])

                <div id="users-create-3" class="flex justify-end mt-4">
                    <a href="{{ route('users.index') }}" class="btn btn-ghost ml-2">{{ __('Back') }}</a>
                    <button type="submit" class="btn btn-primary">{{ __('Create') }}</button>
                </div>
            </form>
        </div>
    </div>
</x-platform-layout>
