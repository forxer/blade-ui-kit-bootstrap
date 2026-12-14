/*!
 * blade-ui-kit-bootstrap: confirmation and copy handlers.
 * Classic script, no dependency, no build. Bootstrap (4 or 5) is only read at click time.
 */
(function () {
    'use strict';

    // The file may be executed more than once (stack and directive, AJAX fragments).
    if (window.__bukScript) {
        return;
    }
    window.__bukScript = true;
    // The copy script of the previous versions (published or stale compiled views) checks this flag
    // and then registers no listener of its own: a click is not copied and dispatched twice.
    window.__bukCopyListener = true;

    const LOG_PREFIX = '[blade-ui-kit-bootstrap]';

    let pending = null;   // { trigger, modal, answered } of the last ask, until "yes"
    let replaying = null; // trigger whose confirmed click is being replayed

    // -> { show(modal), hide(modal), onceShown(modal, callback) } or null
    function modalApi() {
        if (typeof window.bootstrap?.Modal?.getInstance === 'function') {
            const instance = (modal) => window.bootstrap.Modal.getInstance(modal) || new window.bootstrap.Modal(modal);

            return {
                show: (modal) => instance(modal).show(),
                hide: (modal) => instance(modal).hide(),
                onceShown: (modal, callback) => modal.addEventListener('shown.bs.modal', callback, { once: true }),
            };
        }

        if (typeof window.jQuery?.fn?.modal === 'function') {
            // Bootstrap 4 emits its events through jQuery, not as DOM events.
            return {
                show: (modal) => window.jQuery(modal).modal('show'),
                hide: (modal) => window.jQuery(modal).modal('hide'),
                onceShown: (modal, callback) => window.jQuery(modal).one('shown.bs.modal', callback),
            };
        }

        return null;
    }

    function fillMessage(body, trigger) {
        const message = trigger.getAttribute('data-buk-confirm');

        // The button components flag their message as HTML (data-buk-confirm-html);
        // a hand-written data-buk-confirm attribute is plain text.
        if (trigger.hasAttribute('data-buk-confirm-html')) {
            body.innerHTML = '<p>' + message + '</p>';

            return;
        }

        const paragraph = document.createElement('p');
        paragraph.textContent = message;
        body.replaceChildren(paragraph);
    }

    function ask(event, trigger) {
        event.preventDefault();

        const modal = document.getElementById(trigger.getAttribute('data-buk-confirm-modal'));
        const body = modal ? modal.querySelector('.modal-body') : null;
        const api = modalApi();

        if (!modal || !body) {
            console.error(LOG_PREFIX + ' Confirmation modal or its .modal-body not found.', trigger);

            return;
        }

        if (!api) {
            console.error(LOG_PREFIX + ' Bootstrap modal API not found.');

            return;
        }

        fillMessage(body, trigger);

        const entry = { trigger, modal, answered: false };
        pending = entry;

        api.onceShown(modal, () => {
            // "Yes" was answered during the opening, and no newer ask owns the modal since:
            // close now that Bootstrap accepts it.
            if (entry.answered && pending === null) {
                api.hide(modal);
            }
        });
        api.show(modal);
    }

    function answerYes(yesButton) {
        const entry = pending;

        if (!entry || !entry.modal.contains(yesButton)) {
            return;
        }

        pending = null;
        entry.answered = true;

        if (entry.trigger.isConnected) {
            replaying = entry.trigger;

            try {
                entry.trigger.click();
            } finally {
                replaying = null;
            }
        }

        // Bootstrap ignores hide() while the opening transition runs: the onceShown callback
        // of the ask closes the modal then. Never register a second one here.
        const api = modalApi();

        if (api) {
            api.hide(entry.modal);
        }
    }

    function onCaptureClick(event) {
        if (!(event.target instanceof Element)) {
            return;
        }

        const yesButton = event.target.closest('[data-buk-confirm-trigger="yes"]');

        if (yesButton) {
            answerYes(yesButton);

            return;
        }

        const trigger = event.target.closest('[data-buk-confirm]');

        if (!trigger || trigger === replaying) {
            return;
        }

        ask(event, trigger);
    }

    // Kept for views and applications that still call it: the listener below handles every trigger.
    window.askConfirm = function () {};

    const FEEDBACK_DELAY = 2000;

    let tooltipWarned = false;
    const feedbackTimers = new WeakMap(); // button -> timeout id

    // -> { attribute, instance(button), show(instance), hide(instance) } or null
    function tooltipApi() {
        if (typeof window.bootstrap?.Tooltip?.getInstance === 'function') {
            return {
                attribute: 'data-bs-original-title',
                instance: (button) => window.bootstrap.Tooltip.getInstance(button) || new window.bootstrap.Tooltip(button),
                show: (instance) => instance.show(),
                hide: (instance) => instance.hide(),
            };
        }

        if (typeof window.jQuery?.fn?.tooltip === 'function') {
            return {
                attribute: 'data-original-title',
                instance: (button) => {
                    window.jQuery(button).tooltip();

                    return window.jQuery(button).data('bs.tooltip');
                },
                show: (instance) => instance.show(),
                hide: (instance) => instance.hide(),
            };
        }

        return null;
    }

    function warnNoTooltip() {
        if (!tooltipWarned) {
            tooltipWarned = true;
            console.warn(LOG_PREFIX + ' Bootstrap tooltip API not found, no copy feedback shown.');
        }
    }

    function showFeedback(button, message) {
        if (message === null) {
            return;
        }

        const api = tooltipApi();

        if (!api) {
            warnNoTooltip();

            return;
        }

        // Creating the instance first lets Bootstrap move the title into the working attribute.
        const instance = api.instance(button);

        if (!instance) {
            warnNoTooltip();

            return;
        }

        const original = button.getAttribute(api.attribute);

        button.setAttribute(api.attribute, message);
        api.show(instance);

        if (original === null) {
            button.removeAttribute(api.attribute);
        } else {
            button.setAttribute(api.attribute, original);
        }

        clearTimeout(feedbackTimers.get(button));
        feedbackTimers.set(button, setTimeout(() => api.hide(instance), FEEDBACK_DELAY));
    }

    function notify(button, type, text) {
        button.dispatchEvent(new CustomEvent('buk-copy:' + type, { bubbles: true, detail: { text } }));
    }

    function copySucceeded(button, text) {
        try {
            showFeedback(button, button.getAttribute('data-buk-copy-success'));
        } finally {
            notify(button, 'success', text);
        }
    }

    function copyFailed(button, text) {
        try {
            showFeedback(button, button.getAttribute('data-buk-copy-error'));
        } finally {
            notify(button, 'error', text);
        }
    }

    function onBubbleClick(event) {
        if (!(event.target instanceof Element) || event.defaultPrevented) {
            return;
        }

        const button = event.target.closest('[data-buk-copy-text], [data-buk-copy-target]');

        if (!button) {
            return;
        }

        let text = button.getAttribute('data-buk-copy-text');

        if (text === null) {
            let target = null;

            try {
                target = document.querySelector(button.getAttribute('data-buk-copy-target'));
            } catch (error) {
                // Invalid selector: handled as a missing target.
            }

            if (target === null) {
                copyFailed(button, null);

                return;
            }

            text = target.matches('input, textarea, select') ? target.value : target.textContent;
        }

        if (!navigator.clipboard) {
            copyFailed(button, text);

            return;
        }

        navigator.clipboard.writeText(text).then(
            () => copySucceeded(button, text),
            () => copyFailed(button, text)
        );
    }

    document.addEventListener('click', onCaptureClick, true);
    document.addEventListener('click', onBubbleClick);
})();
