<div id="invoices-index-partials-table-1" class="overflow-x-auto lg:overflow-x-hidden"
    x-data="{
        tooltipText: '',
        tooltipStyle: {},
        tooltipDirection: 'rtl',
        activeTrigger: null,
        hideTooltip() {
            this.tooltipText = '';
            this.activeTrigger = null;
        },
        showTooltip(event) {
            const trigger = event.target.closest('[data-tip]');
            if (!trigger || !trigger.dataset.tip.trim() || trigger === this.activeTrigger) return;
            if (!trigger.classList.contains('tooltip') &amp;&amp; !window.matchMedia('(min-width: 1024px)').matches) return;
            this.activeTrigger = trigger;
            this.tooltipText = trigger.dataset.tip;
            this.tooltipDirection = getComputedStyle(trigger).direction;
            this.$nextTick(() => {
                if (this.activeTrigger !== trigger) return;
                const rect = trigger.getBoundingClientRect();
                const tooltip = this.$refs.floatingTooltip;
                const gap = 8;
                const left = Math.max(gap, Math.min(rect.left + (rect.width - tooltip.offsetWidth) / 2, window.innerWidth - tooltip.offsetWidth - gap));
                const top = rect.top >= tooltip.offsetHeight + gap * 2 ? rect.top - tooltip.offsetHeight - gap : rect.bottom + gap;
                this.tooltipStyle = {
                    left: left + 'px',
                    top: Math.max(gap, Math.min(top, window.innerHeight - tooltip.offsetHeight - gap)) + 'px',
                };
            });
        },
        leaveTooltip(event) {
            if (this.activeTrigger &amp;&amp; !this.activeTrigger.contains(event.relatedTarget)) this.hideTooltip();
        },
        selected: [],
        invoiceBulkToggleAll(event) {
            this.selected = event.target.checked
                ? Array.from(event.target.closest('table').querySelectorAll('.bulk-invoice-checkbox')).map((checkbox) => checkbox.value)
                : [];
        },
    }"
    :class="'invoice-tooltips-ready [&_[data-tip]::before]:hidden [&_[data-tip]::after]:hidden'"
    @pointerover="showTooltip($event)" @pointerout="leaveTooltip($event)"
    @focusin="showTooltip($event)" @focusout="leaveTooltip($event)"
    @keydown.escape.window="hideTooltip()" @scroll.window.capture="hideTooltip()" @resize.window="hideTooltip()">
    <template x-teleport="body">
        <div id="invoices-index-partials-table-2" x-ref="floatingTooltip" x-show="tooltipText" x-cloak role="tooltip"
            x-text="tooltipText" :style="tooltipStyle" :dir="tooltipDirection"
            class="fixed z-[100] w-max max-w-[min(20rem,calc(100vw-1rem))] rounded-field bg-neutral px-2 py-1 text-center text-sm leading-tight text-neutral-content whitespace-pre-line break-words pointer-events-none"></div>
    </template>
    @if ($invoiceType === 'buy')
        @can('invoices.approve')
            <form id="invoices-bulk-form" method="POST"
                action="{{ route('invoices.bulk-status') }}{{ request()->getQueryString() ? '?'.request()->getQueryString() : '' }}"
                class="flex flex-wrap items-center gap-2 border-b border-base-200 px-4 py-3">
                @csrf
                <span class="text-xs text-base-content/60">
                    {{ __('Selected') }}:
                    <span class="font-semibold text-base-content" x-text="selected.length"></span>
                </span>
                <button type="submit" name="command" value="selected:approve" class="btn btn-success btn-sm" :disabled="selected.length === 0">
                    {{ __('Approve selected') }}
                </button>
                <button type="submit" name="command" value="selected:unapprove" class="btn btn-warning btn-sm" :disabled="selected.length === 0">
                    {{ __('Unapprove selected') }}
                </button>
                <span class="mx-1 hidden h-5 w-px bg-base-300 sm:block"></span>
                <span class="text-xs text-base-content/60">
                    {{ __('All invoices in the current filter') }} ({{ localizeNumber($invoices->total()) }}):
                </span>
                <button type="submit" name="command" value="filtered:approve" class="btn btn-outline btn-success btn-sm"
                    data-confirm-message="{{ __('Approve all invoices in the current filter?') }}">
                    {{ __('Approve All') }}
                </button>
                <button type="submit" name="command" value="filtered:unapprove" class="btn btn-outline btn-warning btn-sm"
                    data-confirm-message="{{ __('Unapprove all invoices in the current filter?') }}">
                    {{ __('Unapprove All') }}
                </button>
            </form>
        @endcan
    @endif

    <table class="table w-full">
        <thead>
            <tr>
                @if ($invoiceType === 'buy')
                    @can('invoices.approve')
                        <th class="w-10 px-4 py-2">
                            <input type="checkbox" class="checkbox checkbox-sm" aria-label="{{ __('Select all') }}"
                                @change="invoiceBulkToggleAll($event)"
                                :checked="selected.length > 0 &amp;&amp; selected.length === {{ $invoices->count() }}">
                        </th>
                    @endcan
                @endif
                <th class="px-4 py-2">{{ __('Bookmark') }}</th>
                <th class="px-4 py-2">{{ __('Invoice Number') }}</th>
                <th class="px-4 py-2">{{ __('Customer') }}</th>
                <th class="px-4 py-2">{{ __('Document') }}</th>
                <th class="px-4 py-2">{{ __('Date') }}</th>
                <th class="px-4 py-2">{{ __('Price') }} ({{ config('amir.currency') ?? __('Rial') }})</th>
                <th class="px-4 py-2">{{ __('Status') }}</th>
                @if ($showMoadianColumn)
                    <th class="px-4 py-2">{{ __('Moadian Status') }}</th>
                @endif
                <th class="px-4 py-2">{{ __('Action') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($invoices as $invoice)
                @php
                    $isVoided = $isSellWorkflow && (bool) $invoice->voidInvoice;
                    // The sell page shows the row actions as icons with a hover tooltip.
                    $iconActions = $isSellWorkflow;
                    $fiscalYearClosed = $invoice->fiscalYear?->isClosed() ?? false;
                    $fiscalYearClosedMessage = __('This fiscal year is already closed.');
                    $canApprove = ($isSellWorkflow ? false : $invoice->status->isPending())
                        || $invoice->status->isReadyToApprove()
                        || $invoice->status->isUnapproved()
                        || $invoice->status->isApprovedInactive();
                    $canUnapprove = $invoice->status->isApproved();
                    $isSettled = $invoice->status->isPartiallyPaid() || $invoice->status->isPaid();
                    $canChangeStatus = ($canApprove || $canUnapprove) && !$fiscalYearClosed;
                    $editDisabled = $fiscalYearClosed || $isVoidWorkflow || $invoice->status->isApprovedOrSettled() || $isVoided;
                    $deleteDisabled = $fiscalYearClosed || $invoice->status->isApprovedOrSettled() || $isVoided;
                    $settledTooltip = __('A paid or partially paid invoice cannot change its status until its payments (or their payment documents) are removed.');
                    $editTooltip = $fiscalYearClosed ? $fiscalYearClosedMessage : ($isVoidWorkflow ? __('Editing is not allowed for void invoices.') : ($isVoided ? __('Voided invoices cannot be edited') : ($isSettled ? $settledTooltip : __('Unapprove the invoice first to edit'))));
                    $deleteTooltip = $fiscalYearClosed ? $fiscalYearClosedMessage : ($isVoided ? __('Voided invoices cannot be deleted') : ($isSettled ? $settledTooltip : __('Unapprove the invoice first to delete')));
                    $moadianStatus = $showMoadianColumn ? \App\Enums\MoadianStatus::fromData($invoice->latestMoadianHistory?->data['status'] ?? null) : null;
                @endphp
                <tr class="{{ $isVoided ? 'text-gray-500' : '' }}">
                    @if ($invoiceType === 'buy')
                        @can('invoices.approve')
                            <td class="px-4 py-2">
                                <input type="checkbox" class="checkbox checkbox-sm bulk-invoice-checkbox"
                                    form="invoices-bulk-form" name="ids[]" value="{{ $invoice->id }}"
                                    x-model="selected"
                                    aria-label="{{ __('Select invoice') }} {{ formatDocumentNumber($invoice->number) }}">
                            </td>
                        @endcan
                    @endif
                    <td class="px-4 py-2"><x-invoice-bookmark :invoice="$invoice" /></td>
                    <td class="px-4 py-2">
                        <div id="invoices-index-partials-table-3" class="inline-flex items-center gap-1.5">
                            <a href="{{ route('invoices.show', $invoice) }}" class="link link-hover">{{ formatDocumentNumber($invoice->number) }}</a>
                            <x-extension-slot slot="invoice.index.row.badges" :context="['invoice' => $invoice]" />
                        </div>
                    </td>
                    <td class="px-4 py-2">
                        <a href="{{ route('customers.show', $invoice->customer) }}">{{ $invoice->customer->name ?? '' }}</a>
                        <br>
                        <span class="text-xs hidden lg:inline {{ $isVoided ? 'text-gray-400' : 'text-gray-500' }}">{{ $invoice->title ?? '' }}</span>
                    </td>
                    <td class="px-4 py-2">
                        @if ($invoice->document_id)
                            @can('documents.show')
                                <a href="{{ route('documents.show', $invoice->document_id) }}">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 inline" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                    </svg>
                                    {{ formatDocumentNumber($invoice->document->number) ?? '' }}
                                </a>
                            @else
                                <span class="text-gray-500">{{ formatDocumentNumber($invoice->document->number) ?? '' }}</span>
                            @endcan
                        @endif
                    </td>
                    <td class="px-4 py-2">{{ isset($invoice->date) ? formatDate($invoice->date) : '' }}</td>
                    <td class="px-4 py-2">{{ isset($invoice->amount) ? formatNumber($invoice->amount - $invoice->subtraction) : '' }}</td>
                    <td class="px-4 py-2">{{ $invoice->status?->label() ?? '' }}</td>
                    @if ($showMoadianColumn)
                        <td class="px-4 py-2">
                            @if ($invoice->latestMoadianHistory === null)
                                <span class="text-gray-400">{{ __('Not sent') }}</span>
                            @elseif ($moadianStatus !== null)
                                <span class="badge {{ $moadianStatus->color() }}">{{ $moadianStatus->label() }}</span>
                            @else
                                <span class="badge badge-warning">{{ __('UNKNOWN') }}</span>
                            @endif
                        </td>
                    @endif
                    <td class="px-4 py-2 whitespace-nowrap">
                        <div id="invoices-index-partials-table-4" class="flex flex-nowrap items-center gap-2">
                        <a href="{{ route('invoices.show', $invoice) }}" target="_blank" rel="noopener"
                            class="btn btn-sm btn-info {{ $iconActions ? 'btn-square tooltip' : '' }}"
                            @if ($iconActions) data-tip="{{ __('Show') }}" aria-label="{{ __('Show') }}" @endif>
                            @if ($iconActions)
                                <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                </svg>
                            @else
                                {{ __('Show') }}
                            @endif
                        </a>

                        @can('invoices.approve')
                            @if ($isSellWorkflow && ($invoice->status->isPreInvoice() || $invoice->status->isRejected()))
                                @if ($fiscalYearClosed)
                                    <button class="btn btn-sm btn-success {{ $iconActions ? 'btn-square tooltip' : '' }} btn-disabled cursor-not-allowed" disabled
                                        @if ($iconActions) data-tip="{{ __('Send for approval').' — '.$fiscalYearClosedMessage }}" aria-label="{{ __('Send for approval') }}" @else title="{{ $fiscalYearClosedMessage }}" @endif>
                                        @if ($iconActions)
                                            <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                                            </svg>
                                        @else
                                            {{ __('Send for approval') }}
                                        @endif
                                    </button>
                                @else
                                <form action="{{ route('invoices.change-status', [$invoice, 'ready_to_approve']) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-success {{ $iconActions ? 'btn-square tooltip' : '' }}"
                                        @if ($iconActions) data-tip="{{ __('Send for approval') }}" aria-label="{{ __('Send for approval') }}" @endif>
                                        @if ($iconActions)
                                            <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                                            </svg>
                                        @else
                                            {{ __('Send for approval') }}
                                        @endif
                                    </button>
                                </form>
                                @endif
                            @endif
                            @if ($isSellWorkflow && $invoice->status->isPreInvoice())
                                @if ($fiscalYearClosed)
                                    <button class="btn btn-sm btn-error {{ $iconActions ? 'btn-square tooltip' : '' }} btn-disabled cursor-not-allowed" disabled
                                        @if ($iconActions) data-tip="{{ __('Reject').' — '.$fiscalYearClosedMessage }}" aria-label="{{ __('Reject') }}" @else title="{{ $fiscalYearClosedMessage }}" @endif>
                                        @if ($iconActions)
                                            <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="m9.75 9.75 4.5 4.5m0-4.5-4.5 4.5M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                                            </svg>
                                        @else
                                            {{ __('Reject') }}
                                        @endif
                                    </button>
                                @else
                                <form action="{{ route('invoices.change-status', [$invoice, 'rejected']) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-error {{ $iconActions ? 'btn-square tooltip' : '' }}"
                                        @if ($iconActions) data-tip="{{ __('Reject') }}" aria-label="{{ __('Reject') }}" @endif>
                                        @if ($iconActions)
                                            <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="m9.75 9.75 4.5 4.5m0-4.5-4.5 4.5M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                                            </svg>
                                        @else
                                            {{ __('Reject') }}
                                        @endif
                                    </button>
                                </form>
                                @endif
                            @endif
                            @if ($canChangeStatus)
                                @if ($invoice->changeStatusValidation->hasErrors())
                                    <a data-tip="{{ $iconActions ? __('Fix Conflict').' — '.$invoice->changeStatusValidation->toText() : $invoice->changeStatusValidation->toText() }}"
                                        href="{{ route('invoices.conflicts', $invoice) }}" aria-label="{{ __('Fix Conflict') }}"
                                        class="btn btn-sm btn-accent inline-flex tooltip {{ $iconActions ? 'btn-square' : '' }} {{ $loop->first ? 'tooltip-bottom' : '' }}">
                                        @if ($iconActions)
                                            <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z" />
                                            </svg>
                                        @else
                                            {{ __('Fix Conflict') }}
                                        @endif
                                    </a>
                                @elseif ($isVoided)
                                    <span class="lg:tooltip {{ $loop->first ? 'lg:tooltip-bottom' : '' }}"
                                        data-tip="{{ $iconActions ? __('Unapprove').' — '.__('To change the status, first unapprove the voiding invoice.') : __('To change the status, first unapprove the voiding invoice.') }}">
                                        <button class="btn btn-sm btn-error {{ $iconActions ? 'btn-square' : '' }} btn-disabled cursor-not-allowed"
                                            @if ($iconActions) aria-label="{{ __('Unapprove') }}" @endif>
                                            @if ($iconActions)
                                                <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 15 3 9m0 0 6-6M3 9h12a6 6 0 0 1 0 12h-3" />
                                                </svg>
                                            @else
                                                {{ __('Unapprove') }}
                                            @endif
                                        </button>
                                    </span>
                                @else
                                    <form action="{{ route('invoices.change-status', [$invoice, $canUnapprove ? 'unapproved' : 'approved']) }}{{ ($invoice->changeStatusValidation->hasWarning() || $isSettled) ? '?confirm=1' : '' }}"
                                        method="POST" class="inline-block {{ ($invoice->changeStatusValidation->hasWarning() || $isSettled) ? 'change-status-form' : '' }}"
                                        data-confirm-message="{{ $isSettled ? __('Deactivating this paid or partially paid invoice will remove its payment accounting documents while keeping the payment records. Are you sure?') : __('This invoice has warnings for change its status, are you sure to change status?') }}">
                                        @csrf
                                        <button type="submit" x-data="{}"
                                            data-tip="{{ $iconActions ? ($canUnapprove ? __('Unapprove') : __('Approve')).' — '.$invoice->changeStatusValidation->toText() : $invoice->changeStatusValidation->toText() }}"
                                            aria-label="{{ $canUnapprove ? __('Unapprove') : __('Approve') }}"
                                            class="btn btn-sm inline-flex tooltip {{ $iconActions ? 'btn-square' : '' }} {{ $loop->first ? 'tooltip-bottom' : '' }} {{ $canUnapprove ? 'btn-warning' : 'btn-success' }} {{ $canApprove && $invoice->changeStatusValidation->hasWarning() ? 'btn-outline' : '' }}">
                                            @if ($iconActions)
                                                <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                                    @if ($canUnapprove)
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 15 3 9m0 0 6-6M3 9h12a6 6 0 0 1 0 12h-3" />
                                                    @else
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                                                    @endif
                                                </svg>
                                            @else
                                                {{ $canUnapprove ? __('Unapprove') : __('Approve') }}
                                            @endif
                                        </button>
                                    </form>
                                @endif
                            @elseif ($fiscalYearClosed)
                                <span class="lg:tooltip {{ $loop->first ? 'lg:tooltip-bottom' : '' }}"
                                    data-tip="{{ $iconActions ? __('Change status').' — '.$fiscalYearClosedMessage : $fiscalYearClosedMessage }}">
                                    <button class="btn btn-sm btn-warning {{ $iconActions ? 'btn-square' : '' }} btn-disabled cursor-not-allowed" disabled
                                        @if ($iconActions) aria-label="{{ __('Change status') }}" @endif>
                                        @if ($iconActions)
                                            <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 21 3 16.5m0 0L7.5 12M3 16.5h13.5m0-10.5L21 7.5m0 0L16.5 12M21 7.5H7.5" />
                                            </svg>
                                        @else
                                            {{ __('Change status') }}
                                        @endif
                                    </button>
                                </span>
                            @elseif ($isSettled)
                                <span class="lg:tooltip {{ $loop->first ? 'lg:tooltip-bottom' : '' }}"
                                    data-tip="{{ $iconActions ? __('Unapprove').' — '.$settledTooltip : $settledTooltip }}">
                                    <button class="btn btn-sm btn-warning {{ $iconActions ? 'btn-square' : '' }} btn-disabled cursor-not-allowed"
                                        @if ($iconActions) aria-label="{{ __('Unapprove') }}" @endif>
                                        @if ($iconActions)
                                            <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 15 3 9m0 0 6-6M3 9h12a6 6 0 0 1 0 12h-3" />
                                            </svg>
                                        @else
                                            {{ __('Unapprove') }}
                                        @endif
                                    </button>
                                </span>
                            @endif
                        @endcan

                        @if (!$editDisabled)
                            <a href="{{ route('invoices.edit', $invoice) }}"
                                class="btn btn-sm btn-info {{ $iconActions ? 'btn-square tooltip' : '' }}"
                                @if ($iconActions) data-tip="{{ __('Edit') }}" aria-label="{{ __('Edit') }}" @endif>
                                @if ($iconActions)
                                    <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125" />
                                    </svg>
                                @else
                                    {{ __('Edit') }}
                                @endif
                            </a>
                        @else
                            <span class="lg:tooltip lg:tooltip-right"
                                data-tip="{{ $iconActions ? __('Edit').' — '.$editTooltip : $editTooltip }}">
                                <button class="btn btn-sm btn-error {{ $iconActions ? 'btn-square' : '' }} btn-disabled cursor-not-allowed"
                                    @if ($iconActions) aria-label="{{ __('Edit') }}" @endif>
                                    @if ($iconActions)
                                        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125" />
                                        </svg>
                                    @else
                                        {{ __('Edit') }}
                                    @endif
                                </button>
                            </span>
                        @endif

                        @if (!$deleteDisabled)
                            <form action="{{ route('invoices.destroy', $invoice) }}{{ $isSettled ? '?confirm=1' : '' }}" method="POST"
                                class="{{ $isSettled ? 'delete-settled-form' : '' }}"
                                @if (! $isSettled) data-confirm="{{ __('Are you sure?') }}" @endif>
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-error {{ $iconActions ? 'btn-square tooltip' : '' }}"
                                    @if ($iconActions) data-tip="{{ __('Delete') }}" aria-label="{{ __('Delete') }}" @endif>
                                    @if ($iconActions)
                                        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                                        </svg>
                                    @else
                                        {{ __('Delete') }}
                                    @endif
                                </button>
                            </form>
                        @else
                            <span class="lg:tooltip lg:tooltip-right"
                                data-tip="{{ $iconActions ? __('Delete').' — '.$deleteTooltip : $deleteTooltip }}">
                                <button class="btn btn-sm btn-error {{ $iconActions ? 'btn-square' : '' }} btn-disabled cursor-not-allowed"
                                    @if ($iconActions) aria-label="{{ __('Delete') }}" @endif>
                                    @if ($iconActions)
                                        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                                        </svg>
                                    @else
                                        {{ __('Delete') }}
                                    @endif
                                </button>
                            </span>
                        @endif
                        </div>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>

@if (request('status') !== null)
    @php
        $backParams = ['invoice_type' => $invoiceType];
        if (request()->boolean('bookmarked')) {
            $backParams['bookmarked'] = 1;
        }
        if (in_array($invoiceType, ['buy', 'return_buy'])) {
            $backParams['service_buy'] = request('service_buy');
        }
    @endphp
    <div id="invoices-index-partials-table-5" class="px-4 py-2 text-left">
        <a class="btn btn-primary" href="{{ route('invoices.index', $backParams) }}">{{ __('Back') }}</a>
    </div>
@endif

{{ $invoices->withQueryString()->links() }}
