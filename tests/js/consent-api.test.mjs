import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { test } from 'node:test';
import vm from 'node:vm';

// Objekte aus dem vm-Kontext haben einen anderen Prototyp: per JSON in den Test-Kontext holen
const plain = (value) => JSON.parse(JSON.stringify(value));

const dir = new URL('../../src/Resources/public/cookieconsent/', import.meta.url);

function load(file, cookie = '') {
    const events = [];
    const window = {};
    const document = { cookie, dispatchEvent: (e) => events.push(e) };
    const context = vm.createContext({ window, document, CustomEvent: class { constructor(type, init) { this.type = type; this.detail = init?.detail; } }, console });
    vm.runInContext(readFileSync(new URL(file, dir), 'utf8'), context);
    return { window, events };
}

test('get() is null before a decision', () => {
    const { window } = load('wsc-consent-api.js');
    assert.equal(window.wscConsent.get(), null);
    assert.equal(window.wscConsent.has('analytics'), false);
});

test('publish exposes categories and services, subscribe replays', () => {
    const { window, events } = load('wsc-consent-api.js');
    window.wscConsent.publish(['necessary', 'analytics'], 'first', { ga4: true, walkeros: false });

    const seen = [];
    window.wscConsent.subscribe((s) => seen.push(s));

    assert.equal(seen.length, 1);
    assert.equal(seen[0].reason, 'first');
    assert.deepEqual(plain(seen[0].categories), { necessary: true, comfort: false, analytics: true, marketing: false, socialmedia: false });
    assert.deepEqual(plain(seen[0].services), { ga4: true, walkeros: false });
    assert.equal(events.length, 1);
    assert.equal(events[0].type, 'wsc:consent');
});

test('identical state is not published twice, a service change is', () => {
    const { window, events } = load('wsc-consent-api.js');
    window.wscConsent.publish(['necessary'], 'init', { a: true });
    window.wscConsent.publish(['necessary'], 'change', { a: true });
    assert.equal(events.length, 1);
    window.wscConsent.publish(['necessary'], 'change', { a: false });
    assert.equal(events.length, 2);
});

test('a failing listener does not stop the others', () => {
    const { window } = load('wsc-consent-api.js');
    const calls = [];
    window.wscConsent.subscribe(() => { throw new Error('boom'); });
    window.wscConsent.subscribe((s) => calls.push(s.reason));
    window.wscConsent.publish(['necessary'], 'first', {});
    assert.deepEqual(calls, ['first']);
});

test('consent mode: default first, early replay for returning visitor, no duplicate update', () => {
    const stored = encodeURIComponent(JSON.stringify({ categories: ['necessary', 'analytics'] }));
    const { window } = load('wsc-consent-mode.js', `cc_cookie=${stored}`);
    const calls = window.dataLayer.map((a) => Array.from(a));

    assert.equal(calls[0][1], 'default');
    assert.equal(calls[0][2].analytics_storage, 'denied');
    assert.equal(calls[1][1], 'update');
    assert.equal(calls[1][2].analytics_storage, 'granted');
    assert.equal(calls[1][2].ad_storage, 'denied');

    window.wscApplyGoogleConsent(['necessary', 'analytics']);
    assert.equal(window.dataLayer.length, 2);
});
