<x-app-layout :title="__('Public Holidays')">
    <x-show-message-bags />

    <div id="public-holidays-index-1" class="card bg-base-100 shadow-xl">
        <div id="public-holidays-index-2" class="card-body">
            <div id="public-holidays-index-3" class="flex items-center justify-between gap-3">
                <form action="{{ route('salary.public-holidays.index') }}" method="GET" class="flex items-center gap-2">
                    <div id="public-holidays-index-4" class="[&_.input]:input-sm">
                        <x-input type="text" name="name" value="{{ request('name') }}" placeholder="{{ __('Filter by name') }}" />
                    </div>
                    <button type="submit" class="btn btn-sm btn-neutral">{{ __('Search') }}</button>
                </form>

                @can('salary.public-holidays.create')
                    <x-closed-year-action-link :fiscal-year-closed="$fiscalYearClosed" href="{{ route('salary.public-holidays.create') }}" class="btn btn-primary btn-circle">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                        </svg>
                    </x-closed-year-action-link>
                @endcan
            </div>

            <div id="public-holidays-index-5" class="overflow-auto">
                <table class="table w-full mt-4">
                    <thead>
                        <tr>
                            <th>{{ __('Date') }}</th>
                            <th>{{ __('Name') }}</th>
                            <th>{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($publicHolidays as $publicHoliday)
                            <tr>
                                <td>{{ formatDate($publicHoliday->date) }}</td>
                                <td>{{ $publicHoliday->name }}</td>
                                <td>
                                    <div id="public-holidays-index-6" class="inline-flex gap-2">
                                        @can('salary.public-holidays.edit')
                                            <x-closed-year-action-link :fiscal-year-closed="$fiscalYearClosed" href="{{ route('salary.public-holidays.edit', $publicHoliday) }}" class="btn btn-sm btn-info">
                                                {{ __('Edit') }}
                                            </x-closed-year-action-link>
                                        @endcan
                                        @can('salary.public-holidays.delete')
                                            <form action="{{ route('salary.public-holidays.destroy', $publicHoliday) }}" method="POST" class="inline-block"
                                                data-confirm="{{ __('Are you sure?') }}">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" @disabled($fiscalYearClosed) class="btn btn-sm btn-error {{ $fiscalYearClosed ? 'opacity-60' : '' }}" title="{{ $fiscalYearClosed ? __('This fiscal year is already closed.') : __('Delete') }}">
                                                    {{ __('Delete') }}
                                                </button>
                                            </form>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="text-center py-4 text-gray-500">
                                    {{ __('No public holidays found.') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {!! $publicHolidays->withQueryString()->links() !!}
        </div>
    </div>
</x-app-layout>
