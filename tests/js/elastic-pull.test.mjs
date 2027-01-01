/**
 * Permanent JS regression test for initElasticPull() in resources/js/app.js (K38-A5).
 * Executes with zero external dependencies using Node built-in assert.
 * Covers: ordinary pull/release, immediate reversal before rAF (exact ChatGPT repro),
 * release before first rAF, pointercancel, lostpointercapture, rapid repeat gestures,
 * both horizontal boundaries, and reduced motion.
 */
import assert from 'node:assert/strict';
import fs from 'node:fs';
import vm from 'node:vm';

const APP_JS_PATH = new URL('../../resources/js/app.js', import.meta.url);
const APP_JS = fs.readFileSync(APP_JS_PATH, 'utf8');

function createHarness({ reducedMotion = false, scrollWidth = 500, clientWidth = 300, scrollLeft = 0 } = {}) {
    const elListeners = new Map();
    const rafQueue = [];
    const timers = [];
    let nextId = 1;

    const classSet = new Set();
    const el = {
        dataset: {},
        style: { transform: '' },
        scrollWidth,
        clientWidth,
        scrollLeft,
        classList: {
            add: (c) => classSet.add(c),
            remove: (c) => classSet.delete(c),
            contains: (c) => classSet.has(c),
        },
        addEventListener(type, fn) {
            if (!elListeners.has(type)) elListeners.set(type, []);
            elListeners.get(type).push(fn);
        },
        setPointerCapture() {},
        emit(type, evt = {}) {
            const e = { target: { closest: () => null }, clientX: 0, clientY: 0, pointerId: 1, preventDefault() {}, ...evt };
            for (const fn of (elListeners.get(type) || [])) fn(e);
        },
    };

    const windowObj = {
        __nxtMotionInitialized: false,
        matchMedia: () => ({ matches: reducedMotion }),
        requestAnimationFrame(cb) {
            const id = nextId++;
            rafQueue.push({ id, cb });
            return id;
        },
        cancelAnimationFrame(id) {
            const idx = rafQueue.findIndex((r) => r.id === id);
            if (idx >= 0) rafQueue.splice(idx, 1);
        },
        setTimeout(cb, ms) {
            const id = nextId++;
            timers.push({ id, cb, ms });
            return id;
        },
        clearTimeout(id) {
            const idx = timers.findIndex((t) => t.id === id);
            if (idx >= 0) timers.splice(idx, 1);
        },
        addEventListener() {},
    };

    const docObj = {
        readyState: 'complete',
        querySelectorAll(sel) {
            if (sel === '[data-nxt-elastic-x]') return [el];
            return [];
        },
        getElementById: () => null,
        createElement: () => ({ setAttribute() {}, appendChild() {}, className: '' }),
        body: { appendChild() {} },
        addEventListener() {},
    };

    const ctx = vm.createContext({ window: windowObj, document: docObj, Math, console });
    vm.runInContext(APP_JS, ctx);

    const flushRaf = () => {
        const batch = rafQueue.splice(0, rafQueue.length);
        for (const item of batch) item.cb();
    };
    const flushTimers = () => {
        const batch = timers.splice(0, timers.length);
        for (const item of batch) item.cb();
    };
    return { el, flushRaf, flushTimers };
}

const tests = [
    ['ordinary pull right at start and release resets transform', () => {
        const { el, flushRaf, flushTimers } = createHarness();
        el.emit('pointerdown', { clientX: 100, clientY: 50 });
        el.emit('pointermove', { clientX: 160, clientY: 50 });
        flushRaf();
        assert.equal(el.style.transform, 'translate3d(16.8px, 0, 0)');
        el.emit('pointerup');
        flushRaf();
        flushTimers();
        assert.equal(el.style.transform, '');
    }],
    ['reverse drag BEFORE next rAF resets transform (ChatGPT K38-A5 repro)', () => {
        const { el, flushRaf, flushTimers } = createHarness();
        el.emit('pointerdown', { clientX: 100, clientY: 50 });
        el.emit('pointermove', { clientX: 160, clientY: 50 });
        flushRaf();
        assert.equal(el.style.transform, 'translate3d(16.8px, 0, 0)');
        el.emit('pointermove', { clientX: 90, clientY: 50 });
        el.emit('pointerup');
        flushRaf();
        flushTimers();
        assert.equal(el.style.transform, '', `stale transform remained: ${el.style.transform}`);
    }],
    ['release before first rAF leaves clean transform', () => {
        const { el, flushRaf } = createHarness();
        el.emit('pointerdown', { clientX: 100, clientY: 50 });
        el.emit('pointermove', { clientX: 160, clientY: 50 });
        el.emit('pointerup');
        flushRaf();
        assert.equal(el.style.transform, '');
    }],
    ['pointercancel resets transform', () => {
        const { el, flushRaf } = createHarness();
        el.emit('pointerdown', { clientX: 100, clientY: 50 });
        el.emit('pointermove', { clientX: 160, clientY: 50 });
        flushRaf();
        el.emit('pointercancel');
        flushRaf();
        assert.equal(el.style.transform, '');
    }],
    ['lostpointercapture resets transform', () => {
        const { el, flushRaf } = createHarness();
        el.emit('pointerdown', { clientX: 100, clientY: 50 });
        el.emit('pointermove', { clientX: 160, clientY: 50 });
        flushRaf();
        el.emit('lostpointercapture');
        flushRaf();
        assert.equal(el.style.transform, '');
    }],
    ['right boundary pull left and release resets transform', () => {
        const { el, flushRaf } = createHarness({ scrollWidth: 500, clientWidth: 300, scrollLeft: 200 });
        el.emit('pointerdown', { clientX: 200, clientY: 50 });
        el.emit('pointermove', { clientX: 140, clientY: 50 });
        flushRaf();
        assert.equal(el.style.transform, 'translate3d(-16.8px, 0, 0)');
        el.emit('pointerup');
        flushRaf();
        assert.equal(el.style.transform, '');
    }],
    ['rapid repeated gestures leave clean state', () => {
        const { el, flushRaf, flushTimers } = createHarness();
        for (let i = 0; i < 3; i++) {
            el.emit('pointerdown', { clientX: 100, clientY: 50 });
            el.emit('pointermove', { clientX: 150, clientY: 50 });
            flushRaf();
            el.emit('pointermove', { clientX: 95, clientY: 50 });
            el.emit('pointerup');
            flushRaf();
        }
        flushTimers();
        assert.equal(el.style.transform, '');
    }],
    ['reduced motion skips elastic transform entirely', () => {
        const { el, flushRaf } = createHarness({ reducedMotion: true });
        el.emit('pointerdown', { clientX: 100, clientY: 50 });
        el.emit('pointermove', { clientX: 160, clientY: 50 });
        flushRaf();
        assert.equal(el.style.transform, '');
    }],
];

let failed = 0;
for (const [name, fn] of tests) {
    try {
        fn();
        console.log(`PASS: ${name}`);
    } catch (err) {
        failed++;
        console.error(`FAIL: ${name} -> ${err.message}`);
    }
}
console.log(`TOTAL=${tests.length} PASSED=${tests.length - failed} FAILED=${failed}`);
process.exit(failed === 0 ? 0 : 1);
