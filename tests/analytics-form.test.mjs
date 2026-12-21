import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';
import vm from 'node:vm';

const script = readFileSync(new URL('../site/public/scripts/dte-analytics.js', import.meta.url), 'utf8');
const origin = 'https://www.dogtrainingelite.com';
const framePath = '/dte-vendasta-form-frame/';

// Keep light DOM and shadow DOM mutations separate, as in the real widget.
function widget() {
    return {
        shadowRoot: {
            success: null,
            querySelector(selector) {
                assert.equal(selector, '.success-page');
                return this.success;
            },
        },
    };
}

function page({ hosts = [], frames = [], local = 'G-LOCAL', send = true } = {}) {
    const observers = new Map();
    const events = [];
    const listeners = {};
    const location = new URL('/connecticut', origin);
    const document = {
        cookie: '', referrer: '', readyState: 'complete', documentElement: {},
        addEventListener() {},
        querySelectorAll(selector) {
            if (selector === '.crm-form-host[data-form-id^="FormConfigID-"]') return hosts;
            if (selector === 'iframe') return frames;
            return [];
        },
    };
    const window = {
        location,
        DTE_ANALYTICS: { corporate_measurement_id: 'G-CORP', ga4_measurement_id: local, send },
        gtag(command, name, params) {
            if (command === 'event') events.push({ name, ...params });
        },
        addEventListener(name, callback) { listeners[name] = callback; },
    };
    class MutationObserver {
        constructor(callback) { this.callback = callback; }
        observe(target) {
            assert.ok(!observers.has(target), 'each root needs only one observer');
            observers.set(target, this.callback);
        }
    }
    vm.runInNewContext(script, {
        document, window, location, URLSearchParams, MutationObserver,
        clearTimeout() {}, setTimeout(callback) { callback(); },
    });
    return {
        events, layer: window.dataLayer, listeners,
        mutate(target = document.documentElement) { observers.get(target)(); },
    };
}

test('dynamic widget tracks a confirmation once, including after a resubmit', () => {
    const hosts = [];
    const { events, layer, mutate } = page({ hosts });
    const form = widget();
    hosts.push(form);
    mutate();
    mutate(form.shadowRoot); // Failed validation, no success node.
    assert.equal(events.length, 0);
    form.shadowRoot.success = {};
    mutate(form.shadowRoot);
    mutate(form.shadowRoot);
    mutate();
    assert.equal(events.length, 1);
    assert.equal(layer.length, 1);
    assert.equal(layer[0].event, 'assessment_form_submit');
    assert.equal(events[0].name, layer[0].event);
    assert.deepEqual([...events[0].send_to], ['G-CORP', 'G-LOCAL']);
    form.shadowRoot.success = null;
    mutate(form.shadowRoot);
    form.shadowRoot.success = {};
    mutate(form.shadowRoot);
    assert.equal(events.length, 2);
});

test('separate placements can each convert, including one rendered before boot', () => {
    const first = widget(), second = widget();
    first.shadowRoot.success = {};
    const { events, mutate } = page({ hosts: [first, second], local: '' });
    assert.equal(events.length, 1);
    assert.deepEqual([...events[0].send_to], ['G-CORP']);
    second.shadowRoot.success = {};
    mutate(second.shadowRoot);
    assert.equal(events.length, 2);
});

test('a frame requires a matching origin, source, path and success screen', () => {
    const host = widget();
    const doc = { location: { pathname: framePath }, querySelector: () => host };
    const frame = { contentWindow: {}, contentDocument: doc };
    const { events, listeners } = page({ frames: [frame] });
    const message = { origin, source: frame.contentWindow, data: { event: 'dte_vendasta_form_success' } };
    listeners.message(message);
    host.shadowRoot.success = {};
    listeners.message({ ...message, origin: 'https://example.org' });
    listeners.message({ ...message, source: {} });
    listeners.message({ ...message, data: { event: 'form_submit' } });
    listeners.message({ ...message, data: 'null' });
    doc.location.pathname = '/other/';
    listeners.message(message);
    assert.equal(events.length, 0);
    doc.location.pathname = framePath;
    listeners.message(message);
    listeners.message(message);
    assert.equal(events.length, 1);
    assert.equal(events[0].vendor_event, 'dte_vendasta_form_success');
    assert.equal(events[0].name, 'assessment_form_submit');
});

test('staging send guard and chat deduplication still apply', () => {
    const form = widget();
    const { events, layer, mutate, listeners } = page({ hosts: [form], send: false });
    form.shadowRoot.success = {};
    mutate(form.shadowRoot);
    listeners.message({ data: { event: 'inbx_web_chat_start_chat' } });
    listeners.inbx_web_chat_start_chat();
    assert.deepEqual(Array.from(layer, item => item.event), ['assessment_form_submit', 'chat_started']);
    assert.equal(events.length, 0);
});
