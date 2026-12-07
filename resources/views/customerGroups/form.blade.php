<div id="customergroups-form-1" class="grid grid-cols-3 gap-6">

    <div id="customergroups-form-2" class="col-span-2 md:col-span-1">
        <x-input name="name" id="name" title="{{ __('Name') }}" :value="old('name', $customerGroup->name ?? '')"
            placeholder="{{ __('Please enter name') }}" />
    </div>

    <div id="customergroups-form-3" class="col-span-3">
        <x-textarea name="description" id="description" title="{{ __('Description') }}"
            placeholder="{{ __('Please enter the description') }}" :value="old('description', $customerGroup->description ?? '')" />
    </div>

</div>