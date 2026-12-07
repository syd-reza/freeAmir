<x-app-layout :title="__('Conflicts')">
    <x-show-message-bags />

    <div id="invoices-conflicts-more-1" class="card bg-base-100 shadow-xl">
        <div id="invoices-conflicts-more-2" class="card-body">
            <x-show-messages type="warning" message="{{ __('conflict_notice') }}" />

            @include('invoices.conflicts.header', ['invoice' => $invoice])

            @include('invoices.conflicts.table', [
                'conflicts' => $conflicts,
                'invoice' => $invoice,
                'type' => $type,
            ])

            <div id="invoices-conflicts-more-3" class="mb-4">
                <a href="{{ route('invoices.conflicts', $invoice) }}" class="btn btn-sm btn-primary">
                    ← {{ __('Back to All Conflicts') }}
                </a>
            </div>

            @if ($conflicts->hasPages())
                {{ $conflicts->links() }}
            @endif
        </div>
    </div>
</x-app-layout>
