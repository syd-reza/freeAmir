<x-app-layout :title="__('Payroll Detail')">
    <x-show-message-bags />

    <div id="payrolls-show-1" class="card bg-base-100 shadow-xl mb-6">
        <div id="payrolls-show-2" class="card-header bg-gradient-to-r from-green-50 to-teal-50 dark:from-gray-800 dark:to-gray-700 px-6 py-4 rounded-t-2xl border-b-2 border-primary/20">
            <div id="payrolls-show-3" class="flex flex-wrap items-center justify-between gap-4">
                <div id="payrolls-show-4">
                    <h2 class="card-title text-lg">
                        {{ $payroll->employee?->first_name }}
                        {{ $payroll->employee?->last_name }}
                        &mdash;
                        {{ localizeNumber(\App\Models\MonthlyAttendance::MONTH_NAMES[$payroll->month] ?? $payroll->month) }}
                        {{ localizeNumber($payroll->year) }}
                    </h2>
                    <p class="text-sm text-gray-500">
                        {{ __('Decree') }}:
                        <span class="font-medium">{{ $payroll->decree?->name ?? '—' }}</span>
                        &nbsp;|&nbsp;
                        {{ __('Status') }}:
                        <span class="badge {{ $payroll->statusBadgeClass() }} badge-sm">{{ $payroll->statusLabel() }}</span>
                    </p>
                </div>

                <div id="payrolls-show-5" class="flex gap-2 flex-wrap">
                    @if ($isEmployeeView ?? false)
                        <a href="{{ route('employee-portal.payrolls') }}" class="btn btn-sm btn-ghost">
                            {{ __('Back to Payrolls') }}
                        </a>
                    @else
                        @if ($payroll->monthlyAttendance)
                            <a href="{{ route('attendance.monthly-attendances.show', $payroll->monthly_attendance_id) }}" class="btn btn-sm btn-ghost">
                                {{ __('Back to Attendance') }}
                            </a>
                        @else
                            <a href="{{ route('attendance.monthly-attendances.index') }}" class="btn btn-sm btn-ghost">
                                {{ __('Back') }}
                            </a>
                        @endif

                        @can('salary.payrolls.destroy')
                            <form action="{{ route('salary.payrolls.destroy', $payroll) }}" method="POST" class="inline-block"
                                data-confirm="{{ __('Are you sure?') }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" @disabled($fiscalYearClosed) class="btn btn-sm btn-error {{ $fiscalYearClosed ? 'opacity-60' : '' }}" title="{{ $fiscalYearClosed ? __('This fiscal year is already closed.') : __('Delete') }}">
                                    {{ __('Delete') }}
                                </button>
                            </form>
                        @endcan
                    @endif
                </div>
            </div>
        </div>

        <div id="payrolls-show-6" class="card-body">
            {{-- Summary stats --}}
            <div id="payrolls-show-7" class="grid grid-cols-2 sm:grid-cols-4 gap-3 mt-2">
                <div id="payrolls-show-8" class="stat bg-success/20 rounded-box p-3">
                    <div id="payrolls-show-9" class="stat-title text-xs">{{ __('Total Earnings') }}</div>
                    <div id="payrolls-show-10" x-data="{ show: false }" @click="show = !show">
                        <span x-show="!show">****</span>
                        <div id="payrolls-show-11" x-show="show" class="stat-value text-base text-success">{{ formatNumber($payroll->total_earnings) }}</div>
                    </div>
                </div>
                <div id="payrolls-show-12" class="stat bg-error/20 rounded-box p-3">
                    <div id="payrolls-show-13" class="stat-title text-xs">{{ __('Total Deductions') }}</div>
                    <div id="payrolls-show-14" class="stat-value text-base text-error">{{ formatNumber($payroll->total_deductions) }}</div>
                </div>
                <div id="payrolls-show-15" class="stat bg-primary/20 rounded-box p-3">
                    <div id="payrolls-show-16" class="stat-title text-xs">{{ __('Net Payment') }}</div>
                    <div id="payrolls-show-17" x-data="{ show: false }" @click="show = !show">
                        <span x-show="!show">****</span>
                        <div id="payrolls-show-18" x-show="show" class="stat-value text-base text-primary">{{ formatNumber($payroll->net_payment) }}</div>
                    </div>
                </div>
                <div id="payrolls-show-19" class="stat bg-base-200 rounded-box p-3">
                    <div id="payrolls-show-20" class="stat-title text-xs">{{ __('Issue Date') }}</div>
                    <div id="payrolls-show-21" class="stat-value text-base">{{ formatDate($payroll->issue_date) }}</div>
                </div>
            </div>

            @if (!($isEmployeeView ?? false))
                @php
                    $transitionActions = [
                        \App\Enums\PayrollStatus::Draft->valueName() => [
                            'to' => \App\Enums\PayrollStatus::PendingManagerApproval,
                            'route' => 'salary.payrolls.transition.draft-to-pending-manager-approval',
                            'label' => __('Submit for Approval'),
                            'class' => 'btn-warning',
                        ],
                        \App\Enums\PayrollStatus::PendingManagerApproval->valueName() => [
                            'to' => \App\Enums\PayrollStatus::Approved,
                            'route' => 'salary.payrolls.transition.pending-manager-approval-to-approved',
                            'label' => __('Approve'),
                            'class' => 'btn-success',
                        ],
                        \App\Enums\PayrollStatus::Approved->valueName() => [
                            'to' => \App\Enums\PayrollStatus::Paid,
                            'route' => 'salary.payrolls.transition.approved-to-paid',
                            'label' => __('Mark as Paid'),
                            'class' => 'btn-info',
                        ],
                    ];
                    $transitionAction = $transitionActions[$payroll->status?->valueName()] ?? null;
                    $transitionPermission = $transitionAction ? $payroll->transitionPermissionTo($transitionAction['to']) : null;
                    $canTransition = $transitionPermission && auth()->user()?->can($transitionPermission);
                @endphp

                <div id="payrolls-show-22" class="divider">{{ __('Approval Workflow') }}</div>
                <div id="payrolls-show-23" class="overflow-x-auto">
                    <table class="table table-sm w-full">
                        <thead>
                            <tr>
                                <th>{{ __('From') }}</th>
                                <th>{{ __('To') }}</th>
                                <th>{{ __('Changed By') }}</th>
                                <th>{{ __('Changed At') }}</th>
                                <th>{{ __('Note') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($payroll->statusHistories as $history)
                                <tr>
                                    <td>{{ $history->from_status?->label() ?? '—' }}</td>
                                    <td>{{ $history->to_status?->label() ?? '—' }}</td>
                                    <td>{{ $history->user?->name ?? '—' }}</td>
                                    <td>{{ formatDate($history->changed_at) }}</td>
                                    <td>{{ $history->note ?? '—' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center py-4 text-gray-500">
                                        {{ __('No workflow changes recorded yet.') }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($transitionAction && $canTransition)
                    <form action="{{ route($transitionAction['route'], $payroll) }}" method="POST">
                        @csrf
                        @method('PATCH')
                        <div id="payrolls-show-24" class="flex flex-col gap-3 md:flex-row md:items-end">
                            <div id="payrolls-show-25" class="flex-1">
                                <label for="note" class="label">
                                    <span class="label-text-alt text-gray-500">{{ __('Optional') }}</span>
                                </label>
                                <x-text-input name="note" id="note" value="{{ old('note') }}" input_class="input-sm" placeholder="{{ __('Example: Approved after reviewing attendance and deductions.') }}" />
                            </div>
                            <button type="submit" @disabled($fiscalYearClosed) class="btn btn-sm {{ $transitionAction['class'] }} {{ $fiscalYearClosed ? 'opacity-60' : '' }}" title="{{ $fiscalYearClosed ? __('This fiscal year is already closed.') : $transitionAction['label'] }}">
                                {{ $transitionAction['label'] }}
                            </button>
                        </div>
                    </form>
                @endif
            @endif

            @if ($payroll->description)
                <p class="text-sm text-gray-500 mt-3">{{ $payroll->description }}</p>
            @endif

            <div id="payrolls-show-26" class="divider">{{ __('Payroll Items') }}</div>

            <div id="payrolls-show-27" class="overflow-x-auto">
                <table class="table table-sm w-full">
                    <thead>
                        <tr>
                            <th>{{ __('Description') }}</th>
                            <th>{{ __('Type') }}</th>
                            <th class="text-end">{{ __('Unit Count') }}</th>
                            <th class="text-end">{{ __('Unit Rate') }}</th>
                            <th class="text-end">{{ __('Amount') }}</th>
                            @can('salary.payroll-items.edit')
                                <th></th>
                            @endcan
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($payroll->items as $item)
                            <tr>
                                <td>{{ $item->description ?? ($item->element?->title ?? '—') }}</td>
                                <td>
                                    @if ($item->element)
                                        @if ($item->element->category?->isEarning())
                                            <span class="badge badge-success badge-sm">{{ __('Earning') }}</span>
                                        @else
                                            <span class="badge badge-error badge-sm">{{ __('Deduction') }}</span>
                                        @endif
                                    @elseif ($item->calculated_amount >= 0)
                                        <span class="badge badge-success badge-sm">{{ __('Earning') }}</span>
                                    @else
                                        <span class="badge badge-error badge-sm">{{ __('Deduction') }}</span>
                                    @endif
                                </td>
                                <td class="text-end">{{ $item->unit_count !== null ? formatNumber($item->unit_count) : '—' }}</td>
                                <td class="text-end">{{ $item->unit_rate !== null ? formatNumber($item->unit_rate) : '—' }}</td>
                                <td class="text-end {{ $item->calculated_amount >= 0 ? 'text-success' : 'text-error' }}">
                                    {{ formatNumber(abs((float) $item->calculated_amount)) }}
                                </td>
                                @can('salary.payroll-items.edit')
                                    <td class="text-end">
                                        @if (!($isEmployeeView ?? false))
                                            <x-closed-year-action-link :fiscal-year-closed="$fiscalYearClosed" href="{{ route('salary.payroll-items.edit', $item) }}" class="btn btn-xs btn-ghost">
                                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5
                                                                                         m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                                </svg>
                                            </x-closed-year-action-link>
                                        @endif
                                    </td>
                                @endcan
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-4 text-gray-500">
                                    {{ __('No payroll items found.') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr class="font-bold border-t-2">
                            <td colspan="4" class="text-end">{{ __('Net Payment') }}</td>
                            <td class="text-end text-primary" x-data="{ show: false }" @click="show = !show">
                                <span x-show="!show">****</span>
                                <div id="payrolls-show-28" x-show="show" class="stat-value text-xs text-primary">{{ formatNumber($payroll->net_payment) }}</div>
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
