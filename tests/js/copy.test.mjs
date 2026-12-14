import { afterEach, test } from 'node:test';
import assert from 'node:assert/strict';
import { boot, uncaughtErrors } from './harness.mjs';

afterEach(() => assert.deepEqual(uncaughtErrors(), []));

const button = (attributes = 'data-buk-copy-text="hello"') => `
    <button id="copy" title="Copy it" ${attributes}
        data-buk-copy-success="Copied" data-buk-copy-error="Copy failed"><i id="icon"></i></button>`;

const events = (app) => {
    const seen = [];
    for (const type of ['buk-copy:success', 'buk-copy:error']) {
        app.document.addEventListener(type, (event) => seen.push([type, event.detail.text]));
    }

    return seen;
};

for (const bootstrap of [5, 4]) {
    const on = (name) => `bootstrap ${bootstrap}: ${name}`;

    test(on('copies, dispatches the event and shows the success message'), async () => {
        const app = boot({ body: button(), bootstrap });
        const seen = events(app);
        app.initTooltip('#copy');

        app.click('#icon');
        await app.flush();

        assert.deepEqual(app.clipboard.written, ['hello']);
        assert.deepEqual(seen, [['buk-copy:success', 'hello']]);
        assert.equal(app.tooltip('#copy').text, 'Copied');
        assert.equal(app.$('#copy').getAttribute(app.tooltipAttribute), 'Copy it');
    });

    test(on('shows the message on a button whose tooltip is not initialised'), async () => {
        const app = boot({ body: button(), bootstrap });

        app.click('#copy');
        await app.flush();

        assert.equal(app.tooltip('#copy').text, 'Copied');
    });

    test(on('closes the bubble itself after 2 seconds, a new click restarting the delay'), async () => {
        const app = boot({ body: button(), bootstrap });
        app.click('#copy');
        await app.flush();

        app.clock.tick(1500);
        app.click('#copy');
        await app.flush();
        app.clock.tick(1999);
        assert.equal(app.tooltip('#copy').text, 'Copied');

        app.clock.tick(1);
        assert.equal(app.tooltip('#copy').text, null);
        assert.equal(app.tooltip('#copy').hideCalls, 1);
    });

    test(on('closes the bubble of a button removed from the page'), async () => {
        const app = boot({ body: button(), bootstrap });
        app.click('#copy');
        await app.flush();
        const bubble = app.tooltip('#copy');
        app.$('#copy').remove();

        app.clock.tick(2000);

        assert.equal(bubble.hideCalls, 1);
    });

    test(on('copies and dispatches without the tooltip API, warning once'), async () => {
        const app = boot({ body: button(), bootstrap, tooltip: false });
        const seen = events(app);

        app.click('#copy');
        app.click('#copy');
        await app.flush();

        assert.equal(seen.length, 2);
        assert.equal(app.console.warnings.length, 1);
        assert.match(app.console.warnings[0], /^\[blade-ui-kit-bootstrap\]/);
    });
}

test('removes the working attribute it added on a button re-rendered by Livewire', async () => {
    const app = boot({ body: button() });
    const copy = app.$('#copy');
    app.initTooltip('#copy');
    copy.removeAttribute(app.tooltipAttribute); // what the morphing does
    copy.setAttribute('title', 'Copy it');

    app.click('#copy');
    await app.flush();

    assert.equal(app.tooltip('#copy').text, 'Copied');
    assert.equal(copy.hasAttribute(app.tooltipAttribute), false);
});

test('reads the target: the value of a field, the text of another element', async () => {
    const app = boot({ body: button('data-buk-copy-target="#field"') + '<input id="field" value="from field"><span id="span"> from span </span>' });

    app.click('#copy');
    app.$('#copy').setAttribute('data-buk-copy-target', '#span');
    app.click('#copy');
    await app.flush();

    assert.deepEqual(app.clipboard.written, ['from field', ' from span ']);
});

test('fails with a null text when the target is missing or its selector invalid', async () => {
    for (const selector of ['#nope', '#1abc']) {
        const app = boot({ body: button(`data-buk-copy-target="${selector}"`) });
        const seen = events(app);

        app.click('#copy'); // '#1abc' makes querySelector() throw: the afterEach guard watches it
        await app.flush();

        assert.deepEqual(seen, [['buk-copy:error', null]]);
        assert.equal(app.tooltip('#copy').text, 'Copy failed');
    }
});

test('fails with the text when the clipboard rejects or is absent', async () => {
    const rejecting = boot({ body: button() });
    rejecting.clipboard.fail = true;

    for (const app of [rejecting, boot({ body: button(), clipboard: false })]) {
        const seen = events(app);

        app.click('#copy');
        await app.flush();

        assert.deepEqual(seen, [['buk-copy:error', 'hello']]);
        assert.equal(app.tooltip('#copy').text, 'Copy failed');
    }
});

test('copies without a bubble when the button carries no message', async () => {
    const app = boot({ body: '<button id="copy" data-buk-copy-text="hello"></button>' });
    const seen = events(app);

    app.click('#copy');
    await app.flush();

    assert.deepEqual(seen, [['buk-copy:success', 'hello']]);
    assert.equal(app.tooltip('#copy'), null);
});

test('does nothing when a listener of the application cancelled the click', async () => {
    const app = boot({ body: button() });
    app.$('#copy').addEventListener('click', (event) => event.preventDefault());

    app.click('#copy');
    await app.flush();

    assert.deepEqual(app.clipboard.written, []);
});

test('waits for the confirmation on a copy button with confirm', async () => {
    const app = boot({ body: button('data-buk-copy-text="hello" data-buk-confirm="Sure?" data-buk-confirm-modal="m"') + `
        <div id="m" class="modal"><div class="modal-body"></div><button id="yes" data-buk-confirm-trigger="yes"></button></div>` });

    app.click('#copy');
    await app.flush();
    assert.deepEqual(app.clipboard.written, []);

    app.click('#yes');
    await app.flush();
    assert.deepEqual(app.clipboard.written, ['hello']);
});

test('handles a button added after the script ran, and runs once when loaded twice', async () => {
    const app = boot({ body: '' });
    app.load();
    app.document.body.insertAdjacentHTML('beforeend', button());

    app.click('#copy');
    await app.flush();

    assert.deepEqual(app.clipboard.written, ['hello']);
});

test('bootstrap 4: a missing tooltip instance counts as a missing API, warning once', async () => {
    const app = boot({ body: button(), bootstrap: 4 });
    const seen = events(app);
    app.window.jQuery.fn.data = () => undefined; // Bootstrap 5 behind jQuery: no 'bs.tooltip' data

    app.click('#copy');
    app.click('#copy');
    await app.flush();

    assert.deepEqual(app.clipboard.written, ['hello', 'hello']);
    assert.equal(seen.length, 2);
    assert.equal(app.console.warnings.length, 1);
    assert.match(app.console.warnings[0], /^\[blade-ui-kit-bootstrap\]/);
});

test('the copy script of the previous versions does not register a second listener', async () => {
    const app = boot({ body: button() });
    app.window.eval(`
        window.oldListenerCalls = 0;
        (function () {
            if (window.__bukCopyListener) {
                return;
            }
            window.__bukCopyListener = true;
            document.addEventListener('click', () => { window.oldListenerCalls++; });
        })();
    `);
    const seen = events(app);

    app.click('#copy');
    await app.flush();

    assert.equal(app.window.oldListenerCalls, 0);
    assert.deepEqual(app.clipboard.written, ['hello']);
    assert.equal(seen.length, 1);
});
