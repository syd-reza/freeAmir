@if ($toastPayload !== [])
    <script type="application/json" data-flash-messages>{!! json_encode($toastPayload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) !!}</script>
@endif
