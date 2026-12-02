@php
    /*
     * Flash hand-off for the SwipeToast layer.
     *
     * The messages are pulled (not just read) so they cannot be rendered twice,
     * and this component sits before the page slot in every layout. Pages that
     * still render `<x-show-message-bags />` therefore find an empty session and
     * stay silent, which makes toasts the single source of flash feedback.
     *
     * Validation bags (`errors`) are intentionally left alone: they belong next
     * to the fields that failed.
     */
    $toastPayload = [];

    foreach (['success', 'warning', 'error', 'info'] as $toastType) {
        $toastMessages = session()->pull($toastType);

        if ($toastMessages instanceof \Illuminate\Support\ViewErrorBag) {
            $toastMessages = collect($toastMessages->getMessages())->flatten()->all();
        }

        if (is_string($toastMessages)) {
            $toastMessages = [$toastMessages];
        }

        $toastMessages = collect(is_array($toastMessages) ? $toastMessages : [])
            ->flatten()
            ->filter(fn ($message) => is_string($message) && trim($message) !== '')
            ->values()
            ->all();

        if ($toastMessages === []) {
            continue;
        }

        $toastPayload[] = [
            'type' => $toastType,
            'messages' => $toastMessages,
        ];
    }
@endphp

@if ($toastPayload !== [])
    <script type="application/json" data-flash-messages>{!! json_encode($toastPayload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) !!}</script>
@endif

<div id="freeamir-toast-stack" class="freeamir-toast-stack"></div>
