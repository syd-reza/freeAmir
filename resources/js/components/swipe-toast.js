/**
 * SwipeToast — a framework-free port of the React Bits `SwipeToast` component.
 *
 * The markup, data attributes and CSS class names match the original so the
 * stylesheet in `resources/css/swipe-toast.css` can be used unchanged. The
 * component is deliberately DOM-only: it never touches Alpine or React, which
 * keeps it usable from Blade, Alpine stores or plain scripts.
 */

const EASE_OUT = 'cubic-bezier(0.23, 1, 0.32, 1)';
const FLICK = 0.11;
const DEAD_ZONE = 3;
const RESIST_PX = 24;
const COLLAPSE_MS = 200;
const EXIT = 0.7;
const HAS_STARTING_STYLE = typeof window !== 'undefined' && 'CSSStartingStyleRule' in window;

const rubberband = (over, dim, c = 0.55) => (over * dim * c) / (dim + c * Math.abs(over));

const velocityOf = (hist) => {
    if (hist.length < 2) return 0;

    const [t0, y0] = hist[0];
    const [t1, y1] = hist[hist.length - 1];

    return performance.now() - t1 > 100 ? 0 : (y1 - y0) / Math.max(1, t1 - t0);
};

const prefersReducedMotion = () =>
    typeof window !== 'undefined' && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

export default class SwipeToast {
    constructor(options = {}) {
        this.options = options;
        this.slideMs = options.slideMs ?? 400;
        this.settleBounce = options.settleBounce ?? 0.2;
        this.swipeDistance = options.swipeDistance ?? 40;
        this.duration = options.duration ?? 4000;
        this.pauseOnHover = options.pauseOnHover ?? true;
        this.dismissible = options.dismissible ?? true;
        this.inline = options.inline ?? false;
        this.closeButton = options.closeButton ?? false;

        this.onClose = options.onClose;
        this.onAction = options.onAction;

        this.phase = 'open';
        this.instant = false;
        this.mounted = HAS_STARTING_STYLE;
        this.y = 0;
        this.fade = 1;
        this.drag = null;
        this.leaving = false;
        this.reason = 'timeout';
        this.lastInput = 'pointer';
        this.pendingClose = null;
        this.closeTimer = undefined;
        this.settleTimer = undefined;
        this.swipeTimer = undefined;
        this.fuseAnim = null;
        this.flags = { hover: false, interacting: false, focus: false, hidden: false };

        this.onPointerDown = this.onPointerDown.bind(this);
        this.onPointerMove = this.onPointerMove.bind(this);
        this.onPointerUp = this.onPointerUp.bind(this);
        this.onPointerEnter = this.onPointerEnter.bind(this);
        this.onPointerLeave = this.onPointerLeave.bind(this);
        this.onFocus = this.onFocus.bind(this);
        this.onBlur = this.onBlur.bind(this);
        this.onKeyDown = this.onKeyDown.bind(this);
        this.onVisibilityChange = this.onVisibilityChange.bind(this);

        this.build();
    }

    /* ------------------------------------------------------------------ */
    /* Markup                                                             */
    /* ------------------------------------------------------------------ */

    build() {
        const options = this.options;

        this.element = document.createElement('div');
        this.element.className = `swipe-toast${options.className ? ` ${options.className}` : ''}`;
        this.element.dataset.phase = 'open';
        this.element.dataset.inline = this.inline ? 'true' : 'false';
        this.element.dataset.fuse = this.duration > 0 ? (options.fuse ?? 'bottom') : 'none';
        this.element.dataset.dismissible = this.dismissible ? 'true' : 'false';
        this.element.dataset.mounted = this.mounted ? 'true' : 'false';

        const vars = {
            '--st-w': `${options.width ?? 356}px`,
            '--st-radius': `${options.radius ?? 12}px`,
            '--st-slide': `${this.slideMs}ms`,
            '--st-gap': '10px',
        };

        if (options.background) vars['--st-bg'] = options.background;
        if (options.color) vars['--st-ink'] = options.color;
        if (options.fuseColor) vars['--st-fuse'] = options.fuseColor;

        Object.entries(vars).forEach(([name, value]) => this.element.style.setProperty(name, value));

        const gate = document.createElement('div');
        gate.className = 'swipe-toast__gate';

        const lift = document.createElement('div');
        lift.className = 'swipe-toast__lift';

        const card = document.createElement('div');
        card.className = 'swipe-toast__card';
        card.setAttribute('role', 'status');
        card.setAttribute('aria-live', 'polite');
        card.setAttribute('aria-atomic', 'true');
        card.tabIndex = 0;

        if (options.icon) {
            const icon = document.createElement('span');
            icon.className = 'swipe-toast__icon';
            icon.setAttribute('aria-hidden', 'true');

            if (typeof options.icon === 'string') {
                icon.innerHTML = options.icon;
            } else {
                icon.appendChild(options.icon);
            }

            card.appendChild(icon);
        }

        const body = document.createElement('span');
        body.className = 'swipe-toast__body';

        const title = document.createElement('span');
        title.className = 'swipe-toast__title';
        title.textContent = options.title ?? '';
        body.appendChild(title);

        if (options.description) {
            const description = document.createElement('span');
            description.className = 'swipe-toast__desc';
            description.textContent = options.description;
            body.appendChild(description);
        }

        card.appendChild(body);

        if (options.actionLabel) {
            const action = document.createElement('button');
            action.type = 'button';
            action.className = 'swipe-toast__action';
            action.textContent = options.actionLabel;
            action.addEventListener('click', () => {
                this.onAction?.();
                this.close('action');
            });
            card.appendChild(action);
        }

        if (this.closeButton) {
            const close = document.createElement('button');
            close.type = 'button';
            close.className = 'swipe-toast__close';
            close.setAttribute('aria-label', options.closeLabel ?? 'Close');
            close.innerHTML =
                '<svg viewBox="0 0 24 24" width="12" height="12" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>';
            close.addEventListener('click', () => this.close('close'));
            card.appendChild(close);
        }

        this.fuseEl = document.createElement('i');
        this.fuseEl.className = 'swipe-toast__fuse';
        this.fuseEl.setAttribute('aria-hidden', 'true');
        card.appendChild(this.fuseEl);

        card.addEventListener('pointerdown', this.onPointerDown);
        card.addEventListener('pointermove', this.onPointerMove);
        card.addEventListener('pointerup', this.onPointerUp);
        card.addEventListener('pointercancel', this.onPointerUp);
        card.addEventListener('pointerenter', this.onPointerEnter);
        card.addEventListener('pointerleave', this.onPointerLeave);
        card.addEventListener('focus', this.onFocus);
        card.addEventListener('blur', this.onBlur);
        card.addEventListener('keydown', this.onKeyDown);

        lift.appendChild(card);
        gate.appendChild(lift);
        this.element.appendChild(gate);

        this.card = card;
        this.setY(0);
        this.setFade(1);
    }

