<x-app-layout :title="__('Payroll Elements')">
    <x-show-message-bags />

    <div id="payroll-elements-index-1" class="card bg-base-100 shadow-xl">
        <div id="payroll-elements-index-2" class="card-body">
            <form action="{{ route('salary.payroll-elements.index') }}" method="GET" class="flex flex-wrap items-center gap-2">
                <div id="payroll-elements-index-3" class="w-60 [&_.input]:input-sm">
                    <x-input type="text" name="title" value="{{ request('title') }}" placeholder="{{ __('Filter by title') }}" />
                </div>
                <div id="payroll-elements-index-4">
                    <select name="category" class="select select-sm w-30">
                        <option value="">{{ __('All Categories') }}</option>
                        <option value="earning" @selected(request('category') === 'earning')>{{ __('Earning') }}</option>
                        <option value="deduction" @selected(request('category') === 'deduction')>{{ __('Deduction') }}</option>
                    </select>
                </div>
                <div id="payroll-elements-index-5">
                    <button type="submit" class="btn btn-sm btn-neutral">{{ __('Search') }}</button>
                </div>
            </form>

            <div id="payroll-elements-index-6" class="card-actions">
                @can('salary.payroll-elements.create')
                    <x-closed-year-action-link :fiscal-year-closed="$fiscalYearClosed" href="{{ route('salary.payroll-elements.create') }}" class="btn btn-sm btn-primary">
                        {{ __('Create Payroll Element') }}
                    </x-closed-year-action-link>
                @endcan
            </div>

            <div id="payroll-elements-index-7" class="overflow-auto">
                <table class="table w-full mt-4">
                    <thead>
                        <tr>
                            <th>{{ __('Title') }}</th>
                            <th>{{ __('System Code') }}</th>
                            <th>{{ __('Category') }}</th>
                            <th>{{ __('Calculation Type') }}</th>
                            <th>{{ __('Default Amount') }}</th>
                            <th>{{ __('Is Taxable') }}</th>
                            <th>{{ __('Is Insurable') }}</th>
                            <th>{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($payrollElements as $element)
                            <tr>
                                <td>{{ $element->title }}</td>
                                <td>{{ $element->system_code?->valueName() }}</td>
                                <td>
                                    <span class="badge {{ $element->category?->isEarning() ? 'badge-success' : 'badge-error' }}">
                                        {{ $element->category?->label() }}
                                    </span>
                                </td>
                                <td>{{ $element->calc_type?->label() }}</td>
                                <td>{{ $element->default_amount !== null ? formatNumber($element->default_amount) : '-' }}</td>
                                <td>
                                    @if ($element->is_taxable)
                                        <span class="badge badge-warning">{{ __('Yes') }}</span>
                                    @else
                                        <span class="badge badge-ghost">{{ __('No') }}</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($element->is_insurable)
                                        <span class="badge badge-info">{{ __('Yes') }}</span>
                                    @else
                                        <span class="badge badge-ghost">{{ __('No') }}</span>
                                    @endif
                                </td>
                                <td>
                                    <div id="payroll-elements-index-8" class="inline-flex gap-2">
                                        @can('salary.payroll-elements.edit')
                                            <x-closed-year-action-link :fiscal-year-closed="$fiscalYearClosed" href="{{ route('salary.payroll-elements.edit', $element) }}" class="btn btn-sm btn-info">
                                                {{ __('Edit') }}
                                            </x-closed-year-action-link>
                                        @endcan
                                        @can('salary.payroll-elements.delete')
                                            @unless ($element->is_system_locked)
                                                <form action="{{ route('salary.payroll-elements.destroy', $element) }}" method="POST" class="inline-block"
                                                    data-confirm="{{ __('Are you sure?') }}">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" @disabled($fiscalYearClosed) class="btn btn-sm btn-error {{ $fiscalYearClosed ? 'opacity-60' : '' }}" title="{{ $fiscalYearClosed ? __('This fiscal year is already closed.') : __('Delete') }}">
                                                        {{ __('Delete') }}
                                                    </button>
                                                </form>
                                            @endunless
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center py-4 text-gray-500">
                                    {{ __('No payroll elements found.') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>

                <div id="payroll-elements-index-9" class="mt-4">
                    {{ $payrollElements->withQueryString()->links() }}
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
