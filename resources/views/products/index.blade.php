<x-app-layout :title="__('Products')">
    <x-show-message-bags />

    {{-- Page Header --}}
    <div id="products-index-1" class="flex flex-wrap items-center justify-between gap-4 px-1 pb-5">
        <div id="products-index-2" class="min-w-48">
            <div id="products-index-3" class="flex flex-wrap items-center">
                <h1 class="text-xl font-bold text-base-content">{{ __('Products') }}</h1>
                <x-user-guide-link source="warehouse/products/products.md" />
            </div>
            <p class="text-sm text-base-content/50 mt-0.5">{{ __('Manage your products and inventory') }}</p>
        </div>

        <div id="products-index-4" class="flex flex-wrap items-center justify-start gap-2">
            <x-closed-year-action-link :fiscal-year-closed="$fiscalYearClosed" href="{{ route('products.create') }}" class="btn btn-primary btn-sm gap-1.5">
                {{ __('Create product') }}
            </x-closed-year-action-link>
            @can('products.report')
                <button type="button" class="btn btn-secondary btn-sm gap-1.5" onclick="document.getElementById('report-pdf-modal').showModal()">
                    {{ __('Warehouse Report') }}
                </button>
            @endcan
            <button type="button" class="btn btn-outline btn-sm" onclick="document.getElementById('product-csv-modal').showModal()">{{ __('Receive Report') }}</button>
            <x-closed-year-action-link :fiscal-year-closed="$fiscalYearClosed" href="{{ route('products.import') }}" class="btn btn-outline btn-sm">{{ __('Import CSV') }}</x-closed-year-action-link>
        </div>
    </div>

    <x-section-tabs :tabs="[
        ['label' => __('Products'), 'href' => route('products.index'), 'pattern' => 'products.*', 'permission' => 'products.index'],
        ['label' => __('Products Group'), 'href' => route('product-groups.index'), 'pattern' => 'product-groups.*', 'permission' => 'product-groups.index'],
    ]" />

    <dialog id="product-csv-modal" class="modal">
        <div id="products-index-5" class="modal-box max-w-3xl">
            <h3 class="text-lg font-bold">{{ __('Receive Report') }}</h3>

            <form id="product-csv-export-form" action="{{ route('products.export') }}" method="GET">
                @csrf
                <input type="hidden" name="export" value="products_csv">
                <x-input name="cols_submitted" value="1" hidden />

                <div id="products-index-6" class="mt-2 text-info">{{ __('The name column is always exported.') }}</div>

                <div id="products-index-7" class="mt-4">
                    <div id="products-index-8" class="mb-2 flex items-center justify-between">
                        <span class="text-sm font-semibold">{{ __('Optional columns') }}</span>
                        <div id="products-index-9" class="text-xs [&_.fieldset]:m-0 [&_.label]:p-0 [&_.checkbox]:checkbox-sm">
                            <x-checkbox name="" id="product-csv-cols-toggle" :title="__('Select All')" :checked="true"
                                onchange="document.querySelectorAll('#product-csv-modal input[name=&quot;columns[]&quot;]').forEach(cb => cb.checked = this.checked)" />
                        </div>
                    </div>

                    <div id="products-index-10" class="grid grid-cols-1 gap-1 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($csvColumns as $key => $label)
                            @continue($key === 'name')
                            <div id="products-index-11" class="[&_.fieldset]:m-0 [&_.label]:p-0 [&_.checkbox]:checkbox-sm">
                                <x-checkbox name="columns[]" :id="'product-csv-column-'.$key" :value="$key" :title="$label" :checked="true"
                                    onchange="document.getElementById('product-csv-cols-toggle').checked = document.querySelectorAll('#product-csv-modal input[name=&quot;columns[]&quot;]:checked').length === document.querySelectorAll('#product-csv-modal input[name=&quot;columns[]&quot;]').length" />
                            </div>
                        @endforeach
                    </div>
                </div>

                <label class="fieldset w-full mt-4">
                    <span class="label">{{ __('Export Format') }}</span>
                    <select name="format" class="select select-bordered w-full">
                        <option value="xlsx" selected>{{ __('Excel (XLSX)') }}</option>
                        <option value="csv">{{ __('CSV') }}</option>
                    </select>
                </label>

                <label class="fieldset w-full mt-4">
                    <span class="label">{{ __('Recipient email') }}</span>
                    <input type="email" name="email" value="{{ old('email', auth()->user()->email) }}" required maxlength="255" class="input input-bordered w-full" dir="ltr" autocomplete="email">
                </label>
                <p class="mt-2 text-sm text-base-content/70">{{ __('You can replace your email address to send this report to someone else. The email will identify you as the requester.') }}</p>

                <div id="products-index-12" class="modal-action">
                    <button type="button" class="btn btn-sm md:btn-sm lg:btn-md btn-ghost" onclick="document.getElementById('product-csv-modal').close()">{{ __('Cancel') }}</button>
                    <button type="submit" name="delivery" value="download" formaction="{{ route('report') }}" formmethod="POST" formnovalidate class="btn btn-sm md:btn-sm lg:btn-md btn-primary">{{ __('Download') }}</button>
                    <button type="submit" name="delivery" value="email" formaction="{{ route('report') }}" formmethod="POST" class="btn btn-sm md:btn-sm lg:btn-md btn-secondary">{{ __('Send to email') }}</button>
                </div>
            </form>
        </div>
        <form method="dialog" class="modal-backdrop">
            <button aria-label="close"></button>
        </form>
    </dialog>

    @can('products.report')
        <dialog id="report-pdf-modal" class="modal">
            <div id="products-index-13" class="modal-box max-w-2xl">
                <h3 class="text-lg font-bold">{{ __('Warehouse Report') }}</h3>

                <form id="warehouse-pdf-export-form" action="{{ route('products.report') }}" method="GET" target="_blank">
                    @csrf
                    <label class="fieldset w-full mt-2">
                        <span class="label">{{ __('Export Format') }}</span>
                        <select name="export" class="select select-bordered w-full">
                            <option value="warehouse_pdf" selected>PDF</option>
                            <option value="warehouse_xlsx">{{ __('Excel (XLSX)') }}</option>
                        </select>
                    </label>
                    <x-input name="name" value="{{ request('name') }}" hidden />
                    <x-input name="group_name" value="{{ request('group_name') }}" hidden />
                    <x-input name="min_quantity" value="{{ request('min_quantity') }}" hidden />
                    <x-input name="need_order" value="1" hidden :disabled="! request()->boolean('need_order')" />
                    <x-input name="cols_submitted" value="1" hidden />

                    <div id="products-index-14" class="text-info mt-2">
                        {{ __('The column product name is always reported.') }}
                    </div>

                    <div id="products-index-15" class="mt-4">
                        <div id="products-index-16" class="mb-2 flex items-center justify-between">
                            <span class="text-sm font-semibold">{{ __('Optional columns') }}</span>
                            <div id="products-index-17" class="text-xs [&_.fieldset]:m-0 [&_.label]:p-0 [&_.checkbox]:checkbox-sm">
                                <x-checkbox name="" id="report-cols-toggle" :title="__('Select All')" :checked="true"
                                    onchange="document.querySelectorAll('#report-pdf-modal input[name=&quot;columns[]&quot;]').forEach(cb => cb.checked = this.checked)" />
                            </div>
                        </div>
                        <div id="products-index-18" class="grid grid-cols-1 gap-1 sm:grid-cols-2">
                            @foreach ($reportColumns as $key => $label)
                                <div id="products-index-19" class="[&_.fieldset]:m-0 [&_.label]:p-0 [&_.checkbox]:checkbox-sm">
                                    <x-checkbox name="columns[]" :id="'report-column-'.$key" :value="$key" :title="$label" :checked="true"
                                        onchange="document.getElementById('report-cols-toggle').checked = document.querySelectorAll('#report-pdf-modal input[name=&quot;columns[]&quot;]:checked').length === document.querySelectorAll('#report-pdf-modal input[name=&quot;columns[]&quot;]').length" />
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div id="products-index-20" class="modal-action">
                        <button type="button" class="btn btn-sm md:btn-sm lg:btn-md btn-ghost" onclick="document.getElementById('report-pdf-modal').close()">{{ __('Cancel') }}</button>
                        <button type="button" class="btn btn-sm md:btn-sm lg:btn-md btn-primary" onclick="document.getElementById('warehouse-pdf-delivery-modal').showModal()">{{ __('Receive Report') }}</button>
                    </div>
                </form>
            </div>
            <form method="dialog" class="modal-backdrop">
                <button aria-label="close"></button>
            </form>
        </dialog>
        <dialog id="warehouse-pdf-delivery-modal" class="modal">
            <div id="products-index-21" class="modal-box max-w-md">
                <h3 class="text-lg font-bold">{{ __('Receive Report') }}</h3>
                <label class="fieldset w-full mt-4">
                    <span class="label">{{ __('Recipient email') }}</span>
                    <input type="email" name="email" value="{{ old('email', auth()->user()->email) }}" required maxlength="255" class="input input-bordered w-full" dir="ltr" autocomplete="email" form="warehouse-pdf-export-form">
                </label>
                <p class="mt-2 text-sm text-base-content/70">{{ __('You can replace your email address to send this report to someone else. The email will identify you as the requester.') }}</p>
                <div id="products-index-22" class="modal-action">
                    <button type="button" class="btn btn-sm md:btn-sm lg:btn-md btn-ghost" onclick="document.getElementById('warehouse-pdf-delivery-modal').close()">{{ __('Cancel') }}</button>
                    <button type="submit" form="warehouse-pdf-export-form" name="delivery" value="download" formaction="{{ route('report') }}" formmethod="POST" formtarget="_self" formnovalidate class="btn btn-sm md:btn-sm lg:btn-md btn-primary">{{ __('Download') }}</button>
                    <button type="submit" form="warehouse-pdf-export-form" name="delivery" value="email" formaction="{{ route('report') }}" formmethod="POST" formtarget="_self" class="btn btn-sm md:btn-sm lg:btn-md btn-secondary">{{ __('Send to email') }}</button>
                </div>
            </div>
            <form method="dialog" class="modal-backdrop"><button aria-label="{{ __('Close') }}"></button></form>
        </dialog>
    @endcan

    {{-- Product List --}}
    <div id="products-index-23" class="card bg-base-100 shadow-sm border border-base-200 mx-1 mb-6">
        <div id="products-index-24" class="card-body p-0">
            {{-- Card Header: title + filters --}}
            <div id="products-index-25" class="flex flex-wrap items-center justify-between gap-3 px-5 py-4 border-b border-base-200">
                <div id="products-index-26" class="flex flex-wrap items-center gap-3">
                    <h2 class="text-base font-bold text-base-content">{{ __('Product List') }}</h2>
                    <span class="badge badge-ghost">
                        {{ localizeNumber($products->total()) }} {{ __('records') }}
                    </span>
                </div>

                <form action="{{ route('products.index') }}" method="GET" class="flex flex-wrap items-center gap-2">
                    <div id="products-index-27" class="relative w-50 max-w-full [&_.input]:input-sm">
                        <x-input type="text" name="name" value="{{ request('name') }}" placeholder="{{ __('Product Name') }}" />
                    </div>

                    <div id="products-index-28" class="relative w-20 max-w-full [&_.input]:input-sm">
                        <x-input type="text" name="code" value="{{ request('code') }}" placeholder="{{ __('Product code') }}" />
                    </div>

                    <div id="products-index-29" class="relative w-30 max-w-full [&_.input]:input-sm">
                        <x-input type="text" name="group_name" value="{{ request('group_name') }}" placeholder="{{ __('Product Group Name') }}" />
                    </div>

                    <div id="products-index-30" class="relative w-30 max-w-full [&_.input]:input-sm">
                        <x-input type="number" name="min_quantity" value="{{ request('min_quantity') }}" placeholder="{{ __('Min quantity') }}" />
                    </div>

                    <div id="products-index-31" class="[&_.fieldset]:m-0 [&_.label]:text-sm">
                        <x-checkbox name="need_order" id="need_order" :title="__('Need Order')" value="1" :checked="request()->boolean('need_order')" />
                    </div>

                    <div id="products-index-32" class="[&_.fieldset]:m-0 [&_.label]:text-sm">
                        <x-checkbox name="needs_purchase_price" id="needs_purchase_price" :title="__('Without purchase price')" value="1" :checked="request()->boolean('needs_purchase_price')" />
                    </div>

                    <button type="submit" class="btn btn-sm btn-neutral">{{ __('Search') }}</button>   
                </form>
            </div>

            <div id="products-index-33" class="p-4 sm:p-5 overflow-auto">
                <table class="table w-full">
                    <thead>
                        <tr>
                            <th class="px-4 py-2">{{ __('Product Code') }}</th>
                            <th class="px-4 py-2">{{ __('Name') }}</th>
                            <th class="px-4 py-2">{{ __('Stock') }}</th>
                            <th class="px-4 py-2">{{ __('Total Sell') }}</th>
                            <th class="px-4 py-2">{{ __('Average Cost') }}</th>
                            <th class="px-4 py-2">{{ __('Purchase price') }}</th>
                            <th class="px-4 py-2">{{ __('Sell price') }}</th>
                            <th class="px-4 py-2">{{ __('Website stock') }}</th>
                            @can('reports.journal')
                                <th class="px-4 py-2">{{ __('Sales profit') }}</th>
                                <th class="px-4 py-2"> </th>
                                <th class="px-4 py-2">{{ __('Total Sell') }}</th>
                            @endcan
                            <th class="px-4 py-2">{{ __('Product group') }}</th>
                            <th class="px-4 py-2">{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody>

                        @foreach ($products as $product)
                            @php($needOrderTextClass = $product->needs_order ? 'text-red-500' : '')
                            <tr @class([$needOrderTextClass => $needOrderTextClass !== ''])>
                                <td class="px-4 py-2">{{ localizeNumber($product->code) }}</td>
                                <td class="px-4 py-2">
                                    @if ($product->needs_order)
                                        <span class="tooltip" data-tip="{{ __('Need Order') }}">
                                            <a href="{{ route('products.show', $product) }}" class="{{ $needOrderTextClass }}">{{ $product->name }}</a>
                                        </span>
                                    @else
                                        <a href="{{ route('products.show', $product) }}" class="text-primary">{{ $product->name }}</a>
                                    @endif
                                </td>
                                <td class="px-4 py-2">
                                    {{ formatNumber($product->quantity) }}
                                    @if ($product->unapprovedQuantity != 0)
                                        <span class="text-red-400"> / {{ formatNumber($product->unapprovedQuantity) }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-2">{{ formatNumber($product->totalSellCount) }}</td>
                                <td class="px-4 py-2">{{ formatNumber($product->average_cost) }}</td>
                                <td class="px-4 py-2">{{ formatNumber($product->purchase_price) }}</td>
                                <td class="px-4 py-2">{{ formatNumber($product->selling_price) }}</td>
                                <td class="px-4 py-2">{{ $product->website_stock === null ? '-' : formatNumber($product->website_stock) }}</td>
                                @can('reports.journal')
                                    <td class="px-4 py-2">{{ formatNumber($product->salesProfit) }}</td>
                                    <td class="px-4 py-2">
                                        {{ $product->totalSell != 0 ? formatNumber(round(($product->salesProfit / $product->totalSell) * 100, 2)) : 0 }}%</td>
                                    <td class="px-4 py-2">{{ formatNumber($product->totalSell) }}</td>
                                @endcan
                                <td class="px-4 py-2">
                                    <a href="{{ route('product-groups.show', $product->productGroup) }}">{{ $product->productGroup->name }}</a>
                                </td>
                                <td class="px-4 py-2">
                                    <div id="products-index-34" class="inline-flex gap-2">
                                        <x-closed-year-action-link :fiscal-year-closed="$fiscalYearClosed" href="{{ route('products.edit', $product) }}" class="btn btn-sm btn-info">{{ __('Edit') }}</x-closed-year-action-link>
                                        @if ($product->invoiceItems()->exists())
                                                <button class="btn btn-sm btn-info btn-disabled cursor-not-allowed" disabled title="{{ $fiscalYearClosed ? __('This fiscal year is already closed.') : __('Cannot delete product that is used in invoice items') }}">{{ __('Delete') }}</button>
                                        @else
                                            <form action="{{ route('products.destroy', $product) }}" method="POST" class="inline-block" data-confirm="{{ __('Are you sure?') }}">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-error" @disabled($fiscalYearClosed) title="{{ $fiscalYearClosed ? __('This fiscal year is already closed.') : '' }}">{{ __('Delete') }}</button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Pagination --}}
            @if ($products->hasPages())
                <div id="products-index-35" class="px-5 py-4 border-t border-base-200">
                    {!! $products->withQueryString()->links() !!}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
