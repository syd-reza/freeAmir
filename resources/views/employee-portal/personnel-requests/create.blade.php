<x-app-layout :title="$title">
    <div id="employee-portal-personnel-requests-create-1" class="card bg-base-100 shadow-xl">
        <form action="{{ route('employee-portal.personnel-requests.store') }}" method="POST">
            @csrf
            <x-input name="tab" value="{{ $tab }}" hidden />
            <div id="employee-portal-personnel-requests-create-2" class="card-body">
                <h2 class="card-title">{{ $title }}</h2>
                <x-show-message-bags />

                @include('employee-portal.personnel-requests.form')

                <div id="employee-portal-personnel-requests-create-3" class="card-actions justify-end mt-4">
                    <a href="{{ route('employee-portal.personnel-requests.index', ['tab' => $tab]) }}" class="btn btn-ghost">{{ __('Cancel') }}</a>
                     <button id="submitFormPlus" type="submit" name="submit_action" value="create_new" class="btn btn-default rounded-md">
                        {{ __('save and create new request') }}
                    </button>
                    <button type="submit" class="btn btn-primary">{{ __('Submit Request') }}</button>
                </div>
            </div>
        </form>
    </div>
</x-app-layout>