    /* ------------------------------------------------------------------ */
    /* Lifecycle                                                          */
    /* ------------------------------------------------------------------ */

    mount(parent, { prepend = false } = {}) {
        if (prepend) parent.prepend(this.element);
        else parent.appendChild(this.element);

        if (!HAS_STARTING_STYLE) {
            requestAnimationFrame(() => this.setMounted(true));
        }

        document.addEventListener('visibilitychange', this.onVisibilityChange);
        this.startFuse();

        return this;
    }

    destroy() {
        clearTimeout(this.closeTimer);
        clearTimeout(this.settleTimer);
        clearTimeout(this.swipeTimer);
        this.fuseAnim?.cancel();
        this.fuseAnim = null;
        document.removeEventListener('visibilitychange', this.onVisibilityChange);
        this.element.remove();
    }

    setOpen(open) {
        if (!open) {
            this.close('programmatic');

            return;
        }

        if (this.phase !== 'open') this.rescue();
    }

    /* ------------------------------------------------------------------ */
    /* Timer (the burning fuse)                                           */
    /* ------------------------------------------------------------------ */

    startFuse() {
        if (this.duration <= 0) return;

        this.fuseAnim?.cancel();
        this.fuseAnim = this.fuseEl.animate(
            [{ transform: 'scaleX(1)' }, { transform: 'scaleX(0)' }],
            { duration: this.duration, easing: 'linear', fill: 'forwards' },
        );
        this.fuseAnim.onfinish = () => this.close('timeout');
        this.syncFuse();
    }

    syncFuse() {
        const animation = this.fuseAnim;
        if (!animation) return;

        const flags = this.flags;

        if (flags.hover || flags.interacting || flags.focus || flags.hidden) {
            animation.pause();
        } else if (animation.playState === 'paused') {
            animation.play();
        }
    }

    onVisibilityChange() {
        this.flags.hidden = document.hidden;
        this.syncFuse();
    }

    /* ------------------------------------------------------------------ */
    /* Closing                                                            */
    /* ------------------------------------------------------------------ */

    close(why = 'programmatic') {
        if (this.phase !== 'open' || this.leaving) return;

        if (this.drag) {
            this.pendingClose = why;

            return;
        }

        this.fuseAnim?.pause();
        this.reason = why;

        const instant =
            why === 'escape' || ((why === 'action' || why === 'close') && this.lastInput === 'keyboard');

        this.setInstant(instant);
        this.setPhase('closing');

        clearTimeout(this.closeTimer);
        this.closeTimer = setTimeout(
            () => this.finish(why),
            instant ? 0 : this.slideMs * EXIT + 60,
        );
    }

    finish(why) {
        this.setPhase('gone');
        this.leaving = false;
        this.fuseAnim?.cancel();
        this.fuseAnim = null;

        if (this.inline) {
            clearTimeout(this.closeTimer);
            this.closeTimer = setTimeout(() => this.onClose?.(why), COLLAPSE_MS);

            return;
        }

        this.onClose?.(why);
    }

    rescue() {
        clearTimeout(this.closeTimer);
        this.setInstant(false);
        this.setY(0);
        this.setFade(1);
        this.setPhase('open');
        this.startFuse();
    }

    /* ------------------------------------------------------------------ */
    /* Pointer / keyboard                                                 */
    /* ------------------------------------------------------------------ */

