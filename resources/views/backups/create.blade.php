@php
    use App\Enums\FiscalYearSection;
@endphp

<x-app-layout :title="__('Backup')">
    <x-show-message-bags />

    <div id="backups-create-1" class="card bg-base-100 shadow-xl">
        <div id="backups-create-2" class="card-body">
            <span class="card-title">{{ __('Backup') }}
                <x-user-guide-link source="management/system/backups/backups.md" />
            </span>
            <form action="{{ route('backups.export') }}" method="POST" enctype="multipart/form-data"
                x-data="{
                    docFileSizeMb: null,
                    documentsChecked: true,
                    documentFilesChecked: true,
                    get showDepWarning() {
                        return this.documentFilesChecked && !this.documentsChecked;
                    },
                    fetchSize() {
                        const sourceId = document.getElementById('source_id').value;
                        if (!sourceId || !this.documentFilesChecked) {
                            this.docFileSizeMb = null;
                            return;
                        }
                        fetch('{{ route('backups.document-files-size') }}?source_id=' + sourceId)
                            .then(r => r.json())
                            .then(data => { this.docFileSizeMb = data.size_mb; })
                            .catch(() => { this.docFileSizeMb = null; });
                    },
                    async handleSubmit(e) {
                        if (!this.showDepWarning) {
                            return;
                        }

                        e.preventDefault();

                        if (await window.freeAmirConfirm('{{ __('Document Files requires Documents to be selected. If you proceed, Document Files will be excluded from the backup. Do you want to continue?') }}')) {
                            this.$el.submit();
                        }
                    }
                }"
                x-init="fetchSize()"
                x-on:submit="handleSubmit($event)">
                @csrf
                <fieldset id="previousYears" class="grid grid-cols-1 sm:grid-cols-2 gap-6 p-5 my-3">
                    <div id="backups-create-3" class="form-control">
                        <label for="source_id" class="label">
                            <span class="label-text">{{ __('Backup from') }}</span>
                        </label>
                        <select class="select select-bordered w-full" id="source_id" name="source_id" x-on:change="fetchSize()">
                            @foreach ($previousYears as $year)
                                <option value="{{ $year->id }}" @selected($year->year == $currentYear)>
                                    {{ $year->company->name }} - {{ localizeNumber($year->year) }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div id="backups-create-4" class="form-control">
                        <label class="label">
                            <span class="label-text">{{ __('Select Tables to backup') }}</span>
                        </label>
                        <div id="backups-create-5" class="overflow-x-auto">
                            <table class="table w-full">
                                <thead>
                                    <tr>
                                        <th>{{ __('Select') }}</th>
                                        <th class="whitespace-nowrap">{{ __('Table Name') }}</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    @foreach (FiscalYearSection::ui() as $key => $value)
                                        @php
                                            $isDocumentFiles = $key === FiscalYearSection::DOCUMENT_FILES->value;
                                            $isDocuments = $key === FiscalYearSection::DOCUMENTS->value;
                                            $changeHandler = $isDocuments ? 'documentsChecked = $event.target.checked'
                                                : ($isDocumentFiles ? 'documentFilesChecked = $event.target.checked; fetchSize()' 
                                                    : '');
                                        @endphp

                                        <tr>
                                            <td class="w-1/3 px-4 py-3">
                                                <x-checkbox name="tables_to_backup[]" :value="$key" id="table_{{ $key }}" :checked="true" title="" x-on:change="{{ $changeHandler }}" />
                                            </td>

                                            <td class="px-4 py-3">
                                                <div id="backups-create-6" class="flex flex-col gap-1">
                                                    <label for="table_{{ $key }}" class="text-label cursor-pointer whitespace-nowrap">{{ $value }}</label>

                                                    @if ($isDocumentFiles)
                                                        <span x-show="docFileSizeMb !== null" x-cloak class="text-xs text-warning"
                                                            x-text="`{{ __('Selecting this option will increase the backup size by approximately :size MB.') }}`.replace(':size', $store.utils.localizeNumber(String(docFileSizeMb)))">
                                                        </span>
                                                        <span x-show="showDepWarning" x-cloak class="text-xs text-error">
                                                            {{ __('Document Files will not be exported because Documents is not selected.') }}
                                                        </span>
                                                    @endif
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </fieldset>
                <div id="backups-create-7" class="card-actions">
                    <button type="submit" class="btn btn-pr">{{ __('Create') }}</button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
