<x-app-layout :title="__('Transactions') . ($currentSubject ? ' - ' . $currentSubject->name . ' (' . $currentSubject->formattedCode() . ')' : '')">
    <x-show-message-bags />
    <div class="flex flex-wrap items-center justify-between gap-3 px-1 pb-5">
        <div class="min-w-0">
            <h1 class="text-xl font-bold text-base-content">{{ __('Transactions') }}</h1>
        </div>
        <span class="badge badge-ghost">{{ localizeNumber($transactions->total()) }} {{ __('records') }}</span>
    </div>

    <div id="transactions-index-1" class="card mx-1 mb-6 border border-base-200 bg-base-100 shadow-sm">
        <div id="transactions-index-2" class="card-body gap-4 p-4 sm:p-5">
            @if ($currentSubject)
                <div id="transactions-index-3" class="p-4 bg-info/10 border border-info/20 rounded-lg">
                    <div id="transactions-index-4" class="flex items-center justify-between">
                        <div id="transactions-index-5">
                            <h3 class="text-lg font-medium text-base-content">{{ __('Filtered by Subject') }} - {{ $currentSubject->formattedCode() }} </h3>
                            <p class="text-base-content/70">{{ $currentSubject->fullname() }}</p>
                        </div>
                        <a href="{{ route('transactions.index') }}" class="btn btn-outline btn-sm">
                            {{ __('Clear Filter') }}
                        </a>
                    </div>
                </div>
            @endif

            <form action="{{ route('transactions.index') }}" method="GET" class="rounded-2xl border border-base-200 bg-base-200/50 p-3 sm:p-4">
                <div id="transactions-index-6" class="grid grid-cols-12 gap-4 items-end">
                    <div id="transactions-index-7" class="col-span-12 lg:col-span-3" x-data="{
                        selectedName: '{{ $currentSubject ? $currentSubject->name : '' }}',
                        selectedCode: '{{ $currentSubject ? $currentSubject->code : '' }}',
                        selectedId: @js(old('subject_id', $currentSubject?->id)),
                    }">
                        <x-subject-select class="w-full" :subjects="$subjects" title="{{ __('Subject') }}" placeholder="{{ __('All Subjects') }}"
                            @selected="
                                selectedName = $event.detail.name;
                                selectedCode = $event.detail.code;
                                selectedId = $event.detail.id;
                            " />
                        <x-input name="subject_id" x-bind:value="selectedId" hidden />
                    </div>
                    <div id="transactions-index-8" class="col-span-6 sm:col-span-3 lg:col-span-2">
                        <x-date-picker name="start_date" value="{{ request('start_date') }}" class="w-full" placeholder="{{ __('Start date') }}" />
                    </div>
                    <div id="transactions-index-9" class="col-span-6 sm:col-span-3 lg:col-span-2">
                        <x-date-picker name="end_date" value="{{ request('end_date') }}" class="w-full" placeholder="{{ __('End date') }}" />
                    </div>
                    <div id="transactions-index-10" class="col-span-6 sm:col-span-3 lg:col-span-2">
                        <x-input name="start_document_number" value="{{ request('start_document_number') }}" class="w-full"
                            placeholder="{{ __('Document start number') }}" />
                    </div>
                    <div id="transactions-index-11" class="col-span-6 sm:col-span-3 lg:col-span-2">
                        <x-input name="end_document_number" value="{{ request('end_document_number') }}" class="w-full" placeholder="{{ __('Document end number') }}" />
                    </div>
                    <div id="transactions-index-12" class="col-span-12 lg:col-span-3">
                        <x-input name="search" value="{{ request('search') }}" class="w-full" placeholder="{{ __('Search for documents') }}" />
                    </div>
                    <div id="transactions-index-13" class="col-span-6 sm:col-span-3 lg:col-span-1 flex gap-2">
                        <button type="submit" class="btn btn-sm btn-primary w-full">{{ __('Search') }}</button>
                    </div>
                    <div id="transactions-index-14" class="col-span-6 sm:col-span-3 lg:col-span-1 flex gap-2">
                        <a href="{{ route('transactions.index') }}" class="btn btn-sm btn-outline w-full">{{ __('Reset') }}</a>
                    </div>
                </div>
            </form>

            <div id="transactions-index-15" class="overflow-x-auto rounded-xl border border-base-200">
                <table class="table mt-4 w-full min-w-[68rem]">
                    <thead>
                        <th class="p-2 w-12">{{ __('Date') }}</th>
                        <th class="p-2 w-16">{{ __('Doc Number') }}</th>
                        <th class="p-2">{{ __('Subject Code') }}</th>
                        <th class="p-2">{{ __('Subject') }}</th>
                        <th class="p-2">{{ __('Description') }}</th>
                        <th class="p-2 w-24">{{ __('Debit') }}</th>
                        <th class="p-2 w-24">{{ __('Credit') }}</th>
                        <th class="p-2 w-24">{{ __('Balance') }}</th>
                        <th class="p-2 w-32">{{ __('Action') }}</th>
                    </thead>
                    <tbody>
                        @if ($openingBalance != 0)
                            <tr>
                                <td colspan="4"></td>
                                <td class="p-2">{{ __('Opening Balance') }}</td>
                                <td></td>
                                <td></td>
                                <td class="p-2">
                                    {{ formatNumber(abs($openingBalance)) }} {{ $openingBalance >= 0 ? __('Cre') : __('Deb') }}
                                </td>
                                <td class="p-2"></td>
                            </tr>
                        @endif
                        @foreach ($transactions as $transaction)
                            <tr class="{{ $transaction->document->approved_at ? '' : 'text-base-content/40' }}">
                                <td class="p-2">{{ formatDate($transaction->document->date) }}</td>
                                <td class="p-2">
                                    <a href="{{ route('documents.show', $transaction->document->id) }}" class="text-info hover:underline">
                                        {{ formatDocumentNumber($transaction->document->number) }}
                                    </a>
                                </td>
                                <td class="p-2">
                                    {{ $transaction->subject?->formattedCode() }}
                                </td>
                                <td class="p-2">
                                    {{ $transaction->subject?->name }}
                                </td>
                                <td class="p-2">{{ $transaction->desc }}</td>
                                <td class="p-2 {{ $transaction->document->approved_at ? 'text-error' : 'text-error/50' }}">{{ formatNumber($transaction->debit) }}</td>
                                <td class="p-2 {{ $transaction->document->approved_at ? 'text-success' : 'text-success/50' }}">{{ formatNumber($transaction->credit) }}</td>
                                <td class="p-2 whitespace-nowrap">
                                    {{ formatNumber(abs($transaction->balance)) }} {{ $transaction->balance >= 0 ? __('Cre') : __('Deb') }}
                                </td>
                                <td class="p-2">
                                    <a href="{{ route('transactions.show', $transaction->id) }}" class="btn btn-sm btn-info">{{ __('View') }}</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <td class="items-center p-2" colspan="9">
                                {{ $transactions->appends(request()->query())->links() }}
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            
        </div>
    </div>
</x-app-layout>
