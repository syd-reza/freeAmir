<div id="products-form-1" class="grid grid-cols-1 sm:grid-cols-2 gap-6">
    <div id="products-form-2" class="col-span-2 md:col-span-1">
        @php
            $initialGroupId = old('group', $product->group ?? null);
            $initialSelectedValue = $initialGroupId ? "group-$initialGroupId" : null;
            $hint = '<a class="link text-blue-500" href="' . route('product-groups.create') . '">اضافه کردن گروه محصول</a>';
        @endphp
        <div id="products-form-3" class="h-full flex flex-wrap items-end" x-data="{ group_id: '{{ $initialGroupId }}', selectedValue: '{{ $initialSelectedValue }}' }">
            <span class="label">{{ __('Product group') }}</span>

            <x-select-box url="{{ route('products.search-product-group') }}" :options="[['headerGroup' => 'group', 'options' => $groups]]" x-model="selectedValue"
                x-init="if (!selectedValue && group_id) { selectedValue = 'group-' + group_id; }" placeholder="{{ __('Select Product group') }}" hint='{!! $hint !!}'
                @selected="group_id = $event.detail.id;" />

            <x-input x-bind:value="group_id" name="group" hidden />
        </div>
    </div>

    <div id="products-form-4" class="col-span-2 md:col-span-1">
        <x-input name="code" id="code" title="{{ __('Code') }}" :value="old('code', $product->code ?? '')"
            placeholder="{{ __('Please insert the code') }}" />
    </div>

    <div id="products-form-5" class="col-span-2 md:col-span-1">
        <x-input name="name" id="name" title="{{ __('Product name') }}" :value="old('name', $product->name ?? '')"
            placeholder="{{ __('Please enter the product name') }}" />
    </div>

    <div id="products-form-6" class="col-span-2 md:col-span-1">
        <x-input name="sstid" id="sstid" title="{{ __('Product SSTID') }}" :value="old(
            'sstid',
            isset($product) ? ($product->sstid ?: $groups->find($product->group)->sstid ?? '') : '',
        )"
            placeholder="{{ __('Please enter the product SSTID') }}" />
    </div>

    <div id="products-form-7" class="col-span-2 md:col-span-1">
        <x-input @input="$event.target.value = $store.utils.formatNumber($event.target.value)" name="selling_price"
            id="selling_price" title="{{ __('Selling price') }}" :value="old('selling_price', $product->selling_price ?? '')"
            placeholder="{{ __('Please insert Selling price') }}" />
    </div>

    <div id="products-form-8" class="col-span-2 md:col-span-1">
        <x-input @input="$event.target.value = $store.utils.formatNumber($event.target.value)" name="purchase_price"
            id="purchase_price" title="{{ __('Purchase price') }}" :value="old('purchase_price', $product->purchase_price ?? '')"
            placeholder="{{ __('Please insert purchase price') }}" />
        <span class="mt-1 block text-xs text-base-content/50">{{ __('Used to calculate the sale profit in weekly reports.') }}</span>
    </div>

    @if (! empty($product->website_id))
        <div id="products-form-9" class="col-span-2 rounded-lg bg-base-200/60 p-3 text-sm">
            <span class="font-semibold">{{ __('Store product') }}:</span>
            <span dir="ltr">#{{ $product->website_id }}</span>
            <span class="mx-2">|</span>
            {{ __('Website stock') }}: {{ $product->website_stock === null ? '-' : formatNumber($product->website_stock) }}
            <span class="mx-2">|</span>
            {{ __('Last synced at') }}: {{ $product->website_synced_at ? formatDate($product->website_synced_at, 'Y/m/d H:i') : '-' }}
        </div>
    @endif

    <div id="products-form-10" class="col-span-2 md:col-span-1">
        <x-input name="vat" id="vat" title="{{ __('VAT') }}" :value="old('vat', $product->vat ?? '')" placeholder="0" />
    </div>

    <div id="products-form-11" class="col-span-2">
        <x-textarea name="notes" id="notes" title="{{ __('Description') }}" :value="old('description', $product->description ?? '')"
            placeholder="{{ __('Please insert description') }}" />
    </div>

    <div id="products-form-12" class="col-span-2 md:col-span-1">
        <x-input name="location" id="location" title="{{ __('Location in warehouse') }}" :value="old('location', $product->location ?? '')"
            placeholder="{{ __('Please insert the location in warehouse') }}" />
    </div>

    <div id="products-form-13" class="col-span-2 md:col-span-1">
        <div id="products-form-14" class="discount-formula-input">
            <x-input name="discount_formula" id="discount_formula" title="{{ __('Discount formula') }}" :value="old('discount_formula', $product->discount_formula ?? '')"
            placeholder="{{ __('Please enter the discount formula') }}" />
            <div id="products-form-15" class="mt-1 flex flex-col items-start gap-1 text-xs leading-tight">
                <span class="w-full break-words label">{{ __('(From amount) - (To amount) : Discount amount') }}</span>
                <span class="w-full break-words label">{{ __('For example:') . ' 1-30:400, 30-100:360.7' }}</span>
            </div>
        </div>
    </div>

    <div id="products-form-16" class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div id="products-form-17">
            <input type="hidden" name="oversell" value="0">
            <x-checkbox title="{{ __('Oversell') }}" name="oversell" id="oversell" value="1" :checked="(int) old('oversell', $product->oversell ?? false) === 1" />
        </div>
        <div id="products-form-18" class="md:col-span-2">
            <x-input @input="$event.target.value = $store.utils.formatNumber($event.target.value)"
                name="quantity_warning" id="quantity_warning" title="{{ __('Quantity warning') }}" :value="old('quantity_warning', $product->quantity_warning ?? '')"
                placeholder="{{ __('Please insert quantity warning') }}" />
        </div>
    </div>

    <div id="products-form-19" class="col-span-2 md:col-span-1">
        <x-input @input="$event.target.value = $store.utils.formatNumber($event.target.value)" name="quantity"
            id="quantity" title="{{ __('Quantity') }}" :value="old('quantity', $product->quantity ?? '')"
            placeholder="{{ __('Please insert quantity') }}" />
    </div>

    @include('products.websites.form', ['websites' => isset($product) ? $product->productWebsites : []])

</div>
