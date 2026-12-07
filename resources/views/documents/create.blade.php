<x-app-layout :title="__('Registration of accounting document')">
    <div id="documents-create-1" class="font-bold text-gray-600 dark:text-slate-200 py-6 text-2xl">
        <span>
            {{ __('Registration of accounting document') }}
        </span>
    </div>
    <div id="documents-create-2">

        <form action="{{ route('documents.store') }}" method="POST" id="documentForm">
            <x-show-message-bags />
            @csrf
            @include('documents.form')



        </form>
    </div>
</x-app-layout>
