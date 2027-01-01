/**
 * NxTPerson Private Limited — Shared Frontend Motion & Microinteraction System (K31)
 * Zero external dependencies. Progressive enhancement only: preserves no-JS behavior,
 * native form validation, CSRF/method spoofing, focus management, and prefers-reduced-motion.
 */

const REDUCED_MOTION_QUERY = '(prefers-reduced-motion: reduce)';
const isReducedMotion = () => window.matchMedia && window.matchMedia(REDUCED_MOTION_QUERY).matches;

const getLiveRegion = () => {
    let region = document.getElementById('nxt-live-announcer');
    if (!region) {
        region = document.createElement('div');
        region.id = 'nxt-live-announcer';
        region.setAttribute('aria-live', 'polite');
        region.setAttribute('aria-atomic', 'true');
        region.className = 'sr-only';
        document.body.appendChild(region);
    }
    return region;
};

const announce = (message) => {
    if (!message) return;
    const region = getLiveRegion();
    region.textContent = '';
    window.requestAnimationFrame(() => {
        region.textContent = message;
    });
};

/**
 * K31-A: Menu to Button
 * Progressive enhancer for [data-nxt-menu-trigger] toggles with Escape close,
 * click-outside dismissal, aria-expanded sync, and focus restoration.
 */
const initMenuToButton = () => {
    const triggers = document.querySelectorAll('[data-nxt-menu-trigger]');
    if (!triggers.length) return;

    const closePanel = (trigger, panel, restoreFocus = false) => {
        trigger.setAttribute('aria-expanded', 'false');
        panel.dataset.state = 'closed';
        window.setTimeout(() => {
            if (panel.dataset.state === 'closed') {
                panel.hidden = true;
            }
        }, isReducedMotion() ? 0 : 220);
        if (restoreFocus && typeof trigger.focus === 'function') {
            trigger.focus();
        }
    };

    const openPanel = (trigger, panel) => {
        panel.hidden = false;
        window.requestAnimationFrame(() => {
            panel.dataset.state = 'open';
            trigger.setAttribute('aria-expanded', 'true');
        });
    };

    triggers.forEach((trigger) => {
        if (trigger.dataset.nxtMenuBound === 'true') return;
        const targetId = trigger.getAttribute('aria-controls');
        const panel = targetId ? document.getElementById(targetId) : null;
        if (!panel) return;

        trigger.dataset.nxtMenuBound = 'true';
        if (!panel.dataset.state) {
            panel.dataset.state = trigger.getAttribute('aria-expanded') === 'true' ? 'open' : 'closed';
        }

        trigger.addEventListener('click', (event) => {
            event.preventDefault();
            const isOpen = trigger.getAttribute('aria-expanded') === 'true';
            if (isOpen) {
                closePanel(trigger, panel, false);
            } else {
                openPanel(trigger, panel);
            }
        });

        document.addEventListener('click', (event) => {
            if (trigger.getAttribute('aria-expanded') !== 'true') return;
            if (trigger.contains(event.target) || panel.contains(event.target)) return;
            closePanel(trigger, panel, false);
        });

        document.addEventListener('keydown', (event) => {
            if (event.key !== 'Escape') return;
            if (trigger.getAttribute('aria-expanded') !== 'true') return;
            closePanel(trigger, panel, true);
        });
    });
};

/**
 * K31-B: Skeleton Handoff (for genuinely asynchronous regions only; zero artificial delay)
 */
const skeletonHandoff = (container, contentNodeOrText) => {
    if (!container) return;
    container.setAttribute('aria-busy', 'false');
    container.innerHTML = '';
    const wrapper = document.createElement('div');
    wrapper.className = 'nxt-skeleton-handoff';
    wrapper.dataset.state = isReducedMotion() ? 'ready' : 'entering';
    if (contentNodeOrText instanceof Node) {
        wrapper.appendChild(contentNodeOrText);
    } else if (typeof contentNodeOrText === 'string') {
        wrapper.textContent = contentNodeOrText;
    }
    container.appendChild(wrapper);
    if (!isReducedMotion()) {
        window.requestAnimationFrame(() => {
            wrapper.dataset.state = 'ready';
        });
    }
};

const nxtI18n = () => (typeof window !== 'undefined' && window.__nxtI18n) ? window.__nxtI18n : {};

