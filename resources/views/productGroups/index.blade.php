<x-app-layout :title="__('Products Group')">
    <x-show-message-bags />

    {{-- Page Header --}}
    <div id="productgroups-index-1" class="flex flex-wrap items-center justify-between gap-4 px-1 pb-5">
        <div id="productgroups-index-2" class="min-w-48">
            <div id="productgroups-index-3" class="flex flex-wrap items-center">
                <h1 class="text-xl font-bold text-base-content">{{ __('Products Group') }}</h1>
                <x-user-guide-link source="warehouse/products/products.md" />
            </div>
            <p class="text-sm text-base-content/50 mt-0.5">{{ __('Manage your product groups and their accounts') }}</p>
        </div>

        <div id="productgroups-index-4" class="flex flex-wrap items-center justify-start gap-2">
            <x-closed-year-action-link :fiscal-year-closed="$fiscalYearClosed" href="{{ route('product-groups.create') }}" class="btn btn-sm btn-primary">{{ __('Create product group') }}</x-closed-year-action-link>
        </div>
    </div>

    <x-section-tabs :tabs="[
        ['label' => __('Products'), 'href' => route('products.index'), 'pattern' => 'products.*', 'permission' => 'products.index'],
        ['label' => __('Products Group'), 'href' => route('product-groups.index'), 'pattern' => 'product-groups.*', 'permission' => 'product-groups.index'],
    ]" />

    {{-- Product Group List --}}
    <div id="productgroups-index-5" class="card bg-base-100 shadow-sm border border-base-200 mx-1 mb-6">
        <div id="productgroups-index-6" class="card-body p-0">
            {{-- Card Header --}}
            <div id="productgroups-index-7" class="flex flex-wrap items-center justify-between gap-3 px-5 py-4 border-b border-base-200">
                <div id="productgroups-index-8" class="flex flex-wrap items-center gap-3">
                    <h2 class="text-base font-bold text-base-content">{{ __('Products Group') }}</h2>
                    <span class="badge badge-ghost">
                        {{ localizeNumber($productGroups->total()) }} {{ __('records') }}
                    </span>
                </div>
            </div>

            <div id="productgroups-index-9" class="overflow-x-auto p-4">
                <table class="table">
                    <thead>
                        <tr>
                            <th class="px-4 py-2">{{ __('SSTID') }}</th>
                            <th class="px-4 py-2">{{ __('Name') }}</th>
                            <th class="px-4 py-2">{{ __('VAT') }}</th>
                            <th class="px-4 py-2">{{ __('Products') }}</th>
                            <th class="px-4 py-2">{{ __('Inventory Subject') }}</th>
                            <th class="px-4 py-2">{{ __('Income Subject') }}</th>
                            <th class="px-4 py-2">{{ __('Return Sales Subject') }}</th>
                            <th class="px-4 py-2">{{ __('COGS Subject') }}</th>
                            <th class="px-4 py-2">{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody>

                        @foreach ($productGroups as $productGroup)
                            <tr>
                                <td class="px-4 py-2">{{ $productGroup->sstid }}</td>
                                <td class="px-4 py-2">
                                    <a href="{{ route('products.index', ['group_name' => $productGroup->name]) }}"
                                        class="text-blue-600 hover:underline">
                                        {{ $productGroup->name }}
                                    </a>
                                </td>
                                <td class="px-4 py-2">{{ formatNumber($productGroup->vat) }}%</td>
                                <td class="px-4 py-2">{{ formatNumber($productGroup->products_count ?? $productGroup->products()->count()) }}</td>
                                <td class="px-4 py-2"><a
                                        href="{{ route('transactions.index', ['subject_id' => $productGroup->inventorySubject]) }}">{{ $productGroup->inventorySubject?->name }}</a>
                                </td>
                                <td class="px-4 py-2"><a
                                        href="{{ route('transactions.index', ['subject_id' => $productGroup->incomeSubject]) }}">{{ $productGroup->incomeSubject?->name }}</a>
                                </td>
                                <td class="px-4 py-2"><a
                                        href="{{ route('transactions.index', ['subject_id' => $productGroup->salesReturnsSubject]) }}">{{ $productGroup->salesReturnsSubject?->name }}</a>
                                </td>
                                <td class="px-4 py-2"><a
                                        href="{{ route('transactions.index', ['subject_id' => $productGroup->cogsSubject]) }}">{{ $productGroup->cogsSubject?->name }}</a>
                                </td>
                                <td class="px-4 py-2">
                                    <div id="productgroups-index-10" class="inline-flex gap-2 whitespace-nowrap">
                                        <a href="{{ route('product-groups.show', $productGroup) }}" class="btn btn-sm btn-info">{{ __('View') }}</a>
                                        <x-closed-year-action-link :fiscal-year-closed="$fiscalYearClosed" href="{{ route('product-groups.edit', $productGroup) }}" class="btn btn-sm btn-info">{{ __('Edit') }}</x-closed-year-action-link>
                                        @if ($productGroup->delete_blocking_reason)
                                            <button disabled title="{{ $fiscalYearClosed ? __('This fiscal year is already closed.') : '' }}" class="btn btn-sm btn-error btn-disabled cursor-not-allowed">{{ __('Delete') }}</button>
                                        @else
                                            <form action="{{ route('product-groups.destroy', $productGroup) }}" method="POST" data-confirm="{{ __('Are you sure?') }}">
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
            @if ($productGroups->hasPages())
                <div id="productgroups-index-11" class="px-5 py-4 border-t border-base-200">
                    {!! $productGroups->links() !!}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
