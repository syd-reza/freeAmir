<x-app-layout :title="__('Conflicts')">
    <x-show-message-bags />

    @php $fiscalYearClosed = $invoice->fiscalYear?->isClosed() ?? false; @endphp
    @if ($fiscalYearClosed)
        <div id="invoices-conflicts-group-1" class="alert alert-warning mb-4">
            <span>{{ __('This fiscal year is already closed.') }} {{ __('Invoice and settlement operations are read-only.') }}</span>
        </div>
    @endif

    <div id="invoices-conflicts-group-2" class="card bg-base-100 shadow-xl">
        <div id="invoices-conflicts-group-3" class="card-body">
            <x-show-messages type="warning" message="{{ __('conflict_notice') }}" />

            @include('invoices.conflicts.header', ['invoice' => $invoice])

            @foreach ($conflicts as $type => $conflict)
                @if ($conflict->isEmpty())
                    @continue
                @endif

                @include('invoices.conflicts.table', [
                    'conflicts' => $conflict,
                    'invoice' => $invoice,
                    'type' => $type,
                ])

                @if ($conflict->hasPages())
                    <div id="invoices-conflicts-group-4" class="px-4 py-2 text-center">
                        <tr>
                            <td colspan="8" class="text-center py-4">
                                <a href="{{ route('invoices.conflicts.more', [
                                    'invoice' => $invoice,
                                    'type' => $type,
                                ]) }}"
                                    class="btn btn-sm btn-primary">
                                    {{ __('Show All ' . ucfirst($type)) }} ({{ localizeNumber($conflict->total()) }})
                                </a>
                            </td>
                        </tr>
                    </div>
                @endif
            @endforeach

            @can('invoices.create')
                @if (
                    $invoice->invoice_type === App\Enums\InvoiceType::SELL &&
                        !$invoice->status->isApprovedOrSettled() &&
                        $stockShortageProducts->isNotEmpty())
                    <div id="invoices-conflicts-group-6" class="px-4 py-2">
                        <a href="{{ route('invoices.create', ['invoice_type' => 'buy', 'from_sell_invoice' => $invoice->id]) }}"
                            class="btn btn-outline btn-sm lg:btn-md gap-2 tooltip"
                            data-tip="{{ __('The buy invoice opens prefilled with the products and quantities of this sell invoice; review it and then save and approve.') }}">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 shrink-0 lg:h-5 lg:w-5" fill="none"
                                viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                    d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 00-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 00-16.536-1.84M7.5 14.25L5.106 5.272M6 20.25a.75.75 0 11-1.5 0 .75.75 0 011.5 0zm12.75 0a.75.75 0 11-1.5 0 .75.75 0 011.5 0z" />
                            </svg>
                            {{ __('Create buy invoice') }}
                        </a>
                    </div>
                @endif
            @endcan

            @if ($allowedToResolve)
                <div id="invoices-conflicts-group-5" class="px-4 py-2 text-left">
                    <form method="POST" action="{{ route('invoices.group-action', $invoice) }}">
                        @csrf
                        <button type="submit" class="btn btn-primary {{ $fiscalYearClosed ? 'btn-disabled cursor-not-allowed' : '' }}"
                            @disabled($fiscalYearClosed) title="{{ $fiscalYearClosed ? __('This fiscal year is already closed.') : '' }}">{{ $invoice->status->isApprovedOrSettled() ? __('Resolve conflicts and deactivate invoice') : __('Delete All Documents') }}</button>
                    </form>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