const showSkeletonError = (container, message, onRetry) => {
    if (!container) return;
    container.setAttribute('aria-busy', 'false');
    const i18n = nxtI18n();
    const wrap = document.createElement('div');
    wrap.className = 'rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 flex items-center justify-between gap-3';
    const text = document.createElement('span');
    text.textContent = message || i18n.load_error || 'Unable to load content. Please try again.';
    wrap.appendChild(text);
    if (typeof onRetry === 'function') {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'nxt-btn-transition shrink-0 rounded-lg border border-rose-300 bg-white px-3 py-1.5 text-xs font-semibold text-rose-800 hover:bg-rose-100';
        btn.textContent = i18n.retry || 'Retry';
        btn.addEventListener('click', onRetry);
        wrap.appendChild(btn);
    }
    container.innerHTML = '';
    container.appendChild(wrap);
    announce(text.textContent);
};

/**
 * K31-C: Button to Progress
 * Preserves submitted button name/value, respects native validation & cancelled confirm(),
 * blocks duplicate submits, preserves button dimensions, restores on bfcache pageshow.
 */
const restoreFormControls = (form) => {
    if (!form) return;
    delete form.dataset.nxtSubmitting;
    form.querySelectorAll('[data-nxt-temp-submit-input="true"]').forEach((el) => el.remove());
    form.querySelectorAll('[data-nxt-loading="true"]').forEach((btn) => {
        btn.disabled = false;
        btn.removeAttribute('aria-busy');
        btn.removeAttribute('data-nxt-loading');
        if (btn.dataset.nxtOriginalHtml !== undefined) {
            btn.innerHTML = btn.dataset.nxtOriginalHtml;
            delete btn.dataset.nxtOriginalHtml;
        }
        btn.style.minWidth = '';
        btn.style.minHeight = '';
    });
};

const inferProcessingLabel = (button) => {
    if (button.dataset.loadingLabel) return button.dataset.loadingLabel;
    const i18n = nxtI18n();
    const action = (button.dataset.loadingAction || '').toLowerCase();
    if (action && Object.hasOwn(i18n, action)) return i18n[action];
    const text = (button.textContent || '').trim().toLowerCase();
    if (text.includes('save') || text.includes('update')) return i18n.saving || 'Saving...';
    if (text.includes('upload')) return i18n.uploading || 'Uploading...';
    if (text.includes('sign in') || text.includes('log in') || text.includes('login')) return i18n.signing_in || 'Signing in...';
    if (text.includes('register') || text.includes('create')) return i18n.creating || 'Creating...';
    if (text.includes('submit') || text.includes('send') || text.includes('enquir')) return i18n.submitting || 'Submitting...';
    return i18n.processing || 'Processing...';
};

const initButtonToProgress = () => {
    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) return;
        if (form.hasAttribute('data-nxt-no-progress')) return;
        if (event.defaultPrevented) return;
        if (typeof form.checkValidity === 'function' && !form.checkValidity()) return;

        if (form.dataset.nxtSubmitting === 'true') {
            event.preventDefault();
            return;
        }

        const submitter = event.submitter instanceof HTMLElement
            ? event.submitter
            : form.querySelector('button[type="submit"], input[type="submit"]');

        if (!submitter || !(submitter instanceof HTMLButtonElement)) return;
        if (submitter.disabled || submitter.hasAttribute('data-nxt-no-progress')) return;

        form.dataset.nxtSubmitting = 'true';

        // Preserve clicked submit button name/value before disabling it
        if (submitter.name) {
            const hidden = document.createElement('input');
            hidden.type = 'hidden';
            hidden.name = submitter.name;
            hidden.value = submitter.value;
            hidden.setAttribute('data-nxt-temp-submit-input', 'true');
            form.appendChild(hidden);
        }

        const rect = submitter.getBoundingClientRect();
        if (rect.width > 0) submitter.style.minWidth = `${Math.ceil(rect.width)}px`;
        if (rect.height > 0) submitter.style.minHeight = `${Math.ceil(rect.height)}px`;

        const label = inferProcessingLabel(submitter);
        submitter.dataset.nxtOriginalHtml = submitter.innerHTML;
        submitter.setAttribute('data-nxt-loading', 'true');
        submitter.setAttribute('aria-busy', 'true');
        submitter.disabled = true;

        const spinner = document.createElement('span');
        spinner.className = 'nxt-spinner';
        spinner.setAttribute('aria-hidden', 'true');
        const textNode = document.createElement('span');
        textNode.textContent = label;
        submitter.innerHTML = '';
        submitter.appendChild(spinner);
        submitter.appendChild(document.createTextNode(' '));
        submitter.appendChild(textNode);

        announce(label);
    }, false);

    // Restore controls on browser back/forward cache restoration
    window.addEventListener('pageshow', (event) => {
        if (event.persisted || document.querySelector('[data-nxt-loading="true"]')) {
            document.querySelectorAll('form[data-nxt-submitting="true"], form').forEach((form) => {
                if (form.dataset.nxtSubmitting === 'true') {
                    restoreFormControls(form);
                }
            });
        }
    });
};

