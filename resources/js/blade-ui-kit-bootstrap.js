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

    document.addEventListener('click', onCaptureClick, true);
})();
