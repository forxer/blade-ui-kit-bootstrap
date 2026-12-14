import { afterEach, test } from 'node:test';
import assert from 'node:assert/strict';
import { boot, uncaughtErrors } from './harness.mjs';

afterEach(() => assert.deepEqual(uncaughtErrors(), []));

const trigger = (id, attributes = '') => `
    <a id="${id}" href="#done" data-buk-confirm="Delete <b>it</b>?" data-buk-confirm-modal="m" ${attributes}>
        <i id="${id}-icon"></i>Go
    </a>`;

const MODAL = `
    <div id="m" class="modal">
        <div class="modal-body"></div>
        <button id="yes" data-buk-confirm-trigger="yes"></button>
    </div>`;

const PAGE = trigger('go') + MODAL;

for (const bootstrap of [5, 4]) {
    const on = (name) => `bootstrap ${bootstrap}: ${name}`;

    test(on('asks before the default action, then replays the click once'), () => {
        const app = boot({ body: PAGE, bootstrap });
        const passed = app.passedClicks('#go');

        assert.equal(app.click('#go').defaultPrevented, true);
        assert.equal(app.modal('#m').isShown, true);
        assert.equal(passed(), 0);

        app.click('#yes');
        assert.equal(passed(), 1);
        assert.equal(app.modal('#m').isShown, false);
        assert.equal(app.$('#go').hasAttribute('data-confirmed'), false);
    });

    test(on('asks again on the next click'), () => {
        const app = boot({ body: PAGE, bootstrap });
        app.click('#go');
        app.click('#yes');

        assert.equal(app.click('#go').defaultPrevented, true);
        assert.equal(app.modal('#m').showCalls, 2);
    });

    test(on('replays once after several cancelled asks'), () => {
        const app = boot({ body: PAGE, bootstrap });
        const passed = app.passedClicks('#go');

        for (let i = 0; i < 3; i++) {
            app.click('#go');
            app.modal('#m').close();
        }
        app.click('#go');
        app.click('#yes');

        assert.equal(passed(), 1);
    });

    test(on('"yes" during the opening replays at once and closes when opened'), () => {
        const app = boot({ body: PAGE, bootstrap, animate: true });
        const passed = app.passedClicks('#go');
        app.click('#go');

        app.click('#yes');
        assert.equal(passed(), 1);
        assert.equal(app.modal('#m').hideCalls, 0);

        app.click('#yes');
        assert.equal(passed(), 1);

        app.modal('#m').finishOpening();
        assert.equal(app.modal('#m').isShown, false);
        assert.equal(app.modal('#m').hideCalls, 1);
    });

    test(on('a modal shared by two triggers replays only the last one asked'), () => {
        const app = boot({ body: trigger('first') + trigger('second') + MODAL, bootstrap });
        const first = app.passedClicks('#first');
        const second = app.passedClicks('#second');

        app.click('#first');
        app.modal('#m').close();
        app.click('#second');
        app.click('#yes');

        assert.deepEqual([first(), second()], [0, 1]);
    });

    test(on('replays nothing when the trigger left the document'), () => {
        const app = boot({ body: PAGE, bootstrap });
        const go = app.$('#go');
        let replayed = 0;
        app.click('#go');
        go.addEventListener('click', () => replayed++);
        go.remove();

        app.click('#yes');

        assert.equal(replayed, 0);
        assert.equal(app.modal('#m').isShown, false);
    });

    test(on('cancels the click and logs when the modal API is missing'), () => {
        const app = boot({ body: PAGE, bootstrap, modal: false });

        assert.equal(app.click('#go').defaultPrevented, true);
        assert.equal(app.console.errors.length, 1);
        assert.match(app.console.errors[0], /^\[blade-ui-kit-bootstrap\]/);
    });

    test(on('a yes in another modal replays nothing'), () => {
        const other = `
            <div id="m2" class="modal">
                <div class="modal-body"></div>
                <button id="yes2" data-buk-confirm-trigger="yes"></button>
            </div>`;
        const app = boot({ body: PAGE + other, bootstrap });
        const passed = app.passedClicks('#go');

        app.click('#go');
        app.click('#yes2');
        assert.equal(passed(), 0);
        assert.equal(app.modal('#m').isShown, true);

        app.click('#yes');
        assert.equal(passed(), 1);
    });

    test(on('an ask while the modal is already shown: yes still closes it, and the next ask stays open'), () => {
        const app = boot({ body: PAGE, bootstrap });
        const passed = app.passedClicks('#go');

        app.click('#go');
        app.click('#go');
        app.click('#yes');
        assert.equal(passed(), 1);
        assert.equal(app.modal('#m').isShown, false);

        app.click('#go');
        assert.equal(app.modal('#m').isShown, true);
    });

    test(on('an entry replaced during the opening closes nothing'), () => {
        const app = boot({ body: trigger('first') + trigger('second') + MODAL, bootstrap, animate: true });
        const first = app.passedClicks('#first');
        const second = app.passedClicks('#second');

        app.click('#first');
        app.click('#second');
        app.modal('#m').finishOpening();
        assert.equal(app.modal('#m').isShown, true);

        app.click('#yes');
        assert.deepEqual([first(), second()], [0, 1]);
        assert.equal(app.modal('#m').isShown, false);
    });
}

