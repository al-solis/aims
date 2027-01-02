/*
 * Unsaved-changes guard for every form and modal.
 * Opt out:      <form data-no-guard>
 * Save button:  data-guard-save   (a button that closes a modal AND saves)
 * After AJAX:   UnsavedGuard.clear(formOrContainer)
 */
(function () {
    const MODAL = '[data-guard-modal], [role="dialog"], [aria-modal="true"], div[id$="-modal"], div[id$="Modal"]';
    const CLOSER = '[data-modal-hide], [data-modal-toggle], [data-close-modal], [data-dismiss="modal"], [onclick^="close"]';
    const MESSAGE = 'You have unsaved changes. Discard them?';

    const originals = new Map(); // field -> value before the user touched it
    const edited = new Set();
    let submitting = false;

    const read = el => (el.type === 'checkbox' || el.type === 'radio') ? String(el.checked) : el.value;

    function guarded(el) {
        if (!el || !el.matches || !el.matches('input, select, textarea')) return false;
        if (['hidden', 'submit', 'button', 'search'].includes(el.type)) return false;
        if (el.closest('[data-no-guard]')) return false;
        if (el.form && el.form.method === 'get') return false; // search and filter forms
        return !!(el.form || el.closest(MODAL));
    }

    function remember(e) {
        const el = e.target.closest?.('label')?.control || e.target;
        if (guarded(el) && !originals.has(el)) originals.set(el, read(el));
    }

    function track(e) {
        const el = e.target;
        if (!guarded(el)) return;
        if (!originals.has(el)) {
            if (!e.isTrusted) return; // value filled in by script
            const fallback = (el.type === 'checkbox' || el.type === 'radio') ? String(el.defaultChecked) : (el.defaultValue ?? '');
            originals.set(el, fallback);
        }
        edited.add(el);
    }

    function isDirty(scope = document) {
        if (scope === document && document.querySelector('form[data-unsaved]')) return true;
        return [...edited].some(el => el.isConnected && scope.contains(el) && read(el) !== originals.get(el));
    }

    function clear(scope = document) {
        [...originals.keys()].forEach(el => {
            if (scope.contains(el) || !el.isConnected) {
                originals.delete(el);
                edited.delete(el);
            }
        });
    }

    ['focusin', 'pointerdown'].forEach(t => window.addEventListener(t, remember, true));
    ['input', 'change'].forEach(t => window.addEventListener(t, track, true));

    // Back, forward, refresh, closing the tab, clicking a link
    window.addEventListener('beforeunload', e => {
        if (submitting || !isDirty()) return;
        e.preventDefault();
        e.returnValue = '';
    });

    // Saving must not trigger the warning
    window.addEventListener('submit', e => {
        if (!e.defaultPrevented && e.target.method !== 'dialog') submitting = true;
    });
    const nativeSubmit = HTMLFormElement.prototype.submit;
    HTMLFormElement.prototype.submit = function () {
        submitting = true;
        nativeSubmit.call(this);
    };
    window.addEventListener('pageshow', () => submitting = false);

    function confirmClose(e, modal) {
        if (!modal || !isDirty(modal)) return;
        if (window.confirm(MESSAGE)) {
            clear(modal);
        } else {
            e.preventDefault();
            e.stopImmediatePropagation();
        }
    }

    // Close (X), Cancel and backdrop click
    window.addEventListener('click', e => {
        if (e.target.matches(MODAL)) return confirmClose(e, e.target);

        const closer = e.target.closest(CLOSER);
        if (!closer || closer.matches('[type="submit"], [data-guard-save]')) return;
        if (/submit|save/i.test(closer.getAttribute('onclick') || '')) return;
        confirmClose(e, closer.closest(MODAL));
    }, true);

    const isHidden = el => getComputedStyle(el).display === 'none';

    // Escape key
    window.addEventListener('keydown', e => {
        if (e.key !== 'Escape') return;
        const open = [...document.querySelectorAll(MODAL)].filter(m => !isHidden(m)).pop();
        confirmClose(e, open);
    }, true);

    // A modal closed by your own code (e.g. after an AJAX save) starts clean next time
    new MutationObserver(list => list.forEach(({ target }) => {
        if (target.matches(MODAL) && isHidden(target)) clear(target);
    })).observe(document.documentElement, {
        subtree: true,
        attributes: true,
        attributeFilter: ['class', 'style', 'hidden']
    });

    window.UnsavedGuard = { clear, isDirty };
})();
