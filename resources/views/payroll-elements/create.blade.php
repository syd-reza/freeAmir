<x-app-layout :title="__('Create Payroll Element')">
    <div id="payroll-elements-create-1" class="card bg-base-100 shadow-xl">
        <form action="{{ route('salary.payroll-elements.store') }}" method="POST">
            @csrf
            <div id="payroll-elements-create-2" class="card-body">
                <h2 class="card-title">{{ __('Add Payroll Element') }}</h2>
                <x-show-message-bags />

                @include('payroll-elements.form')

                <div id="payroll-elements-create-3" class="card-actions justify-end">
                    <a href="{{ route('salary.payroll-elements.index') }}" class="btn btn-ghost">{{ __('Cancel') }}</a>
                    <button type="submit" class="btn btn-primary">{{ __('Create') }}</button>
                </div>
            </div>
        </form>
    </div>
</x-app-layout>
