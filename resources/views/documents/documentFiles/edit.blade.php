<x-app-layout :title="__('Edit Document File')">
    <div id="documents-documentfiles-edit-1" class="card bg-base-100 shadow-xl">
        <form action="{{ route('documents.files.update', [$document->id, $documentFile]) }}" method="POST"
            enctype="multipart/form-data">
            @csrf
            @method('PUT')
            <div id="documents-documentfiles-edit-2" class="card-body">
                <h2 class="card-title">{{ __('Edit Document File') }}</h2>
                <x-show-message-bags />

                @include('documents.documentFiles.form')
                <div id="documents-documentfiles-edit-3" class="card-actions justify-end">
                    <button type="submit" class="btn btn-pr"> {{ __('Edit') }} </button>
                </div>
            </div>
        </form>
    </div>
</x-app-layout>
