<x-app-layout :title="__('Payroll')">
    <div id="payrolls-index-1" class="card bg-base-100 shadow-xl">
        <div id="payrolls-index-2" class="card-body">
            <div id="payrolls-index-3" class="flex flex-col gap-2 md:flex-row md:items-center md:justify-between">
                <div id="payrolls-index-4" class="flex items-center gap-2">
                    <h2 class="card-title text-2xl">{{ __('Payroll Index') }}</h2>
                    <x-user-guide-link source="hr/payrolls/payrolls.md" />
                </div>
                <div id="payrolls-index-5" class="flex items-center gap-3 text-sm text-base-content/70">
                    <div id="payrolls-index-6">
                        {{ __('Total records') }}: <span class="font-semibold">{{ localizeNumber($payrolls->total()) }}</span>
                    </div>
                    @can('salary.payrolls.dashboard')
                        <a href="{{ route('salary.payrolls.dashboard') }}" class="btn btn-outline btn-sm">
                            {{ __('Payroll Dashboard') }}
                        </a>
                    @endcan
                </div>
            </div>

            <div id="payrolls-index-7" class="grid grid-cols-1 gap-3 md:grid-cols-3 mt-2">
                <div id="payrolls-index-8" class="stat bg-base-200 rounded-box">
                    <div id="payrolls-index-9" class="stat-title">{{ __('Total Income') }}</div>
                    <div id="payrolls-index-10" class="stat-value text-success text-xl">{{ formatNumber($payrolls->sum('total_earnings')) }}</div>
                </div>
                <div id="payrolls-index-11" class="stat bg-base-200 rounded-box">
                    <div id="payrolls-index-12" class="stat-title">{{ __('Total Deductions') }}</div>
                    <div id="payrolls-index-13" class="stat-value text-error text-xl">{{ formatNumber($payrolls->sum('total_deductions')) }}</div>
                </div>
                <div id="payrolls-index-14" class="stat bg-base-200 rounded-box">
                    <div id="payrolls-index-15" class="stat-title">{{ __('Net Payment') }}</div>
                    <div id="payrolls-index-16" class="stat-value text-primary text-xl">{{ formatNumber($payrolls->sum('net_payment')) }}</div>
                </div>
            </div>

            {{-- Filter bar --}}
            <form action="{{ route('salary.payrolls.index') }}" method="GET"
                class="mt-4 rounded-box border border-base-300 bg-base-200/40 gap-3 p-4 grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-5">

                <div id="payrolls-index-17" class="min-w-0">
                    <div id="payrolls-index-18" class="label">
                        <span>{{ __('Employee') }}</span>
                    </div>
                    <select name="employee_id" class="select select-sm w-full">
                        <option value="">{{ __('All Employees') }}</option>
                        @foreach ($employees as $employee)
                            <option value="{{ $employee->id }}" {{ request('employee_id') == $employee->id ? 'selected' : '' }}>
                                {{ $employee->last_name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div id="payrolls-index-19" class="min-w-0">
                    <div id="payrolls-index-20" class="label">
                        <span>{{ __('Month') }}</span>
                    </div>
                    <select name="month" class="select select-sm w-full">
                        <option value="">{{ __('All Months') }}</option>
                        @foreach (\App\Models\MonthlyAttendance::MONTH_NAMES as $monthIndex => $monthName)
                            <option value="{{ $monthIndex }}" {{ request('month') == $monthIndex ? 'selected' : '' }}>
                                {{ $monthName }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div id="payrolls-index-21" class="min-w-0">
                    <div id="payrolls-index-22" class="label">
                        <span>{{ __('Status') }}</span>
                    </div>
                    <select name="status" class="select select-sm w-full">
                        <option value="">{{ __('All Statuses') }}</option>
                        @foreach (\App\Models\Payroll::statusLabels() as $status => $label)
                            <option value="{{ $status }}" {{ request('status') === $status ? 'selected' : '' }}>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div id="payrolls-index-23" class="min-w-0">
                    <div id="payrolls-index-24" class="label">
                        <span>{{ __('Organization Unit') }}</span>
                    </div>
                    <select name="organization_unit_id" class="select select-sm w-full">
                        <option value="">{{ __('All Units') }}</option>
                        @foreach ($organizationUnits as $unit)
                            <option value="{{ $unit->id }}" {{ request('organization_unit_id') == $unit->id ? 'selected' : '' }}>
                                {{ $unit->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div id="payrolls-index-25" class="flex items-end md:col-span-1">
                    <button type="submit" class="btn btn-sm btn-neutral">{{ __('Filter') }}</button>
                    <a href="{{ route('salary.payrolls.index') }}" class="btn btn-ghost btn-sm">{{ __('Reset') }}</a>
                </div>
            </form>

            <div id="payrolls-index-26" class="overflow-x-auto rounded-box border border-base-300">
                <table class="table table-zebra">
                    <thead>
                        <tr>
                            <th>{{ __('Employee') }}</th>
                            <th>{{ __('Issue Date') }}</th>
                            <th>{{ __('Attendance') }}</th>
                            <th>{{ __('Salary Decree') }}</th>
                            <th>{{ __('Total Income') }}</th>
                            <th>{{ __('Total Deductions') }}</th>
                            <th>{{ __('Employer Insurance') }}</th>
                            <th>{{ __('Net Payment') }}</th>
                            <th>{{ __('Status') }}</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($payrolls as $payroll)
                            <tr>
                                <td>
                                    <div id="payrolls-index-27" class="font-medium">{{ $payroll->employee?->first_name ?? '—' }} {{ $payroll->employee?->last_name }}</div>
                                    <div id="payrolls-index-28" class="text-xs text-base-content/70">{{ $payroll->employee?->code ?? '' }}</div>
                                </td>
                                <td>{{ formatDate($payroll->issue_date?->format('Y/m/d')) }}</td>
                                <td class="whitespace-nowrap">
                                    @if ($payroll->monthlyAttendance)
                                        <div id="payrolls-index-29" class="text-sm">
                                            {{ __('Duration') }}:
                                            <span class="font-semibold">{{ formatNumber($payroll->monthlyAttendance->duration) }}</span>
                                            {{ __('day(s)') }}
                                        </div>
                                        <a href="{{ route('attendance.monthly-attendances.show', $payroll->monthlyAttendance) }}" class="link link-primary text-xs">
                                            {{ __('View Monthly Attendance') }}
                                        </a>
                                    @else
                                        <span class="text-base-content/60">—</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($payroll->decree)
                                        <a href="{{ route('salary.salary-decrees.edit', $payroll->decree) }}" class="link link-primary">
                                            {{ $payroll->decree->name }}
                                        </a>
                                    @else
                                        —
                                    @endif
                                </td>
                                <td>{{ formatNumber($payroll->total_earnings) }}</td>
                                <td>{{ formatNumber($payroll->total_deductions) }}</td>
                                <td>{{ formatNumber($payroll->employer_insurance) }}</td>
                                <td>{{ formatNumber($payroll->net_payment) }}</td>
                                <td class="whitespace-nowrap">
                                    <span class="badge {{ $payroll->statusBadgeClass() }} badge-sm">{{ $payroll->statusLabel() }}</span>
                                </td>
                                <td>
                                    <div id="payrolls-index-30" class="flex items-center gap-1">
                                        <a href="{{ route('salary.payrolls.show', $payroll) }}" class="btn btn-xs btn-outline btn-primary"
                                            title="{{ __('View Payroll') }}">
                                            {{ __('View') }}
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="text-center py-6 text-gray-500">
                                    {{ __('No payrolls found') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $payrolls->links() }}
        </div>
    </div>
</x-app-layout>
