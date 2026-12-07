<x-platform-layout :title="__('Edit User')">
    <div id="users-edit-1" class="card bg-base-100">
        <div id="users-edit-2" class="card-body">
            <form method="post" action="{{ route('users.update', $user) }}">
                @csrf
                @method('PUT')
                <x-show-message-bags />

                @include('users.form', ['user' => $user])

                <div id="users-edit-3" class="flex justify-end mt-4">
                    <a href="{{ route('users.index') }}" class="btn btn-ghost ml-2">{{ __('Back') }}</a>
                    <button type="submit" class="btn btn-primary">{{ __('Edit') }}</button>
                </div>
            </form>
        </div>
    </div>
</x-platform-layout>
