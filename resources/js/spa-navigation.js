/**
 * Client-side navigation for the server-rendered Blade pages.
 *
 * Internal GET links are fetched and the page's content, sidebar and page
 * scripts are swapped in place, then the URL is pushed onto the history stack.
 * Full page loads are kept for anything the router cannot safely render:
 * other layouts, downloads, state-changing links, forms and cross-origin URLs.
 */

const CONTENT_SELECTOR = '[data-spa-content]';
const NAV_SELECTOR = 'body > .drawer > .drawer-side [data-spa-nav]';
const SCRIPTS_SELECTOR = '[data-spa-scripts]';
const OPT_OUT_SELECTOR = '[data-spa="false"]';

const DOWNLOAD_SEGMENTS = new Set(['download', 'export', 'export-csv', 'pdf', 'print']);
const STATE_CHANGING_SEGMENTS = new Set(['change-company', 'logout']);

let pending = null;

function setLoading(isLoading) {
    document.documentElement.toggleAttribute('data-spa-loading', isLoading);
}

function getAlpine() {
    return window.Alpine;
}

function destroyTree(node) {
    const Alpine = getAlpine();

    if (node && Alpine && typeof Alpine.destroyTree === 'function') {
        Alpine.destroyTree(node);
    }
}

function initTree(node) {
    const Alpine = getAlpine();

    if (node && Alpine && typeof Alpine.initTree === 'function') {
        Alpine.initTree(node);
    }
}

/** Replace inserted (inert) scripts with fresh elements so they execute. */
function activateScripts(root) {
    if (!root) {
        return;
    }

    root.querySelectorAll('script').forEach((script) => {
        const active = document.createElement('script');

        Array.from(script.attributes).forEach((attribute) => {
            active.setAttribute(attribute.name, attribute.value);
        });
        active.textContent = script.textContent;

        script.replaceWith(active);
    });
}

function resolveLink(link, event) {
    if (event.defaultPrevented || event.button !== 0) {
        return null;
    }

    if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
        return null;
    }

    if (!link || (link.target && link.target !== '_self') || link.hasAttribute('download')) {
        return null;
    }

    if (link.closest(OPT_OUT_SELECTOR)) {
        return null;
    }

    const href = link.getAttribute('href');

    if (!href || href.startsWith('#') || href.startsWith('mailto:') || href.startsWith('tel:') || href.startsWith('javascript:')) {
        return null;
    }

    let url;

    try {
        url = new URL(href, window.location.href);
    } catch (error) {
        return null;
    }

    if (url.origin !== window.location.origin) {
        return null;
    }

    if (url.pathname === window.location.pathname && url.search === window.location.search) {
        return null;
    }

    const segments = url.pathname.split('/').filter(Boolean);

    if (segments.some((segment) => DOWNLOAD_SEGMENTS.has(segment) || STATE_CHANGING_SEGMENTS.has(segment))) {
        return null;
    }

    if (/\.print$/.test(url.pathname)) {
        return null;
    }

    return url;
}

function rememberScrollPosition() {
    try {
        history.replaceState({ ...(history.state || { spa: true }), scrollY: window.scrollY }, '');
    } catch (error) {
        return;
    }
}

function closeDrawers() {
    document.querySelectorAll('body > .drawer > .drawer-toggle').forEach((toggle) => {
        toggle.checked = false;
    });
}

function scrollAfterRender(url, restoreScroll) {
    if (restoreScroll && history.state && typeof history.state.scrollY === 'number') {
        window.scrollTo(0, history.state.scrollY);

        return;
    }

    if (url.hash) {
        const id = decodeURIComponent(url.hash.slice(1));
        const target = id ? document.getElementById(id) : null;

        if (target) {
            target.scrollIntoView();

            return;
        }
    }

    window.scrollTo(0, 0);
}

function swapDocument(nextDoc) {
    const nextContent = nextDoc.querySelector(CONTENT_SELECTOR);
    const currentContent = document.querySelector(CONTENT_SELECTOR);

    if (!nextContent || !currentContent) {
        return false;
    }

    const nextNav = nextDoc.querySelector(NAV_SELECTOR);
    const currentNav = document.querySelector(NAV_SELECTOR);

    destroyTree(currentContent);
    destroyTree(currentNav);

    const importedContent = document.importNode(nextContent, true);
    const importedNav = nextNav ? document.importNode(nextNav, true) : null;

    currentContent.replaceWith(importedContent);
    if (currentNav && importedNav) {
        currentNav.replaceWith(importedNav);
    }

    const currentScripts = document.querySelector(SCRIPTS_SELECTOR);
    const nextScripts = nextDoc.querySelector(SCRIPTS_SELECTOR);

    if (currentScripts && nextScripts) {
        currentScripts.replaceChildren(...Array.from(nextScripts.childNodes, (node) => document.importNode(node, true)));
    }

    activateScripts(importedContent);
    activateScripts(currentScripts);

    // Page scripts register Alpine components on alpine:init; announce it again
    // so the components shipped with the new page exist before Alpine boots it.
    document.dispatchEvent(new Event('alpine:init'));

    // Toast flash payloads live in the layout, which is not swapped here.
    document.dispatchEvent(new CustomEvent('spa:navigated', { detail: { document: nextDoc } }));

    initTree(importedContent);
    initTree(importedNav);

    // Page scripts rely on DOMContentLoaded to wire up charts and form guards.
    document.dispatchEvent(new Event('DOMContentLoaded'));

    document.title = nextDoc.title;

    return true;
}

async function visit(url, { push = true, restoreScroll = false } = {}) {
    if (pending) {
        pending.abort();
    }

    const controller = new AbortController();
    pending = controller;
    setLoading(true);

    try {
        const response = await fetch(url.href, {
            signal: controller.signal,
            credentials: 'same-origin',
            headers: { Accept: 'text/html' },
        });

        const contentType = response.headers.get('content-type') || '';

        if (!response.ok || !contentType.includes('text/html')) {
            window.location.assign(url.href);

            return;
        }

        if (response.redirected) {
            window.location.assign(response.url);

            return;
        }

        const html = await response.text();
        const nextDoc = new DOMParser().parseFromString(html, 'text/html');
        const shell = document.documentElement.getAttribute('data-spa-shell');

        if (nextDoc.documentElement.getAttribute('data-spa-shell') !== shell) {
            window.location.assign(url.href);

            return;
        }

        if (push) {
            rememberScrollPosition();
        }

        if (!swapDocument(nextDoc)) {
            window.location.assign(url.href);

            return;
        }

        if (push) {
            history.pushState({ spa: true, scrollY: 0 }, '', url.href);
        }

        closeDrawers();
        scrollAfterRender(url, restoreScroll);
    } catch (error) {
        if (error.name === 'AbortError') {
            return;
        }

        window.location.assign(url.href);
    } finally {
        if (pending === controller) {
            pending = null;
            setLoading(false);
        }
    }
}

export function startSpaNavigation() {
    if (!document.querySelector(CONTENT_SELECTOR)) {
        return;
    }

    document.addEventListener('click', (event) => {
        if (!(event.target instanceof Element)) {
            return;
        }

        const link = event.target.closest('a[href]');
        const url = resolveLink(link, event);

        if (!url) {
            return;
        }

        event.preventDefault();
        visit(url);
    });

    window.addEventListener('popstate', () => {
        const url = new URL(window.location.href);

        if (url.origin !== window.location.origin) {
            window.location.reload();

            return;
        }

        visit(url, { push: false, restoreScroll: true });
    });
}
