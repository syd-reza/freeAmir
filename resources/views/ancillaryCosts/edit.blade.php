<x-app-layout :title="__('Edit Ancillary Cost')">
    <div id="ancillarycosts-edit-1">
        <form action="{{ isset($invoice) && $invoice ? route('invoices.ancillary-costs.update', [$invoice, $ancillaryCost]) : route('ancillary-costs.update', $ancillaryCost) }}" method="POST">
            @csrf
            @method('PUT')
            <div id="ancillarycosts-edit-2" class="card-body">
                <div id="ancillarycosts-edit-3" class="card-title">{{ __('Edit Ancillary Cost') }}</div>
                <x-show-message-bags />

                @include('ancillaryCosts.form')
            </div>
        </form>
    </div>
</x-app-layout>