    onPointerDown(event) {
        this.lastInput = 'pointer';

        if (
            event.button !== 0 ||
            !this.dismissible ||
            this.drag ||
            this.leaving ||
            event.target.closest('button')
        ) {
            return;
        }

        if (this.phase === 'closing') this.rescue();

        try {
            this.card.setPointerCapture(event.pointerId);
        } catch (error) {
            /* pointer capture is best-effort */
        }

        this.card.style.transition = '';
        this.drag = {
            id: event.pointerId,
            startY: event.clientY,
            grab: null,
            moved: false,
            hist: [[performance.now(), this.y]],
        };

        this.flags.interacting = true;
        this.syncFuse();
    }

    onPointerMove(event) {
        const drag = this.drag;
        if (!drag || drag.id !== event.pointerId) return;

        if (drag.grab === null) {
            if (Math.abs(event.clientY - drag.startY) < DEAD_ZONE) return;

            drag.grab = event.clientY - this.y;
            this.card.dataset.swiping = '';
        }

        const raw = event.clientY - drag.grab;
        const next = raw >= 0 ? raw : rubberband(raw, RESIST_PX);

        this.setY(next);
        drag.moved = true;
        drag.hist.push([performance.now(), next]);

        if (drag.hist.length > 4) drag.hist.shift();
    }

    onPointerUp(event) {
        const drag = this.drag;
        if (!drag || drag.id !== event.pointerId) return;

        this.drag = null;
        delete this.card.dataset.swiping;

        try {
            this.card.releasePointerCapture(event.pointerId);
        } catch (error) {
            /* pointer capture is best-effort */
        }

        this.flags.interacting = false;

        const dy = this.y;
        const velocity = velocityOf(drag.hist);

        if (dy > 0 && (velocity > FLICK || (dy >= this.swipeDistance && velocity >= 0))) {
            this.swipeOut(dy, velocity);

            return;
        }

        if (drag.moved) this.settle(velocity);

        const queued = this.pendingClose;
        this.pendingClose = null;

        if (queued) this.close(queued);
        else this.syncFuse();
    }

    onPointerEnter(event) {
        if (this.pauseOnHover && event.pointerType === 'mouse') {
            this.flags.hover = true;
            this.syncFuse();
        }
    }

    onPointerLeave(event) {
        if (event.pointerType === 'mouse') {
            this.flags.hover = false;
            this.syncFuse();
        }
    }

    onFocus() {
        this.flags.focus = true;
        this.syncFuse();
    }

    onBlur(event) {
        if (!event.currentTarget.contains(event.relatedTarget)) {
            this.flags.focus = false;
            this.syncFuse();
        }
    }

    onKeyDown(event) {
        if (event.key === 'Enter' || event.key === ' ') this.lastInput = 'keyboard';

        if (event.key === 'Escape' && this.dismissible) {
            event.stopPropagation();
            this.close('escape');
        }
    }

    /* ------------------------------------------------------------------ */
    /* Motion helpers                                                     */
    /* ------------------------------------------------------------------ */

    swipeOut(dy, velocity) {
        this.fuseAnim?.pause();
        this.leaving = true;
        this.pendingClose = null;

        const reduce = prefersReducedMotion();
        const distance = dy + this.card.offsetHeight;
        let duration = 0;

        if (!reduce) {
            // Honour the flick velocity so a fast swipe continues in the same direction.
            duration = Math.min(400, Math.max(180, 300 - Math.abs(velocity) * 600));
            this.card.style.transition = `transform ${duration}ms ${EASE_OUT}, opacity 200ms ${EASE_OUT}`;
            this.setY(distance);
        }

        this.setFade(0);
        this.swipeTimer = setTimeout(() => this.finish('swipe'), duration);
    }

    settle(velocity) {
        if (prefersReducedMotion()) {
            this.card.style.transition = `transform 200ms ${EASE_OUT}, opacity 200ms ${EASE_OUT}`;
            this.setY(0);

            return;
        }

        const bounce = Math.max(0, this.settleBounce);
        const easing =
            bounce > 0 ? `cubic-bezier(0.34, ${1 + bounce * 1.6}, 0.64, 1)` : EASE_OUT;

        this.card.style.transition = `transform 500ms ${easing}, opacity 200ms ${EASE_OUT}`;
        this.setY(0);
        this.setFade(1);

        clearTimeout(this.settleTimer);
        this.settleTimer = setTimeout(() => {
            this.card.style.transition = '';
        }, 520 + Math.abs(velocity) * 60);
    }

    setY(value) {
        this.y = value;
        this.card.style.transform = `translateY(${value}px)`;
    }

    setFade(value) {
        this.fade = value;
        this.card.style.opacity = String(value);
    }

    setPhase(phase) {
        this.phase = phase;
        this.element.dataset.phase = phase;
    }

    setInstant(instant) {
        this.instant = instant;

        if (instant) {
            this.element.dataset.instant = '';
        } else {
            delete this.element.dataset.instant;
        }
    }

    setMounted(mounted) {
        this.mounted = mounted;
        this.element.dataset.mounted = mounted ? 'true' : 'false';
    }
}
