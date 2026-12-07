@php
    use App\Enums\FiscalYearSection;
@endphp

<x-platform-layout :title="__('Create Company')">
    <x-show-message-bags />

    <div id="companies-create-1" class="card bg-base-100 shadow-xl">
        <div id="companies-create-2" class="card-body">
            <div id="companies-create-3" class="flex items-center gap-1">
                <h1 class="card-title">{{ __('Add Company') }}</h1>
                <x-user-guide-link source="management/system/companies/getting-started-fiscal-year.md" />
            </div>
            <form action="{{ route('companies.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                @if ($previousYears->isNotEmpty())
                    <fieldset id="previousYears" class="grid grid-cols-1 sm:grid-cols-2 gap-6 border p-5 my-3"
                        x-data="{
                            subjectsChecked: @js(in_array(FiscalYearSection::SUBJECTS->value, old('tables_to_copy', array_map(fn ($c) => $c->value, FiscalYearSection::cases())))),
                        }">
                    <legend>{{ __('Previous Years') }}</legend>
                    <div id="companies-create-4" class="fieldset">
                        <label for="source_year_id" class="label">
                            <span>{{ __('Copy Data From') }}</span>
                        </label>
                        <select class="select w-full" id="source_year_id" name="source_year_id">
                            <option value="">{{ __('Select Source Fiscal Year') }}</option>
                            @foreach ($previousYears as $year)
                                <option value="{{ $year->id }}" {{ old('source_year_id') == $year->id ? 'selected' : '' }}>{{ $year->name }} - {{ $year->fiscal_year }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div id="companies-create-5" class="fieldset">
                        <label class="label">
                            <span>{{ __('Select Tables to Copy') }}</span>
                        </label>
                        <div id="companies-create-6" class="overflow-x-auto">
                            <table class="table w-full">
                                <thead>
                                    <tr>
                                        <th>{{ __('Select') }}</th>
                                        <th>{{ __('Table Name') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @php $oldTables = old('tables_to_copy', array_map(fn ($c) => $c->value, FiscalYearSection::cases())); @endphp
                                    @foreach (FiscalYearSection::ui() as $key => $value)
                                        @php $isSubjects = $key === FiscalYearSection::SUBJECTS->value; @endphp
                                        <tr>
                                            <td x-bind:title="{{ $isSubjects ? 'false' : '!subjectsChecked' }} ? @js(__('Please select Subjects first')) : ''"
                                                x-bind:class="({{ $isSubjects ? 'false' : '!subjectsChecked' }}) ? '[&_label]:cursor-not-allowed [&_input]:cursor-not-allowed' : ''">
                                                @if ($isSubjects)
                                                    <x-checkbox name="tables_to_copy[]" :value="$key" id="table_{{ $key }}" :checked="true" title=""
                                                        x-model="subjectsChecked" x-effect="subjectsChecked = true" />
                                                @else
                                                    <x-checkbox name="tables_to_copy[]" :value="$key" id="table_{{ $key }}" :checked="true" title=""
                                                        x-bind:disabled="!subjectsChecked" x-effect="$el.checked = subjectsChecked" />
                                                @endif
                                            </td>
                                            <td>
                                                <label for="table_{{ $key }}">{{ $value }}</label>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                    </fieldset>
                @endif

                <fieldset id="companyForm" class="grid grid-cols-1 sm:grid-cols-2 gap-6 border p-5 my-3">
                    <legend>{{ __('company') }}</legend>
                    <div id="companies-create-7" class="col-span-2 md:col-span-1">
                        <x-input name="name" id="name" title="{{ __('Company name') }}" :value="old('name', $company->name ?? '')" required />
                    </div>
                    <div id="companies-create-8" class="col-span-2 md:col-span-1">
                        <x-input name="fiscal_year" id="fiscal_year" title="{{ __('Fiscal year') }}" :value="old('fiscal_year', $company->fiscal_year ?? '')" required />
                    </div>
                    <div id="companies-create-9" class="flex flex-wrap gap-2">
                        <div id="companies-create-10" class="col-span-2 md:col-span-1">
                            <x-file-input name="logo" title="{{ __('Company logo') }}" accept="image/*" />
                        </div>
                    </div>
                    <div id="companies-create-11" class="col-span-2 md:col-span-1">
                        <x-input name="currency" id="currency" title="{{ __('Currency') }}" :value="old('currency', $company->currency ?? '')" />
                    </div>
                    <fieldset class="col-span-2 grid grid-cols-1 gap-6 border p-5 sm:grid-cols-2">
                        <legend>
                            <span class="inline-flex items-center gap-1">
                                {{ __('Moadian') }}
                                <x-user-guide-link source="invoices/sells/moadian-histories/how-to-use-moadian.md" />
                            </span>
                        </legend>
                        <div id="companies-create-12">
                            <x-input name="moadian_username" id="moadian_username" title="{{ __('Moadian Username') }}" :value="old('moadian_username', '')" />
                        </div>
                        <div id="companies-create-13">
                            <x-input name="tax_id" id="tax_id" title="{{ __('Tax ID') }}" :value="old('tax_id', '')" />
                        </div>
                        <div id="companies-create-14">
                            <x-file-input name="certificate" title="{{ __('SSL Certificate') }}" accept=".crt,.cer" />
                            <p class="text-sm text-base-content/60 mt-1">{{ __('Allowed certificate files: .crt or .cer with a valid X.509 certificate.') }}</p>
                        </div>
                        <div id="companies-create-15">
                            <x-file-input name="private_key" title="{{ __('Private Key') }}" accept=".pem,.key" />
                            <p class="text-sm text-base-content/60 mt-1">{{ __('Allowed private key files: .pem or .key with PEM-formatted content.') }}</p>
                        </div>
                    </fieldset>
                    <div id="companies-create-16" class="col-span-2">
                        <div id="companies-create-17" class="col-span-2">
                            <x-textarea name="address" id="address" title="{{ __('Address') }}" :value="old('address', $company->address ?? '')" />
                        </div>
                    </div>
                    <div id="companies-create-18" class="col-span-2 md:col-span-1">
                        <x-input name="economical_code" id="economical_code" title="{{ __('Economical Code') }}" :value="old('economical_code', $company->economical_code ?? '')" />
                    </div>
                    <div id="companies-create-19" class="col-span-2 md:col-span-1">
                        <x-input name="national_code" id="national_code" title="{{ __('National Code') }}" :value="old('national_code', $company->national_code ?? '')" />
                    </div>
                    <div id="companies-create-20" class="col-span-2 md:col-span-1">
                        <x-input name="postal_code" id="postal_code" title="{{ __('Postal Code') }}" :value="old('postal_code', $company->postal_code ?? '')" />
                    </div>
                    <div id="companies-create-21" class="col-span-2 md:col-span-1">
                        <x-input name="phone_number" id="phone_number" title="{{ __('Phone number') }}" :value="old('phone_number', $company->phone_number ?? '')" />
                    </div>
                </fieldset>
                <div id="companies-create-22" class="card-actions">
                    <button type="submit" class="btn btn-primary">{{ __('Create') }}</button>
                </div>
            </form>
        </div>
    </div>
</x-platform-layout>
