<x-input name="report_for" value="{{ $type }}" hidden />

<hr class="{{ $type == 'Journal' ? 'hidden' : '' }}">


<div id="reports-form-1" class="flex flex-wrap gap-2 items-center">
    <div id="reports-form-2" class="shrink-0 w-32 text-sm font-medium label">{{ __('Date range :') }}</div>
    <div id="reports-form-3" class="flex gap-2">
        <x-date-picker name="start_date" class="w-40" placeholder="{{ __('Start date') }}"></x-date-picker>
        <x-date-picker name="end_date" class="w-40" placeholder="{{ __('End date') }}"></x-date-picker>
    </div>
</div>
<div id="reports-form-4" class="flex flex-wrap gap-2 items-center mt-2">
    <div id="reports-form-5" class="shrink-0 w-32 text-sm font-medium label">{{ __('Document Number:') }}</div>
    <div id="reports-form-6" class="flex gap-2">
        <x-input name="start_document_number" class="w-40" placeholder="{{ __('Document start number') }}"></x-input>
        <x-input name="end_document_number" class="w-40" placeholder="{{ __('Document end number') }}"></x-input>
    </div>
</div>

<hr>
<div id="reports-form-7" class="flex-1">
    <x-input label_class="flex-1 max-w-44" placeholder="{{ __('Search for documents') }}" title="{{ __('Search for documents') }}" name="search"></x-input>
</div>
