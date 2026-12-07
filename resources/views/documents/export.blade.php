<x-app-layout :title="__('Export Documents')">
    <div id="documents-export-1" class="card bg-base-100 shadow-xl max-w-2xl mx-auto">
        <form id="document-csv-export-form" action="{{ route('documents.export.download') }}" method="POST">
            @csrf
            <input type="hidden" name="export" value="documents_csv">
            <div id="documents-export-2" class="card-body">
                <h2 class="card-title">{{ __('Export Documents') }}</h2>
                <x-show-message-bags />

                <div id="documents-export-3" class="flex flex-col gap-4">
                    <div id="documents-export-4" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <label class="fieldset">
                            <div id="documents-export-5" class="label">
                                <span>{{ __('Status') }}</span>
                            </div>
                            <select name="status" class="select w-full">
                                <option value="all">{{ __('All Documents') }}</option>
                                <option value="approved" @selected(old('status') === 'approved')>{{ __('Approved') }}</option>
                                <option value="unapproved" @selected(old('status') === 'unapproved')>{{ __('Not approved') }}</option>
                            </select>
                        </label>
                    </div>

                    <div id="documents-export-6" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <label class="fieldset">
                            <div id="documents-export-7" class="label">
                                <span>{{ __('Export Format') }}</span>
                            </div>
                            <select name="format" class="select w-full">
                                <option value="xlsx" @selected(old('format', 'xlsx') === 'xlsx')>{{ __('Excel (XLSX)') }}</option>
                                <option value="csv" @selected(old('format') === 'csv')>{{ __('CSV') }}</option>
                            </select>
                        </label>
                    </div>

                    <div id="documents-export-8" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div id="documents-export-9">
                            <label class="fieldset w-full">
                                <div id="documents-export-10" class="label">
                                    <span>{{ __('From Document Number') }}</span>
                                </div>
                                <x-input name="start_document_number" type="number" value="{{ old('start_document_number', request('start_document_number')) }}" />
                            </label>
                        </div>

                        <div id="documents-export-11">
                            <label class="fieldset w-full">
                                <div id="documents-export-12" class="label">
                                    <span>{{ __('To Document Number') }}</span>
                                </div>
                                <x-input name="end_document_number" type="number" value="{{ old('end_document_number', request('end_document_number')) }}" />
                            </label>
                        </div>
                    </div>

                    <div id="documents-export-13" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div id="documents-export-14">
                            <x-date-picker name="start_date" id="start_date" title="{{ __('From Date') }}" :value="old('start_date', request('start_date'))" />
                        </div>

                        <div id="documents-export-15">
                            <x-date-picker name="end_date" id="end_date" title="{{ __('To Date') }}" :value="old('end_date', request('end_date'))" />
                        </div>
                    </div>

                    <div id="documents-export-16">
                        <label class="fieldset w-full">
                            <div id="documents-export-17" class="label">
                                <span>{{ __('By title or description') }}</span>
                            </div>
                            <x-input name="text" value="{{ old('text', request('text')) }}" />
                        </label>
                    </div>
                </div>

                @php
                    $mandatoryCols = \App\Services\DocumentImportExport\DocumentImportExportService::MANDATORY_COLUMNS;
                    $optionalCols = array_values(array_diff(
                        \App\Services\DocumentImportExport\DocumentImportExportService::ALL_COLUMNS,
                        $mandatoryCols
                    ));
                    $selectedCols = old('columns', request()->has('columns_selected') ? request('columns', []) : $optionalCols);
                @endphp

                <x-input name="columns_selected" value="1" hidden />
                <div id="documents-export-18" class="mt-2">
                    <p class="text-sm font-medium text-base-content/70 mb-2">{{ __('CSV Columns') }}</p>

                    <div id="documents-export-19" class="alert alert-info text-sm mb-2">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        {{ __('Required columns (:columns) are always included in the export.', ['columns' => implode('، ', array_map('__', $mandatoryCols))]) }}
                    </div>

                    <div id="documents-export-20" class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-2">
                        @foreach($optionalCols as $col)
                            <x-checkbox name="columns[]" :value="$col" :title="__($col)" :id="'col-'.$col" :checked="in_array($col, $selectedCols)" />
                        @endforeach
                    </div>
                </div>

                <div id="documents-export-21" class="card-actions justify-end mt-4">
                    <a href="{{ route('documents.index') }}" class="btn btn-ghost">{{ __('Cancel') }}</a>
                    <button type="button" class="btn btn-primary" onclick="document.getElementById('document-csv-delivery-modal').showModal()">{{ __('Receive Report') }}</button>
                </div>
            </div>
        </form>
        <dialog id="document-csv-delivery-modal" class="modal">
            <div id="documents-export-22" class="modal-box max-w-md">
                <h3 class="text-lg font-bold">{{ __('Receive Report') }}</h3>
                <label class="fieldset w-full mt-4">
                    <span class="label">{{ __('Recipient email') }}</span>
                    <input type="email" name="email" value="{{ old('email', auth()->user()->email) }}" required maxlength="255" class="input input-bordered w-full" dir="ltr" autocomplete="email" form="document-csv-export-form">
                </label>
                <p class="mt-2 text-sm text-base-content/70">{{ __('You can replace your email address to send this report to someone else. The email will identify you as the requester.') }}</p>
                <div id="documents-export-23" class="modal-action">
                    <button type="button" class="btn btn-ghost" onclick="document.getElementById('document-csv-delivery-modal').close()">{{ __('Cancel') }}</button>
                    <button type="submit" form="document-csv-export-form" name="delivery" value="download" formaction="{{ route('report') }}" formnovalidate class="btn btn-primary">{{ __('Download') }}</button>
                    <button type="submit" form="document-csv-export-form" name="delivery" value="email" formaction="{{ route('report') }}" class="btn btn-secondary">{{ __('Send to email') }}</button>
                </div>
            </div>
            <form method="dialog" class="modal-backdrop"><button aria-label="{{ __('Close') }}"></button></form>
        </dialog>
    </div>
</x-app-layout>
