import { readFileSync } from 'node:fs';
import { JSDOM, VirtualConsole } from 'jsdom';

const SCRIPT = new URL('../../resources/js/blade-ui-kit-bootstrap.js', import.meta.url);

/** @type {Error[]} */
let uncaught = [];

/** Exceptions thrown by listeners since the last call, in every window booted. Empties the list. */
export function uncaughtErrors() {
    const errors = uncaught;
    uncaught = [];

    return errors;
}

/**
 * Boots a jsdom window with a fake Bootstrap 5 or 4, then evaluates the real script file.
 *
 * @param {object}   options
 * @param {string}   options.body       HTML of <body>.
 * @param {5|4|null} options.bootstrap  Fake to install. Default 5.
 * @param {boolean}  options.modal      Expose the modal API. Default true.
 * @param {boolean}  options.tooltip    Expose the tooltip API. Default true.
 * @param {boolean}  options.animate    Keep a modal "opening" until finishOpening(). Default false.
 * @param {boolean}  options.clipboard  Define navigator.clipboard. Default true.
 * @param {boolean}  options.load       Evaluate the script at once. Default true.
 */
export function boot(options = {}) {
    const {
        body = '',
        bootstrap = 5,
        modal: withModal = true,
        tooltip: withTooltip = true,
        animate = false,
        clipboard: withClipboard = true,
        load: loadNow = true,
    } = options;

    const errors = [];
    const warnings = [];
    const virtualConsole = new VirtualConsole();
    virtualConsole.on('error', (message) => errors.push(message));
    virtualConsole.on('warn', (message) => warnings.push(message));
    virtualConsole.on('jsdomError', (error) => {
        uncaught.push(error.detail instanceof Error ? error.detail : error);
    });

    const dom = new JSDOM(`<!DOCTYPE html><html><body>${body}</body></html>`, {
        runScripts: 'outside-only',
        url: 'https://example.test/',
        virtualConsole,
    });
    const { window } = dom;
    const { document } = window;

    // Fake clock, installed before the script is evaluated.
    const timers = new Map();
    let now = 0;
    let nextTimerId = 1;
    window.setTimeout = (callback, delay = 0, ...args) => {
        const id = nextTimerId++;
        timers.set(id, { at: now + Math.max(0, Number(delay) || 0), callback, args });

        return id;
    };
    window.clearTimeout = (id) => {
        timers.delete(id);
    };
    const clock = {
        tick(ms) {
            const target = now + ms;
            for (;;) {
                let dueId = null;
                for (const [id, timer] of timers) {
                    if (timer.at <= target && (dueId === null || timer.at < timers.get(dueId).at)) {
                        dueId = id;
                    }
                }
                if (dueId === null) {
                    break;
                }
                const timer = timers.get(dueId);
                timers.delete(dueId);
                now = Math.max(now, timer.at);
                timer.callback(...timer.args);
            }
            now = target;
        },
    };

    // Clipboard.
    const clipboard = { written: [], fail: false };
    if (withClipboard) {
        Object.defineProperty(window.navigator, 'clipboard', {
            configurable: true,
            value: {
                writeText(text) {
                    if (clipboard.fail) {
                        return Promise.reject(new Error('clipboard write refused'));
                    }
                    clipboard.written.push(text);

                    return Promise.resolve();
                },
            },
        });
    }

    const tooltipAttribute = bootstrap === 4 ? 'data-original-title' : 'data-bs-original-title';

    // Live fake objects, one per element.
    const modals = new WeakMap();
    const tooltips = new WeakMap();

    function modalState(element) {
        let state = modals.get(element);
        if (!state) {
            const shownCallbacks = [];
            state = {
                instantiated: false,
                isShown: false,
                isOpening: false,
                showCalls: 0,
                hideCalls: 0,
                shownCallbacks,
                show() {
                    state.showCalls++;
                    if (state.isShown || state.isOpening) {
                        return;
                    }
                    state.isOpening = true;
                    if (!animate) {
                        state.finishOpening();
                    }
                },
                hide() {
                    if (!state.isShown) {
                        return;
                    }
                    state.isShown = false;
                    state.hideCalls++;
                },
                finishOpening() {
                    if (!state.isOpening) {
                        return;
                    }
                    state.isOpening = false;
                    state.isShown = true;
                    if (bootstrap === 4) {
                        shownCallbacks.splice(0).forEach((callback) => callback.call(element, new window.Event('shown.bs.modal')));
                    } else {
                        element.dispatchEvent(new window.Event('shown.bs.modal', { bubbles: true }));
                    }
                },
                close() {
                    state.hide();
                },
            };
            modals.set(element, state);
        }

        return state;
    }

    function tooltipState(element, create = false) {
        let state = tooltips.get(element);
        if (!state && create) {
            const title = element.getAttribute('title');
            if (bootstrap === 4) {
                // Bootstrap 4.6.2 _fixTitle().
                if (title || typeof element.getAttribute(tooltipAttribute) !== 'string') {
                    element.setAttribute(tooltipAttribute, title || '');
                    element.setAttribute('title', '');
                }
            } else if (title !== null && title !== '') {
                // Bootstrap 5.3 _fixTitle() returns when the title is empty.
                element.setAttribute(tooltipAttribute, title);
                element.removeAttribute('title');
            }
            state = {
                text: null,
                hideCalls: 0,
                show() {
                    state.text = element.getAttribute(tooltipAttribute);
                },
                hide() {
                    state.text = null;
                    state.hideCalls++;
                },
            };
            tooltips.set(element, state);
        }

        return state ?? null;
    }

    if (bootstrap === 5) {
        class Modal {
            constructor(element) {
                const state = modalState(element);
                state.instantiated = true;

                // Returning the live fake makes `new Modal(element)` the same object as getInstance().
                return state;
            }

            static getInstance(element) {
                const state = modals.get(element);

                return state?.instantiated ? state : null;
            }
        }
        class Tooltip {
            constructor(element) {
                return tooltipState(element, true);
            }

            static getInstance(element) {
                return tooltipState(element);
            }
        }
        class Collapse {}
        window.bootstrap = { Collapse };
        if (withModal) {
            window.bootstrap.Modal = Modal;
        }
        if (withTooltip) {
            window.bootstrap.Tooltip = Tooltip;
        }
    } else if (bootstrap === 4) {
        // Bootstrap 4.6.2 UMD build: classes on window.bootstrap, no static getInstance.
        class Modal {}
        class Tooltip {}
        window.bootstrap = {};
        if (withModal) {
            window.bootstrap.Modal = Modal;
        }
        if (withTooltip) {
            window.bootstrap.Tooltip = Tooltip;
        }

        const fn = {
            data(key) {
                return key === 'bs.tooltip' ? (tooltipState(this[0]) ?? undefined) : undefined;
            },
            one(type, callback) {
                if (type === 'shown.bs.modal') {
                    modalState(this[0]).shownCallbacks.push(callback);
                }

                return this;
            },
        };
        if (withModal) {
            fn.modal = function (action) {
                if (typeof action === 'string' && !['toggle', 'show', 'hide', 'handleUpdate'].includes(action)) {
                    throw new TypeError('No method named "' + action + '"');
                }
                const state = modalState(this[0]);
                state.instantiated = true;
                if (action === 'show') {
                    state.show();
                } else if (action === 'hide') {
                    state.hide();
                }

                return this;
            };
        }
        if (withTooltip) {
            fn.tooltip = function (action) {
                const methods = ['show', 'hide', 'toggle', 'enable', 'disable', 'toggleEnabled', 'dispose', 'update'];
                if (typeof action === 'string') {
                    if (!methods.includes(action)) {
                        throw new TypeError('No method named "' + action + '"');
                    }
                    // Bootstrap 4.6.2 _jQueryInterface: nothing to hide or dispose, nothing created.
                    if (!tooltipState(this[0]) && /dispose|hide/.test(action)) {
                        return this;
                    }
                }
                const state = tooltipState(this[0], true);
                if (action === 'show' || action === 'hide') {
                    state[action]();
                }

                return this;
            };
        }
        const jQuery = (element) => {
            const wrapper = Object.create(fn);
            wrapper[0] = element;

            return wrapper;
        };
        jQuery.fn = fn;
        window.jQuery = jQuery;
    }

    const $ = (selector) => {
        const element = document.querySelector(selector);
        if (!element) {
            throw new Error(`No element matches "${selector}".`);
        }

        return element;
    };

    const app = {
        window,
        document,
        $,
        load() {
            window.eval(readFileSync(SCRIPT, 'utf8'));
        },
        click(target) {
            const element = typeof target === 'string' ? $(target) : target;
            const event = new window.MouseEvent('click', { bubbles: true, cancelable: true });
            element.dispatchEvent(event);

            return event;
        },
        passedClicks(selector) {
            let count = 0;
            $(selector).addEventListener('click', (event) => {
                if (!event.defaultPrevented) {
                    count++;
                }
            });

            return () => count;
        },
        modal: (selector) => modalState($(selector)),
        initTooltip(selector) {
            const element = $(selector);
            if (bootstrap === 5 && window.bootstrap.Tooltip) {
                new window.bootstrap.Tooltip(element);
            } else if (bootstrap === 4 && window.jQuery.fn.tooltip) {
                window.jQuery(element).tooltip();
            }
        },
        tooltip: (selector) => tooltipState($(selector)),
        tooltipAttribute,
        clipboard,
        console: { errors, warnings },
        clock,
        flush: () => new Promise((resolve) => setImmediate(resolve)),
    };

    if (loadNow) {
        app.load();
    }

    return app;
}
