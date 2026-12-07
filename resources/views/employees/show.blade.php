<x-app-layout title="{{ $employee->code }} - {{ $employee->first_name }} {{ $employee->last_name }}">
    <div id="employees-show-1" class="card bg-base-100 shadow-xl">

        {{-- Header --}}
        <div id="employees-show-2" class="card-header bg-gradient-to-r from-blue-50 to-indigo-50 dark:from-gray-800 dark:to-gray-700 px-6 py-4 rounded-t-2xl border-b-2 border-primary/20">
            <div id="employees-show-3" class="flex flex-wrap items-start justify-between gap-4">
                <div id="employees-show-4">
                    <h2 class="text-2xl font-bold text-gray-800 dark:text-white">
                        {{ $employee->first_name }} {{ $employee->last_name }}
                    </h2>
                    <div id="employees-show-5" class="flex flex-wrap gap-2 mt-2">
                        @if ($employee->code)
                            <span class="badge badge-lg badge-accent gap-2">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 20l4-16m2 16l4-16M6 9h14M4 15h14" />
                                </svg>
                                {{ $employee->code }}
                            </span>
                        @endif

                        @if ($employee->is_active)
                            <span class="badge badge-lg badge-success gap-2">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                {{ __('Active') }}
                            </span>
                        @else
                            <span class="badge badge-lg badge-error gap-2">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                {{ __('Inactive') }}
                            </span>
                        @endif

                        @if ($employee->workSite)
                            <a href="{{ route('salary.work-sites.edit', $employee->workSite) }}"
                                class="badge badge-lg badge-primary gap-2 hover:brightness-110 transition-all">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                                </svg>
                                {{ $employee->workSite->name }}
                            </a>
                        @endif

                        @if ($employee->orgChart)
                            <a href="{{ route('hr.org-charts.show', $employee->orgChart) }}"
                                class="badge badge-lg badge-secondary gap-2 hover:brightness-110 transition-all">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7" />
                                </svg>
                                {{ $employee->orgChart->title }}
                            </a>
                        @endif

                        @if ($employee->organizationUnit)
                            <a href="{{ route('hr.organization-units.show', $employee->organizationUnit) }}"
                                class="badge badge-lg badge-neutral gap-2 hover:brightness-110 transition-all">
                                {{ $employee->organizationUnit->name }}
                            </a>
                        @endif

                        @if ($employee->user)
                            <a href="{{ route('users.show', $employee->user) }}" class="badge badge-lg badge-info gap-2 hover:brightness-110 transition-all">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                </svg>
                                {{ $employee->user->name }}
                            </a>
                        @endif
                        <span class="badge badge-lg badge-emerald gap-2">
                            {{ formatMinutesAsTime($employee->leave_remain) }} {{ __('Remaining Paid Leave') }}
                        </span>
                        @if ($employee->device_id)
                            <span class="badge badge-lg badge-neutral gap-2">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                {{ __('Device ID') }} {{ $employee->device_id }}
                            </span>
                        @endif
                    </div>
                </div>

                <div id="employees-show-6" class="flex gap-2 shrink-0">
                    @can('hr.employees.edit')
                        <x-closed-year-action-link :fiscal-year-closed="$fiscalYearClosed" href="{{ route('hr.employees.edit', $employee) }}" class="btn btn-info btn-sm gap-2">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                            </svg>
                            {{ __('Edit') }}
                        </x-closed-year-action-link>
                    @endcan
                    <a href="{{ route('hr.employees.index') }}" class="btn btn-ghost btn-sm gap-2">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                        </svg>
                        {{ __('Back') }}
                    </a>
                </div>
            </div>
        </div>

        <div id="employees-show-7" class="card-body">

            {{-- Identity --}}
            <div id="employees-show-8" class="divider text-lg font-semibold">{{ __('Identity') }}</div>
            <div id="employees-show-9" class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm">
                <div id="employees-show-10" class="bg-base-200 rounded-lg px-4 py-3">
                    <div id="employees-show-11" class="text-xs text-gray-500 mb-1">{{ __('National Code') }}</div>
                    <div id="employees-show-12" class="font-semibold">{{ $employee->national_code ?? '—' }}</div>
                </div>
                <div id="employees-show-13" class="bg-base-200 rounded-lg px-4 py-3">
                    <div id="employees-show-14" class="text-xs text-gray-500 mb-1">{{ __('Passport Number') }}</div>
                    <div id="employees-show-15" class="font-semibold">{{ $employee->passport_number ?? '—' }}</div>
                </div>
                <div id="employees-show-16" class="bg-base-200 rounded-lg px-4 py-3">
                    <div id="employees-show-17" class="text-xs text-gray-500 mb-1">{{ __('Father Name') }}</div>
                    <div id="employees-show-18" class="font-semibold">{{ $employee->father_name ?? '—' }}</div>
                </div>
                <div id="employees-show-19" class="bg-base-200 rounded-lg px-4 py-3">
                    <div id="employees-show-20" class="text-xs text-gray-500 mb-1">{{ __('Nationality') }}</div>
                    <div id="employees-show-21" class="font-semibold">{{ $employee->nationality?->label() ?? '—' }}</div>
                </div>
                <div id="employees-show-22" class="bg-base-200 rounded-lg px-4 py-3">
                    <div id="employees-show-23" class="text-xs text-gray-500 mb-1">{{ __('Gender') }}</div>
                    <div id="employees-show-24" class="font-semibold">{{ $employee->gender?->label() ?? '—' }}</div>
                </div>
                <div id="employees-show-25" class="bg-base-200 rounded-lg px-4 py-3">
                    <div id="employees-show-26" class="text-xs text-gray-500 mb-1">{{ __('Marital Status') }}</div>
                    <div id="employees-show-27" class="font-semibold">{{ $employee->marital_status?->label() ?? '—' }}</div>
                </div>
                <div id="employees-show-28" class="bg-base-200 rounded-lg px-4 py-3">
                    <div id="employees-show-29" class="text-xs text-gray-500 mb-1">{{ __('Children Count') }}</div>
                    <div id="employees-show-30" class="font-semibold">{{ localizeNumber($employee->children_count) }}</div>
                </div>
                <div id="employees-show-31" class="bg-base-200 rounded-lg px-4 py-3">
                    <div id="employees-show-32" class="text-xs text-gray-500 mb-1">{{ __('Birth Date') }}</div>
                    <div id="employees-show-33" class="font-semibold">{{ $employee->birth_date ? formatDate($employee->birth_date) : '—' }}</div>
                </div>
                <div id="employees-show-34" class="bg-base-200 rounded-lg px-4 py-3">
                    <div id="employees-show-35" class="text-xs text-gray-500 mb-1">{{ __('Birth Place') }}</div>
                    <div id="employees-show-36" class="font-semibold">{{ $employee->birth_place ?? '—' }}</div>
                </div>
                <div id="employees-show-37" class="bg-base-200 rounded-lg px-4 py-3">
                    <div id="employees-show-38" class="text-xs text-gray-500 mb-1">{{ __('Duty Status') }}</div>
                    <div id="employees-show-39" class="font-semibold">{{ $employee->duty_status?->label() ?? '—' }}</div>
                </div>
            </div>

            {{-- Organization --}}
            <div id="employees-show-40" class="divider text-lg font-semibold">{{ __('Organization') }}</div>
            <div id="employees-show-41" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 text-sm">
                <div id="employees-show-42" class="bg-base-200 rounded-lg px-4 py-3">
                    <div id="employees-show-43" class="text-xs text-gray-500 mb-1">{{ __('Work Site') }}</div>
                    @if ($employee->workSite)
                        <a href="{{ route('salary.work-sites.edit', $employee->workSite) }}" class="font-semibold link link-primary hover:link-hover">
                            {{ $employee->workSite->name }}
                        </a>
                    @else
                        <div id="employees-show-44" class="font-semibold">—</div>
                    @endif
                </div>
                <div id="employees-show-45" class="bg-base-200 rounded-lg px-4 py-3">
                    <div id="employees-show-46" class="text-xs text-gray-500 mb-1">{{ __('Org Chart Position') }}</div>
                    @if ($employee->orgChart)
                        <a href="{{ route('hr.org-charts.show', $employee->orgChart) }}" class="font-semibold link link-primary hover:link-hover">
                            {{ $employee->orgChart->title }}
                        </a>
                    @else
                        <div id="employees-show-47" class="font-semibold">—</div>
                    @endif
                </div>
                <div id="employees-show-48" class="bg-base-200 rounded-lg px-4 py-3">
                    <div id="employees-show-49" class="text-xs text-gray-500 mb-1">{{ __('Organization Unit') }}</div>
                    @if ($employee->organizationUnit)
                        <a href="{{ route('hr.organization-units.show', $employee->organizationUnit) }}" class="font-semibold link link-primary hover:link-hover">
                            {{ $employee->organizationUnit->name }}
                        </a>
                    @else
                        <div id="employees-show-50" class="font-semibold">—</div>
                    @endif
                </div>
                <div id="employees-show-51" class="bg-base-200 rounded-lg px-4 py-3">
                    <div id="employees-show-52" class="text-xs text-gray-500 mb-1">{{ __('Contract Framework') }}</div>
                    @if ($employee->workSiteContract)
                        <a href="{{ route('salary.work-site-contracts.edit', $employee->workSiteContract) }}" class="font-semibold link link-primary hover:link-hover">
                            {{ $employee->workSiteContract->name }}
                        </a>
                    @else
                        <div id="employees-show-53" class="font-semibold">—</div>
                    @endif
                </div>
                <div id="employees-show-54" class="bg-base-200 rounded-lg px-4 py-3">
                    <div id="employees-show-55" class="text-xs text-gray-500 mb-1">{{ __('Work Shift') }}</div>
                    @if ($employee->workShift)
                        <a href="{{ route('attendance.work-shifts.edit', $employee->workShift) }}" class="font-semibold link link-primary hover:link-hover">
                            {{ $employee->workShift->name }}
                        </a>
                    @else
                        <div id="employees-show-56" class="font-semibold">—</div>
                    @endif
                </div>
            </div>

            {{-- Contact --}}
            <div id="employees-show-57" class="divider text-lg font-semibold">{{ __('Contact') }}</div>
            <div id="employees-show-58" class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                <div id="employees-show-59" class="bg-base-200 rounded-lg px-4 py-3">
                    <div id="employees-show-60" class="text-xs text-gray-500 mb-1">{{ __('Phone') }}</div>
                    @if ($employee->phone)
                        <a href="tel:{{ $employee->phone }}" class="font-semibold link link-primary hover:link-hover">
                            {{ $employee->phone }}
                        </a>
                    @else
                        <div id="employees-show-61" class="font-semibold">—</div>
                    @endif
                </div>
                <div id="employees-show-62" class="bg-base-200 rounded-lg px-4 py-3 md:col-span-2">
                    <div id="employees-show-63" class="text-xs text-gray-500 mb-1">{{ __('Address') }}</div>
                    <div id="employees-show-64" class="font-semibold">{{ $employee->address ?? '—' }}</div>
                </div>
            </div>

            {{-- Insurance --}}
            <div id="employees-show-65" class="divider text-lg font-semibold">{{ __('Insurance') }}</div>
            <div id="employees-show-66" class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                <div id="employees-show-67" class="bg-base-200 rounded-lg px-4 py-3">
                    <div id="employees-show-68" class="text-xs text-gray-500 mb-1">{{ __('Insurance Number') }}</div>
                    <div id="employees-show-69" class="font-semibold">{{ $employee->insurance_number ?? '—' }}</div>
                </div>
                <div id="employees-show-70" class="bg-base-200 rounded-lg px-4 py-3">
                    <div id="employees-show-71" class="text-xs text-gray-500 mb-1">{{ __('Insurance Type') }}</div>
                    <div id="employees-show-72" class="font-semibold">{{ $employee->insurance_type?->label() ?? '—' }}</div>
                </div>
            </div>

            {{-- Banking --}}
            <div id="employees-show-73" class="divider text-lg font-semibold">{{ __('Banking') }}</div>
            <div id="employees-show-74" class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                <div id="employees-show-75" class="bg-base-200 rounded-lg px-4 py-3">
                    <div id="employees-show-76" class="text-xs text-gray-500 mb-1">{{ __('Bank Name') }}</div>
                    <div id="employees-show-77" class="font-semibold">{{ $employee->bank_name ?? '—' }}</div>
                </div>
                <div id="employees-show-78" class="bg-base-200 rounded-lg px-4 py-3">
                    <div id="employees-show-79" class="text-xs text-gray-500 mb-1">{{ __('Bank Account') }}</div>
                    <div id="employees-show-80" class="font-semibold font-mono tracking-wide">{{ $employee->bank_account ?? '—' }}</div>
                </div>
                <div id="employees-show-81" class="bg-base-200 rounded-lg px-4 py-3">
                    <div id="employees-show-82" class="text-xs text-gray-500 mb-1">{{ __('Card Number') }}</div>
                    <div id="employees-show-83" class="font-semibold font-mono tracking-widest">{{ $employee->card_number ?? '—' }}</div>
                </div>
                <div id="employees-show-84" class="bg-base-200 rounded-lg px-4 py-3">
                    <div id="employees-show-85" class="text-xs text-gray-500 mb-1">{{ __('Shaba Number') }}</div>
                    <div id="employees-show-86" class="font-semibold font-mono tracking-wide">{{ $employee->shaba_number ?? '—' }}</div>
                </div>
            </div>

            {{-- Education --}}
            <div id="employees-show-87" class="divider text-lg font-semibold">{{ __('Education') }}</div>
            <div id="employees-show-88" class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                <div id="employees-show-89" class="bg-base-200 rounded-lg px-4 py-3">
                    <div id="employees-show-90" class="text-xs text-gray-500 mb-1">{{ __('Education Level') }}</div>
                    <div id="employees-show-91" class="font-semibold">{{ $employee->education_level?->label() ?? '—' }}</div>
                </div>
                <div id="employees-show-92" class="bg-base-200 rounded-lg px-4 py-3">
                    <div id="employees-show-93" class="text-xs text-gray-500 mb-1">{{ __('Field of Study') }}</div>
                    <div id="employees-show-94" class="font-semibold">{{ $employee->field_of_study ?? '—' }}</div>
                </div>
            </div>

            {{-- Employment --}}
            <div id="employees-show-95" class="divider text-lg font-semibold">{{ __('Employment') }}</div>
            <div id="employees-show-96" class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm">
                <div id="employees-show-97" class="bg-base-200 rounded-lg px-4 py-3">
                    <div id="employees-show-98" class="text-xs text-gray-500 mb-1">{{ __('Employment Type') }}</div>
                    <div id="employees-show-99" class="font-semibold">{{ $employee->employment_type?->label() ?? '—' }}</div>
                </div>
                <div id="employees-show-100" class="bg-base-200 rounded-lg px-4 py-3">
                    <div id="employees-show-101" class="text-xs text-gray-500 mb-1">{{ __('Contract Start Date') }}</div>
                    <div id="employees-show-102" class="font-semibold">{{ $employee->contract_start_date ? formatDate($employee->contract_start_date) : '—' }}</div>
                </div>
                <div id="employees-show-103" class="bg-base-200 rounded-lg px-4 py-3">
                    <div id="employees-show-104" class="text-xs text-gray-500 mb-1">{{ __('Contract End Date') }}</div>
                    <div id="employees-show-105" class="font-semibold {{ $employee->contract_end_date && $employee->contract_end_date->isPast() ? 'text-error' : '' }}">
                        {{ $employee->contract_end_date ? formatDate($employee->contract_end_date) : '—' }}
                    </div>
                </div>
            </div>

            {{-- Salary and payroll --}}
            <div id="employees-show-106" class="divider text-lg font-semibold">{{ __('Salary and Payroll') }}</div>

            @php
                $currentDecree = $employee->salaryDecrees->firstWhere('is_active', true);
                $latestPayroll = $employee->payrolls->first();
            @endphp

            <div id="employees-show-107" class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                <div id="employees-show-108" class="rounded-box border border-base-300 bg-base-200/40 p-4">
                    <div id="employees-show-109" class="flex items-start justify-between gap-3">
                        <h3 class="font-semibold">{{ __('Current Salary Decree') }}</h3>
                        @can('salary.salary-decrees.index')
                            <a href="{{ route('salary.salary-decrees.index', ['employee_id' => $employee->id]) }}" class="link link-primary text-sm">
                                {{ __('View All') }}
                            </a>
                        @endcan
                    </div>

                    @if ($currentDecree)
                        <div id="employees-show-110" class="mt-3 grid grid-cols-2 gap-3 text-sm">
                            <div id="employees-show-111">
                                <div id="employees-show-112" class="text-xs text-base-content/60">{{ __('Decree Name') }}</div>
                                <div id="employees-show-113" class="font-semibold">{{ $currentDecree->name ?? '—' }}</div>
                            </div>
                            <div id="employees-show-114">
                                <div id="employees-show-115" class="text-xs text-base-content/60">{{ __('Daily Wage') }}</div>
                                <div id="employees-show-116" class="font-semibold">{{ $currentDecree->daily_wage !== null ? formatNumber($currentDecree->daily_wage) : '—' }}</div>
                            </div>
                            <div id="employees-show-117">
                                <div id="employees-show-118" class="text-xs text-base-content/60">{{ __('Start Date') }}</div>
                                <div id="employees-show-119" class="font-semibold">{{ formatDate($currentDecree->start_date) }}</div>
                            </div>
                            <div id="employees-show-120">
                                <div id="employees-show-121" class="text-xs text-base-content/60">{{ __('End Date') }}</div>
                                <div id="employees-show-122" class="font-semibold">{{ $currentDecree->end_date ? formatDate($currentDecree->end_date) : '—' }}</div>
                            </div>
                        </div>

                        @if ($currentDecree->benefits->isNotEmpty())
                            <div id="employees-show-123" class="mt-4 flex flex-wrap gap-2">
                                @foreach ($currentDecree->benefits as $benefit)
                                    <span class="badge badge-outline gap-1">
                                        {{ $benefit->element?->title ?? __('Payroll Element') }}:
                                        {{ formatNumber($benefit->element_value) }}
                                    </span>
                                @endforeach
                            </div>
                        @endif

                        @can('salary.salary-decrees.edit')
                            <a href="{{ route('salary.salary-decrees.edit', $currentDecree) }}" class="btn btn-sm btn-outline mt-4">
                                {{ __('View') }}
                            </a>
                        @endcan
                    @else
                        <p class="mt-3 text-sm text-base-content/60">{{ __('No salary decrees found.') }}</p>
                    @endif
                </div>

                <div id="employees-show-124" class="rounded-box border border-base-300 bg-base-200/40 p-4">
                    <div id="employees-show-125" class="flex items-start justify-between gap-3">
                        <h3 class="font-semibold">{{ __('Latest Payroll') }}</h3>
                        @can('salary.payrolls.index')
                            <a href="{{ route('salary.payrolls.index', ['employee_id' => $employee->id]) }}" class="link link-primary text-sm">
                                {{ __('View All') }}
                            </a>
                        @endcan
                    </div>

                    @if ($latestPayroll)
                        <div id="employees-show-126" class="mt-3 grid grid-cols-2 gap-3 text-sm">
                            <div id="employees-show-127">
                                <div id="employees-show-128" class="text-xs text-base-content/60">{{ __('Period') }}</div>
                                <div id="employees-show-129" class="font-semibold">
                                    {{ localizeNumber(\App\Models\MonthlyAttendance::MONTH_NAMES[$latestPayroll->month] ?? $latestPayroll->month) }}
                                    {{ localizeNumber($latestPayroll->year) }}
                                </div>
                            </div>
                            <div id="employees-show-130">
                                <div id="employees-show-131" class="text-xs text-base-content/60">{{ __('Status') }}</div>
                                <span class="badge badge-sm {{ $latestPayroll->statusBadgeClass() }}">{{ $latestPayroll->statusLabel() }}</span>
                            </div>
                            <div id="employees-show-132">
                                <div id="employees-show-133" class="text-xs text-base-content/60">{{ __('Total Earnings') }}</div>
                                <div id="employees-show-134" class="font-semibold text-success">{{ formatNumber($latestPayroll->total_earnings) }}</div>
                            </div>
                            <div id="employees-show-135">
                                <div id="employees-show-136" class="text-xs text-base-content/60">{{ __('Total Deductions') }}</div>
                                <div id="employees-show-137" class="font-semibold text-error">{{ formatNumber($latestPayroll->total_deductions) }}</div>
                            </div>
                            <div id="employees-show-138" class="col-span-2">
                                <div id="employees-show-139" class="text-xs text-base-content/60">{{ __('Net Payment') }}</div>
                                <div id="employees-show-140" class="font-semibold text-primary">{{ formatNumber($latestPayroll->net_payment) }}</div>
                            </div>
                        </div>

                        @can('salary.payrolls.show')
                            <a href="{{ route('salary.payrolls.show', $latestPayroll) }}" class="btn btn-sm btn-outline mt-4">
                                {{ __('View Payroll') }}
                            </a>
                        @endcan
                    @else
                        <p class="mt-3 text-sm text-base-content/60">{{ __('No payrolls found') }}</p>
                    @endif
                </div>
            </div>

            <div id="employees-show-141" class="mt-4 rounded-box border border-base-300 overflow-x-auto">
                <div id="employees-show-142" class="flex items-center justify-between gap-3 px-4 pt-4">
                    <h3 class="font-semibold">{{ __('Recent Monthly Attendances') }}</h3>
                    @can('attendance.monthly-attendances.index')
                        <a href="{{ route('attendance.monthly-attendances.index', ['employee_id' => $employee->id]) }}" class="link link-primary text-sm">
                            {{ __('View All') }}
                        </a>
                    @endcan
                </div>
                <table class="table table-sm mt-2">
                    <thead>
                        <tr>
                            <th>{{ __('Period') }}</th>
                            <th>{{ __('Present') }}</th>
                            <th>{{ __('Absent') }}</th>
                            <th>{{ __('Overtime') }}</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($employee->monthlyAttendances->take(5) as $attendance)
                            <tr>
                                <td>{{ $attendance->month_name }} {{ localizeNumber($attendance->year) }}</td>
                                <td>{{ localizeNumber($attendance->present_days) }}</td>
                                <td>{{ localizeNumber($attendance->absent_days) }}</td>
                                <td>{{ formatMinutesAsTime($attendance->overtime + $attendance->auto_overtime) }}</td>
                                <td class="text-end">
                                    @can('attendance.monthly-attendances.show')
                                        <a href="{{ route('attendance.monthly-attendances.show', $attendance) }}" class="btn btn-xs btn-ghost">
                                            {{ __('View') }}
                                        </a>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-4 text-center text-base-content/60">{{ __('No monthly attendance records found.') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div id="employees-show-143" class="mt-4 rounded-box border border-base-300 overflow-x-auto">
                <div id="employees-show-144" class="flex items-center justify-between gap-3 px-4 pt-4">
                    <h3 class="font-semibold">{{ __('Payroll History') }}</h3>
                    @can('salary.payrolls.index')
                        <a href="{{ route('salary.payrolls.index', ['employee_id' => $employee->id]) }}" class="link link-primary text-sm">
                            {{ __('View All') }}
                        </a>
                    @endcan
                </div>
                <table class="table table-sm mt-2">
                    <thead>
                        <tr>
                            <th>{{ __('Period') }}</th>
                            <th class="text-end">{{ __('Total Earnings') }}</th>
                            <th class="text-end">{{ __('Total Deductions') }}</th>
                            <th class="text-end">{{ __('Net Payment') }}</th>
                            <th>{{ __('Status') }}</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($employee->payrolls->take(5) as $payroll)
                            <tr>
                                <td>{{ localizeNumber(\App\Models\MonthlyAttendance::MONTH_NAMES[$payroll->month] ?? $payroll->month) }} {{ localizeNumber($payroll->year) }}</td>
                                <td class="text-end text-success">{{ formatNumber($payroll->total_earnings) }}</td>
                                <td class="text-end text-error">{{ formatNumber($payroll->total_deductions) }}</td>
                                <td class="text-end font-semibold text-primary">{{ formatNumber($payroll->net_payment) }}</td>
                                <td><span class="badge badge-sm {{ $payroll->statusBadgeClass() }}">{{ $payroll->statusLabel() }}</span></td>
                                <td class="text-end">
                                    @can('salary.payrolls.show')
                                        <a href="{{ route('salary.payrolls.show', $payroll) }}" class="btn btn-xs btn-ghost">{{ __('View') }}</a>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-4 text-center text-base-content/60">{{ __('No payrolls found') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Account User --}}
            @if ($employee->user)
                <div id="employees-show-145" class="divider text-lg font-semibold">{{ __('System Account') }}</div>
                <div id="employees-show-146" class="bg-base-200 rounded-lg px-4 py-3 flex items-center gap-4 text-sm">
                    <div id="employees-show-147" class="avatar avatar-placeholder">
                        <div id="employees-show-148" class="bg-primary text-primary-content rounded-full w-10">
                            <span class="text-lg font-bold">{{ mb_substr($employee->user->name, 0, 1) }}</span>
                        </div>
                    </div>
                    <div id="employees-show-149">
                        <div id="employees-show-150" class="text-xs text-gray-500 mb-0.5">{{ __('Linked User Account') }}</div>
                        <a href="{{ route('users.show', $employee->user) }}" class="font-semibold link link-primary hover:link-hover">
                            {{ $employee->user->name }}
                        </a>
                        <span class="text-gray-400 text-xs ms-2">{{ $employee->user->email }}</span>
                    </div>
                </div>
            @endif

            {{-- Actions --}}
            <div id="employees-show-151" class="card-actions justify-between mt-8">
                <a href="{{ route('hr.employees.index') }}" class="btn btn-ghost gap-2">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                    </svg>
                    {{ __('Back') }}
                </a>
                @can('hr.employees.edit')
                    <x-closed-year-action-link :fiscal-year-closed="$fiscalYearClosed" href="{{ route('hr.employees.edit', $employee) }}" class="btn btn-primary gap-2">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                        </svg>
                        {{ __('Edit') }}
                    </x-closed-year-action-link>
                @endcan
            </div>

        </div>
    </div>
</x-app-layout>
