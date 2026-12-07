<x-app-layout :title="__('Edit Config')">
    <div id="configs-edit-1" class="card bg-base-100 shadow-xl">
        <form action="{{ route('configs.update', $config->id) }}" method="POST">
            @csrf
            @method('PUT')

            <div id="configs-edit-2" class="card-body">
                <div id="configs-edit-3" class="card-title">{{ __('Edit Config') }}</div>
                <x-show-message-bags />

                @include('configs.form')

                <div id="configs-edit-4" class="mb-6">
                    <button class="btn btn-pr"> {{ __('Edit') }} </button>
                </div>
            </div>
        </form>
    </div>
</x-app-layout>
