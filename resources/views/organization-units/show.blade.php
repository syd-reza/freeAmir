<x-app-layout :title="$organizationUnit->name">
    <x-show-message-bags />

    <div id="organization-units-show-1" class="card bg-base-100 shadow-xl">
        <div id="organization-units-show-2" class="card-body">
            <div id="organization-units-show-3" class="flex flex-wrap items-start justify-between gap-4">
                <div id="organization-units-show-4">
                    <h2 class="card-title">{{ $organizationUnit->name }}</h2>
                    <div id="organization-units-show-5" class="flex flex-wrap gap-2 mt-2">
                        @if ($organizationUnit->code)
                            <span class="badge badge-accent">{{ $organizationUnit->code }}</span>
                        @endif
                        @if ($organizationUnit->parent)
                            <a href="{{ route('hr.organization-units.show', $organizationUnit->parent) }}" class="badge badge-secondary">
                                {{ $organizationUnit->parent->name }}
                            </a>
                        @endif
                        @if ($organizationUnit->is_active)
                            <span class="badge badge-success">{{ __('Active') }}</span>
                        @else
                            <span class="badge badge-error">{{ __('Inactive') }}</span>
                        @endif
                    </div>
                </div>

                <div id="organization-units-show-6" class="flex gap-2">
                    @can('hr.organization-units.edit')
                        <x-closed-year-action-link :fiscal-year-closed="$fiscalYearClosed" href="{{ route('hr.organization-units.edit', $organizationUnit) }}" class="btn btn-sm btn-info">
                            {{ __('Edit') }}
                        </x-closed-year-action-link>
                    @endcan
                    <a href="{{ route('hr.organization-units.index') }}" class="btn btn-sm btn-ghost">
                        {{ __('Back') }}
                    </a>
                </div>
            </div>

            @if ($organizationUnit->description)
                <p class="text-sm text-base-content/70 mt-3">{{ $organizationUnit->description }}</p>
            @endif

            <div id="organization-units-show-7" class="divider">{{ __('Employees') }}</div>

            <div id="organization-units-show-8" class="overflow-x-auto">
                <table class="table table-sm w-full">
                    <thead>
                        <tr>
                            <th>{{ __('Code') }}</th>
                            <th>{{ __('Full Name') }}</th>
                            <th>{{ __('Work Site') }}</th>
                            <th>{{ __('Status') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($organizationUnit->employees as $employee)
                            <tr>
                                <td>{{ $employee->code }}</td>
                                <td>
                                    @can('hr.employees.show')
                                        <a href="{{ route('hr.employees.show', $employee) }}" class="link link-primary">
                                            {{ $employee->first_name }} {{ $employee->last_name }}
                                        </a>
                                    @else
                                        {{ $employee->first_name }} {{ $employee->last_name }}
                                    @endcan
                                </td>
                                <td>{{ $employee->workSite?->name ?? '—' }}</td>
                                <td>
                                    @if ($employee->is_active)
                                        <span class="badge badge-success badge-sm">{{ __('Active') }}</span>
                                    @else
                                        <span class="badge badge-error badge-sm">{{ __('Inactive') }}</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center py-4 text-gray-500">
                                    {{ __('No employees assigned to this organization unit.') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($organizationUnit->children->isNotEmpty())
                <div id="organization-units-show-9" class="divider">{{ __('Child Units') }}</div>
                <div id="organization-units-show-10" class="flex flex-wrap gap-2">
                    @foreach ($organizationUnit->children as $child)
                        <a href="{{ route('hr.organization-units.show', $child) }}" class="badge badge-outline">
                            {{ $child->name }}
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
