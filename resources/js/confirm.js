/**
 * Confirm dialog.
 *
 * Replaces the browser's `confirm()` with the card in
 * `resources/views/components/confirm-dialog.blade.php`:
 *
 *   await window.freeAmirConfirm('Delete this row?');
 *   window.freeAmirConfirm('Continue?', { confirmLabel: 'Continue', tone: 'neutral' });
 *
 * Declarative use needs no JavaScript at all: put `data-confirm="…"` on a form,
 * a link or a button and the handlers below ask before the action runs.
 */

const DIALOG_ID = 'freeamir-confirm';

/** The element (and its form) that already passed a confirmation, so the retry is not asked twice. */
let bypass = null;
let bypassForm = null;

let resolver = null;
let previousFocus = null;

function setup() {
    const dialog = document.getElementById(DIALOG_ID);

    if (!dialog || typeof dialog.showModal !== 'function') {
        return null;
    }

    const title = dialog.querySelector('[data-confirm-title]');
    const message = dialog.querySelector('[data-confirm-message]');
    const accept = dialog.querySelector('[data-confirm-accept]');
    const cancel = dialog.querySelector('[data-confirm-cancel]');
    const icon = dialog.querySelector('[data-confirm-icon]');

    const settle = (result) => {
        if (!resolver) return;

        const resolve = resolver;
        resolver = null;

        if (dialog.open) dialog.close();

        resolve(result);

        previousFocus?.focus?.({ preventScroll: true });
        previousFocus = null;
    };

    dialog.querySelectorAll('[data-confirm-cancel]').forEach((node) => {
        node.addEventListener('click', () => settle(false));
    });

    accept?.addEventListener('click', () => settle(true));

    dialog.addEventListener('cancel', (event) => {
        event.preventDefault();
        settle(false);
    });

    dialog.addEventListener('click', (event) => {
        // Clicking the card padding, the backdrop or the backdrop helper cancels.
        if (event.target === dialog || event.target.closest?.('.modal-backdrop')) settle(false);
    });

    const ask = (text, options = {}) => {
        if (resolver) settle(false);

        const neutral = options.tone === 'neutral';

        title.textContent = options.title || title.dataset.default || '';
        message.textContent = text || '';
        accept.textContent = options.confirmLabel || accept.dataset.default || '';
        cancel.textContent = options.cancelLabel || cancel.dataset.default || '';
        accept.className = neutral ? 'btn btn-primary btn-sm rounded-xl' : 'btn btn-error btn-sm rounded-xl';
        icon.className = neutral
            ? 'grid size-10 shrink-0 place-items-center rounded-full bg-primary/10 text-primary'
            : 'grid size-10 shrink-0 place-items-center rounded-full bg-error/10 text-error';

        return new Promise((resolve) => {
            resolver = resolve;
            previousFocus = document.activeElement;
            dialog.showModal();
            accept.focus();
        });
    };

    window.freeAmirConfirm = ask;

    document.addEventListener(
        'submit',
        (event) => {
            const form = event.target;

            if (!(form instanceof HTMLFormElement) || !form.dataset.confirm) return;

            if (bypass === form || bypassForm === form) {
                bypass = null;
                bypassForm = null;
                return;
            }

            event.preventDefault();

            ask(form.dataset.confirm, {
                tone: form.dataset.confirmTone,
                confirmLabel: form.dataset.confirmLabel,
            }).then((confirmed) => {
                if (!confirmed) return;

                bypass = form;

                if (typeof form.requestSubmit === 'function') form.requestSubmit();
                else form.submit();
            });
        },
        true,
    );

    document.addEventListener(
        'click',
        (event) => {
            const target = event.target.closest?.('[data-confirm]');

            if (!target || target.tagName === 'FORM' || event.defaultPrevented) return;

            if (bypass === target) {
                bypass = null;
                return;
            }

            event.preventDefault();

            ask(target.dataset.confirm, {
                tone: target.dataset.confirmTone,
                confirmLabel: target.dataset.confirmLabel,
            }).then((confirmed) => {
                if (!confirmed) return;

                const form = target.form;

                // A submit button inside a form that also asks would prompt twice;
                // the button's own, more specific message wins.
                if (form && form.dataset.confirm && (target.type === 'submit' || target.type === 'image')) {
                    bypassForm = form;
                    form.requestSubmit(target);

                    return;
                }

                bypass = target;
                target.click();
            });
        },
        true,
    );

    return ask;
}

export function initConfirmDialog() {
    if (window.freeAmirConfirm) return window.freeAmirConfirm;

    const ask = setup();

    // Without the markup (or a browser without <dialog>), keep the native prompt.
    if (!ask) {
        window.freeAmirConfirm = (message) => Promise.resolve(window.confirm(message));
    }

    return window.freeAmirConfirm;
}
