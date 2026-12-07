{{-- Shared form fields for Employee create / edit --}}

{{-- Section: Identity --}}
<div id="employees-form-1" class="divider text-sm font-semibold">{{ __('Identity') }}</div>
<div id="employees-form-2" class="grid grid-cols-1 md:grid-cols-3 gap-4">

    <div id="employees-form-3">
        <x-input name="code" id="code" title="{{ __('Personnel Code') }}" :value="old('code', $employee->code ?? '')" placeholder="EMP-0001" required />
    </div>

    <div id="employees-form-4">
        <x-input name="first_name" id="first_name" title="{{ __('First Name') }}" :value="old('first_name', $employee->first_name ?? '')" required />
    </div>

    <div id="employees-form-5">
        <x-input name="last_name" id="last_name" title="{{ __('Last Name') }}" :value="old('last_name', $employee->last_name ?? '')" required />
    </div>

    <div id="employees-form-6">
        <x-input name="father_name" id="father_name" title="{{ __('Father Name') }}" :value="old('father_name', $employee->father_name ?? '')" />
    </div>

    <div id="employees-form-7">
        <x-input name="national_code" id="national_code" title="{{ __('National Code') }}" :value="old('national_code', $employee->national_code ?? '')" placeholder="0000000000" />
    </div>

    <div id="employees-form-8">
        <x-input name="passport_number" id="passport_number" title="{{ __('Passport Number') }}" :value="old('passport_number', $employee->passport_number ?? '')" />
    </div>

    <div id="employees-form-9">
        <x-select name="nationality" id="nationality" title="{{ __('Nationality') }}" :options="$nationalities" :selected="old('nationality', isset($employee) ? $employee->nationality?->valueName() : 'iranian')" required />
    </div>

    <div id="employees-form-10">
        <x-select name="gender" id="gender" title="{{ __('Gender') }}" :options="$genders" :selected="old('gender', isset($employee) ? $employee->gender?->valueName() : '')" />
    </div>

    <div id="employees-form-11">
        <x-select name="marital_status" id="marital_status" title="{{ __('Marital Status') }}" :options="$maritalStatuses" :selected="old('marital_status', isset($employee) ? $employee->marital_status?->valueName() : '')" />
    </div>

    <div id="employees-form-12">
        <x-input name="children_count" id="children_count" type="number" title="{{ __('Children Count') }}" :value="old('children_count', $employee->children_count ?? 0)" placeholder="0" />
    </div>

    <div id="employees-form-13">
        <x-date-picker name="birth_date" id="birth_date" title="{{ __('Birth Date') }}" :value="old('birth_date', isset($employee) ? $employee->birth_date?->format('Y-m-d') : '')" />
    </div>

    <div id="employees-form-14">
        <x-input name="birth_place" id="birth_place" title="{{ __('Birth Place') }}" :value="old('birth_place', $employee->birth_place ?? '')" />
    </div>

    <div id="employees-form-15">
        <x-select name="duty_status" id="duty_status" title="{{ __('Duty Status') }}" :options="$dutyStatuses" :selected="old('duty_status', isset($employee) ? $employee->duty_status?->valueName() : '')" />
    </div>

    <div id="employees-form-16">
        <x-input name="device_id" id="device_id" title="{{ __('Device ID') }}" :value="old('device_id', $employee->device_id ?? '')" placeholder="{{ __('Attendance device ID') }}" />
    </div>

</div>
{{-- Section: Organization --}}
<div id="employees-form-17" class="divider text-sm font-semibold">{{ __('Organization') }}</div>
<div id="employees-form-18" class="grid grid-cols-1 md:grid-cols-3 gap-4">

    <div id="employees-form-19">
        <x-select name="work_site_id" id="work_site_id" title="{{ __('Work Site') }}" :title2="'<a href=\'' . route('salary.work-sites.create') . '\' target=\'_blank\' class=\'link link-primary text-xs\'>+ ' . __('New') . '</a>'"
            :options="$workSites->mapWithKeys(fn($ws) => [$ws->id => $ws->name])->toArray()" :selected="old('work_site_id', $employee->work_site_id ?? '')" required />
    </div>

    <div id="employees-form-20">
        <x-select name="org_chart_id" id="org_chart_id" title="{{ __('Org Chart Position') }}" :title2="'<a href=\'' . route('hr.org-charts.create') . '\' target=\'_blank\' class=\'link link-primary text-xs\'>+ ' . __('New') . '</a>'"
            :options="['' => __('— None —')] + $orgCharts->mapWithKeys(fn($oc) => [$oc->id => $oc->title])->toArray()"
            :selected="old('org_chart_id', $employee->org_chart_id ?? '')" />
    </div>

    <div id="employees-form-21">
        <x-select name="organization_unit_id" id="organization_unit_id" title="{{ __('Organization Unit') }}" :title2="'<a href=\'' . route('hr.organization-units.create') . '\' target=\'_blank\' class=\'link link-primary text-xs\'>+ ' . __('New') . '</a>'"
            :options="['' => __('— None —')] + $organizationUnits->mapWithKeys(fn($unit) => [$unit->id => $unit->name])->toArray()"
            :selected="old('organization_unit_id', $employee->organization_unit_id ?? '')" />
    </div>

    <div id="employees-form-22">
        <x-select name="contract_framework_id" id="contract_framework_id" title="{{ __('Contract Framework') }}" :title2="'<a href=\'' . route('salary.work-site-contracts.create') . '\' target=\'_blank\' class=\'link link-primary text-xs\'>+ ' . __('New') . '</a>'"
            :options="['' => __('— None —')] + $workSiteContracts->mapWithKeys(fn($cf) => [$cf->id => $cf->name])->toArray()"
            :selected="old('contract_framework_id', $employee->contract_framework_id ?? '')" />
    </div>

    <div id="employees-form-23">
        <x-select name="work_shift_id" id="work_shift_id" title="{{ __('Work Shift') }}" :title2="'<a href=\'' . route('attendance.work-shifts.create') . '\' target=\'_blank\' class=\'link link-primary text-xs\'>+ ' . __('New') . '</a>'"
            :options="['' => __('— None —')] + $workShifts->mapWithKeys(fn($ws) => [$ws->id => $ws->name])->toArray()" required 
            :selected="old('work_shift_id', $employee->work_shift_id ?? '')" />
    </div>

     @if (isset($employee) && $employee->exists)
        <div id="employees-form-24">
            <x-input name="leave_remain" id="leave_remain" title="{{ __('Remaining Paid Leave (minutes)') }}" :value="old('leave_remain', $employee->leave_remain ?? '')" placeholder="1200" />
        </div>
    @endif

