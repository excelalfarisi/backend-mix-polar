(function () {
    if (window.__polarValidationFocusInstalled) return;
    window.__polarValidationFocusInstalled = true;

    const errorSelector = [
        '.profile-error', '.feature-field-error', '.cj-error', '.field-error',
        '.field-error-message', '.invalid-feedback', '.error-message', '.validation-error',
        '.admin-validation-error', '.client-error', '.cp-field-error', '.pir-validation-error',
        '.project-field-error', '.project-cover-error', '.pjv-error', '.prc-error', '.cbx-error',
        '[data-validation-error]', '[id$="-error"]'
    ].join(',');
    const controlSelector = 'input:not([type="hidden"]):not([disabled]), textarea:not([disabled]), select:not([disabled]), [contenteditable="true"]';
    let scheduled = false;
    let lastFocusedError = null;

    function isVisible(element) {
        if (!element || !element.isConnected) return false;
        if (element.hidden || element.getAttribute('aria-hidden') === 'true') return false;
        let node = element;
        while (node && node.nodeType === 1) {
            if (node.hidden || node.hasAttribute('inert')) return false;
            const style = window.getComputedStyle(node);
            if (style.display === 'none' || style.visibility === 'hidden') return false;
            node = node.parentElement;
        }
        return element.getClientRects().length > 0;
    }

    function findControl(error) {
        let node = error;
        for (let depth = 0; node && depth < 7; depth += 1, node = node.parentElement) {
            const control = node.querySelector(controlSelector);
            if (control && isVisible(control)) return control;
        }
        return null;
    }

    function focusFirstError() {
        scheduled = false;
        const errors = Array.from(document.querySelectorAll(errorSelector))
            .filter((element) => element.textContent.trim() !== '' && isVisible(element));
        if (!errors.length) {
            lastFocusedError = null;
            return;
        }

        const error = errors[0];
        if (error === lastFocusedError && document.activeElement && document.activeElement.matches(controlSelector)) return;
        const control = findControl(error);
        const target = control || error;
        lastFocusedError = error;
        target.scrollIntoView({ behavior: 'smooth', block: 'center', inline: 'nearest' });
        if (control && typeof control.focus === 'function') {
            window.setTimeout(() => {
                try { control.focus({ preventScroll: true }); }
                catch (_) { control.focus(); }
            }, 180);
        }
    }

    function scheduleFocus() {
        if (scheduled) return;
        scheduled = true;
        window.requestAnimationFrame(() => window.requestAnimationFrame(focusFirstError));
    }

    const observer = new MutationObserver((mutations) => {
        const hasPotentialError = mutations.some((mutation) => {
            // Livewire often replaces the text inside an existing @error span.
            if (mutation.type === 'characterData' || mutation.type === 'childList' || mutation.type === 'attributes') return true;
            return false;
        });
        if (hasPotentialError) scheduleFocus();
    });

    function startObserver() {
        if (!document.body || observer.__started) return;
        observer.observe(document.body, { childList: true, subtree: true, characterData: true, attributes: true, attributeFilter: ['class', 'style', 'hidden', 'aria-hidden'] });
        observer.__started = true;
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => { startObserver(); scheduleFocus(); }, { once: true });
    } else {
        startObserver();
        scheduleFocus();
    }
    document.addEventListener('livewire:navigated', scheduleFocus);
    document.addEventListener('livewire:initialized', () => { startObserver(); scheduleFocus(); });
    document.addEventListener('submit', () => window.setTimeout(scheduleFocus, 250), true);
})();
