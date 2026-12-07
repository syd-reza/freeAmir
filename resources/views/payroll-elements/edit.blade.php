<x-app-layout :title="__('Edit Payroll Element')">
    <div id="payroll-elements-edit-1" class="card bg-base-100 shadow-xl">
        <form action="{{ route('salary.payroll-elements.update', $payrollElement) }}" method="POST">
            @csrf
            @method('PUT')
            <div id="payroll-elements-edit-2" class="card-body">
                <h2 class="card-title">{{ __('Edit Payroll Element') }}</h2>
                <x-show-message-bags />

                @include('payroll-elements.form')

                <div id="payroll-elements-edit-3" class="card-actions justify-end">
                    <a href="{{ route('salary.payroll-elements.index') }}" class="btn btn-ghost">{{ __('Cancel') }}</a>
                    <button type="submit" class="btn btn-primary">{{ __('Update') }}</button>
                </div>
            </div>
        </form>
    </div>
</x-app-layout>