</div>
{{-- Section: Contact --}}
<div id="employees-form-25" class="divider text-sm font-semibold">{{ __('Contact') }}</div>
<div id="employees-form-26" class="grid grid-cols-1 md:grid-cols-2 gap-4">

    <div id="employees-form-27">
        <x-input name="phone" id="phone" title="{{ __('Phone') }}" :value="old('phone', $employee->phone ?? '')" placeholder="09xxxxxxxxx" />
    </div>

    <div id="employees-form-28" class="md:col-span-2">
        <x-textarea name="address" id="address" title="{{ __('Address') }}" :value="old('address', $employee->address ?? '')" />
    </div>

</div>

{{-- Section: Insurance --}}
<div id="employees-form-29" class="divider text-sm font-semibold">{{ __('Insurance') }}</div>
<div id="employees-form-30" class="grid grid-cols-1 md:grid-cols-2 gap-4">

    <div id="employees-form-31">
        <x-input name="insurance_number" id="insurance_number" title="{{ __('Insurance Number') }}" :value="old('insurance_number', $employee->insurance_number ?? '')" />
    </div>

    <div id="employees-form-32">
        <x-select name="insurance_type" id="insurance_type" title="{{ __('Insurance Type') }}" :options="$insuranceTypes" :selected="old('insurance_type', isset($employee) ? $employee->insurance_type?->valueName() : '')" />
    </div>

</div>

{{-- Section: Banking --}}
<div id="employees-form-33" class="divider text-sm font-semibold">{{ __('Banking') }}</div>
<div id="employees-form-34" class="grid grid-cols-1 md:grid-cols-2 gap-4">

    <div id="employees-form-35">
        <x-input name="bank_name" id="bank_name" title="{{ __('Bank Name') }}" :value="old('bank_name', $employee->bank_name ?? '')" />
    </div>

    <div id="employees-form-36">
        <x-input name="bank_account" id="bank_account" title="{{ __('Bank Account') }}" :value="old('bank_account', $employee->bank_account ?? '')" />
    </div>

    <div id="employees-form-37">
        <x-input name="card_number" id="card_number" title="{{ __('Card Number') }}" :value="old('card_number', $employee->card_number ?? '')" placeholder="xxxx-xxxx-xxxx-xxxx" />
    </div>

    <div id="employees-form-38">
        <x-input name="shaba_number" id="shaba_number" title="{{ __('Shaba Number') }}" :value="old('shaba_number', $employee->shaba_number ?? '')" placeholder="IR..." />
    </div>

</div>

{{-- Section: Education --}}
<div id="employees-form-39" class="divider text-sm font-semibold">{{ __('Education') }}</div>
<div id="employees-form-40" class="grid grid-cols-1 md:grid-cols-2 gap-4">

    <div id="employees-form-41">
        <x-select name="education_level" id="education_level" title="{{ __('Education Level') }}" :options="$educationLevels" :selected="old('education_level', isset($employee) ? $employee->education_level?->valueName() : '')" />
    </div>

    <div id="employees-form-42">
        <x-input name="field_of_study" id="field_of_study" title="{{ __('Field of Study') }}" :value="old('field_of_study', $employee->field_of_study ?? '')" />
    </div>

</div>

{{-- Section: Employment --}}
<div id="employees-form-43" class="divider text-sm font-semibold">{{ __('Employment') }}</div>
<div id="employees-form-44" class="grid grid-cols-1 md:grid-cols-3 gap-4">

    <div id="employees-form-45">
        <x-select name="employment_type" id="employment_type" title="{{ __('Employment Type') }}" :options="$employmentTypes" :selected="old('employment_type', isset($employee) ? $employee->employment_type?->valueName() : '')" />
    </div>

    <div id="employees-form-46">
        <x-date-picker name="contract_start_date" id="contract_start_date" title="{{ __('Contract Start Date') }}" :value="old('contract_start_date', isset($employee) ? $employee->contract_start_date?->format('Y-m-d') : '')" />
    </div>

    <div id="employees-form-47">
        <x-date-picker name="contract_end_date" id="contract_end_date" title="{{ __('Contract End Date') }}" :value="old('contract_end_date', isset($employee) ? $employee->contract_end_date?->format('Y-m-d') : '')" />
    </div>

</div>



{{-- Active toggle --}}
<div id="employees-form-48" class="mt-4">
    <label class="label cursor-pointer justify-start gap-3">
        <x-checkbox name="is_active" id="is_active" :title="__('Active')" value="1" :checked="old('is_active', $employee->is_active ?? true)"/>
    </label>
</div>
