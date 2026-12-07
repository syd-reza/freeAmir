<x-app-layout :title="__('Edit Monthly Attendance')">
    <div id="monthly-attendances-edit-1" class="card bg-base-100 shadow-xl">
        <form action="{{ route('attendance.monthly-attendances.update', $monthlyAttendance) }}" method="POST">
            @csrf
            @method('PUT')
            <div id="monthly-attendances-edit-2" class="card-body">
                <h2 class="card-title">
                    {{ $monthlyAttendance->employee?->first_name }}
                    {{ $monthlyAttendance->employee?->last_name }}
                    &mdash;
                    {{ $monthlyAttendance->month_name }} {{ localizeNumber($monthlyAttendance->year) }}
                </h2>
                <x-show-message-bags />

                @include('monthly-attendances.form')

                <div id="monthly-attendances-edit-3" class="card-actions justify-end mt-4">
                    <a href="{{ route('attendance.monthly-attendances.show', $monthlyAttendance) }}" class="btn btn-ghost">
                        {{ __('Cancel') }}
                    </a>
                    <button type="submit" class="btn btn-primary">
                        {{ __('Save Changes') }}
                    </button>
                </div>
            </div>
        </form>
    </div>
</x-app-layout>
