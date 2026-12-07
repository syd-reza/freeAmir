<div id="productgroups-form-1" class="grid grid-cols-2 gap-5">
    <div id="productgroups-form-2" class="col-span-2 md:col-span-1">
        <x-input name="name" id="name" title="{{ __('Name') }}" :value="old('name', $productGroup->name ?? '')"
            placeholder="{{ __('Please enter name') }}" />
    </div>

    <div id="productgroups-form-3" class="col-span-2 md:col-span-1">
        <x-input name="vat" id="vat" title="{{ __('VAT') }}" :value="old('vat', $productGroup->vat ?? 0)"
            placeholder="{{ __('Please enter VAT') }}" />
    </div>

    <div id="productgroups-form-4" class="col-span-2 md:col-span-1">
        <x-input name="sstid" id="sstid" title="{{ __(key: 'SSTID') }}" :value="old('sstid', $productGroup->sstid ?? '')"
            placeholder="{{ __('Please enter SSTID') }}" />
    </div>

</div>