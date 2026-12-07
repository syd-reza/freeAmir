<div id="banks-form-1" class="col-span-2 md:col-span-1">
    <x-input name="name" id="name" title="{{ __('Name') }}" :value="old('name', $bank->name ?? '')" />
</div>