/**
 * K31-D: Elastic Pull (restrained horizontal boundary resistance & spring-back)
 * Only engages on [data-nxt-elastic-x] containers at scroll boundaries; never hijacks vertical scroll.
 */
const initElasticPull = () => {
    if (isReducedMotion()) return;
    const containers = document.querySelectorAll('[data-nxt-elastic-x]');
    if (!containers.length) return;

    const MAX_PULL = 36;
    const DAMPING = 0.28;

    containers.forEach((el) => {
        if (el.dataset.nxtElasticBound === 'true') return;
        el.dataset.nxtElasticBound = 'true';

        let active = false;
        let axisLocked = null;
        let startX = 0;
        let startY = 0;
        let pull = 0;
        let rafId = null;
        let springTimer = null;

        const applyTransform = (x) => {
            if (rafId !== null) window.cancelAnimationFrame(rafId);
            rafId = window.requestAnimationFrame(() => {
                el.style.transform = x === 0 ? '' : `translate3d(${x.toFixed(1)}px, 0, 0)`;
                rafId = null;
            });
        };

        const springBack = () => {
            if (!active) return;
            active = false;
            axisLocked = null;
            if (rafId !== null) {
                window.cancelAnimationFrame(rafId);
                rafId = null;
            }
            if (springTimer !== null) {
                window.clearTimeout(springTimer);
                springTimer = null;
            }
            // Always restore baseline transform even when pull was already zeroed before the pending rAF fired
            if (pull !== 0 || el.style.transform !== '') {
                el.classList.add('nxt-elastic-spring');
                el.style.transform = '';
                springTimer = window.setTimeout(() => {
                    el.classList.remove('nxt-elastic-spring');
                    springTimer = null;
                }, 300);
            }
            pull = 0;
        };

        // Prevent native HTML5 anchor ghost-drag from cancelling horizontal pointer drags in Chromium/Firefox
        el.addEventListener('dragstart', (event) => {
            event.preventDefault();
        });

        el.addEventListener('pointerdown', (event) => {
            if (event.target.closest('input, select, textarea')) return;
            if (springTimer !== null) {
                window.clearTimeout(springTimer);
                springTimer = null;
            }
            active = true;
            axisLocked = null;
            startX = event.clientX;
            startY = event.clientY;
            pull = 0;
            el.classList.remove('nxt-elastic-spring');
        }, { passive: true });

        el.addEventListener('pointermove', (event) => {
            if (!active) return;
            const dx = event.clientX - startX;
            const dy = event.clientY - startY;

            if (axisLocked === null) {
                if (Math.abs(dy) > 8 && Math.abs(dy) > Math.abs(dx)) {
                    springBack();
                    return;
                }
                if (Math.abs(dx) > 8) {
                    axisLocked = 'x';
                    if (typeof el.setPointerCapture === 'function') {
                        try { el.setPointerCapture(event.pointerId); } catch (_) {}
                    }
                } else {
                    return;
                }
            }

            const maxScroll = Math.max(0, el.scrollWidth - el.clientWidth);
            const atStart = el.scrollLeft <= 1 && dx > 0;
            const atEnd = el.scrollLeft >= maxScroll - 1 && dx < 0;

            if (atStart || atEnd) {
                const raw = dx * DAMPING;
                pull = Math.max(-MAX_PULL, Math.min(MAX_PULL, raw));
                applyTransform(pull);
            } else if (pull !== 0) {
                pull = 0;
                applyTransform(0);
            }
        }, { passive: true });

        el.addEventListener('pointerup', springBack, { passive: true });
        el.addEventListener('pointercancel', springBack, { passive: true });
        el.addEventListener('lostpointercapture', springBack, { passive: true });
        el.addEventListener('pointerleave', springBack, { passive: true });
    });
};

const initNxTPersonMotion = () => {
    if (window.__nxtMotionInitialized) return;
    window.__nxtMotionInitialized = true;

    initMenuToButton();
    initButtonToProgress();
    initElasticPull();

    window.NxTPersonMotion = {
        handoff: skeletonHandoff,
        showError: showSkeletonError,
        resetForm: restoreFormControls,
        announce,
    };
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initNxTPersonMotion);
} else {
    initNxTPersonMotion();
}
