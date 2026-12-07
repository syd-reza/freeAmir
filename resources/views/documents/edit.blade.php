<x-app-layout :title="__('Edit accounting document')">
    <div id="documents-edit-1" class="font-bold text-gray-600 py-6 text-2xl">
        <span>
            {{ __('Edit accounting document') }}
        </span>
    </div>
    <div id="documents-edit-2">

        <form action="{{ route('documents.update', $document) }}" method="POST">
            <x-show-message-bags />
            @csrf
            @method('PUT')

            @include('documents.form')

        </form>
    </div>
</x-app-layout>
