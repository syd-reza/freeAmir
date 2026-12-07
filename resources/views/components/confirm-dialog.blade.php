{{--
    The one confirm dialog for the whole panel.

    `resources/js/confirm.js` fills the text and labels for each request, so the
    same card answers every "Are you sure?" in the app instead of the browser's
    own alert. Values in `data-default` are the fallbacks used when a call does
    not pass its own labels.
--}}
<dialog id="freeamir-confirm" class="modal" aria-labelledby="freeamir-confirm-title">
    <div id="components-confirm-dialog-1" class="modal-box max-w-sm rounded-3xl border border-base-200 bg-base-100 p-5 shadow-xl">
        <div id="components-confirm-dialog-2" class="flex items-start gap-3">
            <span data-confirm-icon class="grid size-10 shrink-0 place-items-center rounded-full bg-error/10 text-error">
                <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M12 9v4m0 4h.01M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z" />
                </svg>
            </span>
            <div id="components-confirm-dialog-3" class="min-w-0 flex-1">
                <h3 id="freeamir-confirm-title" data-confirm-title data-default="{{ __('Are you sure?') }}"
                    class="text-sm font-bold text-base-content">{{ __('Are you sure?') }}</h3>
                <p dir="auto" data-confirm-message class="mt-1.5 text-xs leading-6 text-base-content/65"></p>
            </div>
        </div>

        <div id="components-confirm-dialog-4" class="mt-5 flex items-center justify-end gap-2">
            <button type="button" data-confirm-cancel data-default="{{ __('Cancel') }}"
                class="btn btn-ghost btn-sm rounded-xl">{{ __('Cancel') }}</button>
            <button type="button" data-confirm-accept data-default="{{ __('Confirm') }}"
                class="btn btn-error btn-sm rounded-xl">{{ __('Confirm') }}</button>
        </div>
    </div>

    <div id="components-confirm-dialog-5" class="modal-backdrop" data-confirm-cancel aria-hidden="true"></div>
</dialog>