test('handles a trigger added after the script ran, and a click on its child', () => {
    const app = boot({ body: MODAL });
    app.document.body.insertAdjacentHTML('beforeend', trigger('late'));

    assert.equal(app.click('#late-icon').defaultPrevented, true);
    assert.equal(app.modal('#m').isShown, true);
});

test('inserts the message as text unless it is flagged as HTML', () => {
    const app = boot({ body: trigger('text') + trigger('html', 'data-buk-confirm-html') + MODAL });
    const body = app.$('#m .modal-body');

    app.click('#text');
    assert.equal(body.querySelector('b'), null);
    assert.equal(body.querySelector('p').textContent, 'Delete <b>it</b>?');
    app.modal('#m').close();

    app.click('#html');
    assert.equal(body.querySelector('p b').textContent, 'it');
});

test('cancels the click and logs when the modal is missing or has no body', () => {
    const app = boot({ body: trigger('go') + '<div id="m" class="modal"></div>' });

    assert.equal(app.click('#go').defaultPrevented, true);
    app.$('#m').remove();
    assert.equal(app.click('#go').defaultPrevented, true);
    assert.equal(app.console.errors.length, 2);
});

test('cancels the click and logs without any Bootstrap', () => {
    const app = boot({ body: PAGE, bootstrap: null });

    assert.equal(app.click('#go').defaultPrevented, true);
    assert.equal(app.console.errors.length, 1);
});

test('does not stop the propagation of the cancelled click', () => {
    const app = boot({ body: PAGE });
    const seen = [];
    app.document.addEventListener('click', (event) => seen.push(event.defaultPrevented));

    app.click('#go');

    assert.deepEqual(seen, [true]);
});

test('running the file twice asks once', () => {
    const app = boot({ body: PAGE });
    app.load();

    app.click('#go');

    assert.equal(app.modal('#m').showCalls, 1);
});

test('keeps askConfirm() as a no-op', () => {
    const app = boot({ body: PAGE });

    assert.equal(app.window.askConfirm('[data-buk-confirm]'), undefined);
    app.click('#go');
    assert.equal(app.modal('#m').showCalls, 1);
});

// The afterEach guard is the assertion: a listener calling closest() on the document throws.
test('ignores a click whose target is not an element', () => {
    const app = boot({ body: PAGE });

    const event = new app.window.MouseEvent('click', { bubbles: true, cancelable: true });
    app.document.dispatchEvent(event);

    assert.equal(event.defaultPrevented, false);
});
