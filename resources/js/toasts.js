/**
 * Toast manager.
 *
 * Owns the fixed stack, the flash-message hand-off and the public API:
 *
 *   window.freeAmirToast({ title: 'Saved', type: 'success' })
 *   window.freeAmirToast.success('Saved')
 *   $store.toast.error('...')            // Alpine
 *   window.dispatchEvent(new CustomEvent('freeamir:toast', { detail: {...} }))
 *
 * Laravel flash payloads are read from `<script data-flash-messages>` tags
 * rendered by `<x-toasts />`. That markup lives in the layout, so SPA
 * navigations hand the freshly fetched document to `ingest()` through the
 * `spa:navigated` event dispatched by `spa-navigation.js`.
 */

import SwipeToast from './components/swipe-toast.js';

const MAX_VISIBLE = 4;
const STACK_ID = 'freeamir-toast-stack';

const ICONS = {
    success:
        '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>',
    error:
        '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="m15 9-6 6M9 9l6 6"/></svg>',
    warning:
        '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/><path d="M12 9v4M12 17h.01"/></svg>',
    info:
        '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/></svg>',
};

const VARIANTS = {
    success: { fuseColor: '#22c55e', duration: 4000 },
    error: { fuseColor: '#ef4444', duration: 6000 },
    warning: { fuseColor: '#f59e0b', duration: 6000 },
    info: { fuseColor: '#3b82f6', duration: 4000 },
};

/** Toasts currently in the stack, oldest first. */
const live = [];

function getStack() {
    let stack = document.getElementById(STACK_ID);

    if (!stack) {
        stack = document.createElement('div');
        stack.id = STACK_ID;
        stack.className = 'freeamir-toast-stack';
        document.body.appendChild(stack);
    }

    return stack;
}

function trim() {
    while (live.length > MAX_VISIBLE) {
        live.shift()?.close('programmatic');
    }
}

function remove(toast) {
    const index = live.indexOf(toast);

    if (index !== -1) live.splice(index, 1);

    toast.destroy();
}

/**
 * Show a toast.
 *
 * @param {object|string} input  Options object, or a plain title string.
 * @returns {{ close: (reason?: string) => void, element: HTMLElement }}
 */
export function notify(input = {}) {
    const options = typeof input === 'string' ? { title: input } : { ...input };
    const variant = VARIANTS[options.type] ?? null;

    const toast = new SwipeToast({
        ...(variant ?? {}),
        ...options,
        inline: true,
        icon: options.icon ?? (variant ? ICONS[options.type] : undefined),
        onClose: (reason) => {
            remove(toast);
            options.onClose?.(reason);
        },
    });

    const stack = getStack();

    live.push(toast);
    toast.mount(stack, { prepend: true });
    trim();

    return {
        element: toast.element,
        close: (reason = 'programmatic') => toast.close(reason),
    };
}

export function dismissAll() {
    [...live].forEach((toast) => toast.close('programmatic'));
}

/**
 * Render the flash bags emitted by `<x-toasts />` and drop the payload nodes so
 * a client-side re-render cannot show the same message twice.
 */
function ingest(root = document) {
    root.querySelectorAll?.('script[data-flash-messages]').forEach((node) => {
        let payload = [];

        try {
            payload = JSON.parse(node.textContent || '[]');
        } catch (error) {
            payload = [];
        }

        node.remove();

        if (!Array.isArray(payload)) return;

        payload.forEach((bag) => {
            const messages = (Array.isArray(bag.messages) ? bag.messages : [bag.messages]).filter(
                (message) => typeof message === 'string' && message.trim() !== '',
            );

            if (messages.length === 0) return;

            notify({
                type: bag.type,
                title: messages[0],
                description: messages.slice(1).join(' — '),
            });
        });
    });
}

export function initToasts() {
    if (window.freeAmirToast) return window.freeAmirToast;

    const api = Object.assign((input) => notify(input), {
        notify,
        dismissAll,
        success: (title, options = {}) => notify({ ...options, title, type: 'success' }),
        error: (title, options = {}) => notify({ ...options, title, type: 'error' }),
        warning: (title, options = {}) => notify({ ...options, title, type: 'warning' }),
        info: (title, options = {}) => notify({ ...options, title, type: 'info' }),
    });

    window.freeAmirToast = api;

    const start = () => ingest(document);

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start, { once: true });
    } else {
        start();
    }

    // Flash messages that arrived with an SPA navigation live in the parsed doc.
    document.addEventListener('spa:navigated', (event) => {
        ingest(event.detail?.document ?? document);
    });

    window.addEventListener('freeamir:toast', (event) => notify(event.detail ?? {}));

    return api;
}
