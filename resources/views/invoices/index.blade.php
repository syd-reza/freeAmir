<x-app-layout :title="__('Invoices')">
    <x-show-message-bags />
    <div class="page-header">
        <div class="min-w-0">
            <h1 class="page-title">{{ __('Invoices') }}</h1>
        </div>
        <span class="badge badge-ghost">{{ localizeNumber($invoices->total()) }} {{ __('records') }}</span>
    </div>

    <div id="invoices-index-1" class="card list-panel">
        <div id="invoices-index-2" class="card-body gap-4 p-4 sm:p-5">
            @switch(request('invoice_type'))
                @case('sell')
                    @include('invoices.index.sell')
                @break

                @case('buy')
                    @include('invoices.index.buy')
                @break

                @case('beginning_inventory')
                    @include('invoices.index.beginning_inventory')
                @break

                @case('return_sell')
                    @include('invoices.index.return_sell')
                @break

                @case('return_buy')
                    @include('invoices.index.return_buy')
                @break

                @case('void')
                    @include('invoices.index.void')
                @break

                @default
                    <x-show-messages message="{{ __('Please select invoice type to show invoices') }}" type="info" />
            @endswitch
        </div>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            document.querySelectorAll('.change-status-form').forEach(form => {
                form.addEventListener('submit', function(e) {
                    if (!this.dataset.confirmMessage) {
                        return;
                    }

                    e.preventDefault();

                    window.freeAmirConfirm(this.dataset.confirmMessage).then((confirmed) => {
                        if (confirmed) {
                            this.submit();
                        }
                    });
                });
            });
            const bulkForm = document.getElementById('invoices-bulk-form');
            if (bulkForm) {
                bulkForm.addEventListener('submit', function(e) {
                    if (this.dataset.confirmed === '1') {
                        delete this.dataset.confirmed;
                        return;
                    }

                    const submitter = e.submitter;
                    if (!submitter || !submitter.dataset.confirmMessage) {
                        return;
                    }

                    e.preventDefault();

                    window.freeAmirConfirm(submitter.dataset.confirmMessage).then((confirmed) => {
                        if (confirmed) {
                            this.dataset.confirmed = '1';
                            submitter.click();
                        }
                    });
                });
            }
            document.querySelectorAll('.delete-settled-form').forEach(form => {
                form.addEventListener('submit', function(e) {
                    e.preventDefault();

                    window.freeAmirConfirm('{{ __('Deleting this paid or partially paid invoice will remove its payments and accounting documents. Are you sure?') }}').then((confirmed) => {
                        if (confirmed) {
                            this.submit();
                        }
                    });
                });
            });
        });
    </script>
</x-app-layout>
