'use strict';
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
class Element {
	constructor() { this.listeners = {}; this.disabled = false; this.hidden = false; this.value = ''; this.textContent = ''; this.attrs = {}; this.children = []; this.dataset = {}; }
	addEventListener(name, fn) { (this.listeners[name] ||= []).push(fn); }
	dispatchEvent(event) { (this.listeners[event.type] || []).forEach(fn => fn(event)); }
	emit(type, detail = {}) { this.dispatchEvent({ type, detail }); }
	click() { if (!this.disabled) this.emit('click'); }
	setAttribute(k, v) { this.attrs[k] = v; }
	getAttribute(k) { return this.attrs[k]; }
	replaceChildren() { this.children = []; }
	appendChild(e) { this.children.push(e); }
	focus() {}
	scrollIntoView() {}
	getBoundingClientRect() { return { width: 340, height: 340, left: 0, top: 0 }; }
	showModal() { this.open = true; }
	close() { this.open = false; this.emit('close'); }
	setPointerCapture(id) { this.pointerId = id; }
}
async function run(permissionRequired) {
	const names = ['[data-sp-work]', '[data-sp-past]', '[data-sp-status]', '[data-sp-past-body]', '[data-sp-past-title]', '[data-sp-close]', '[data-sp-again]', '[data-act="shake"]', '[data-act="motion"]', '[data-gj-note]', '[data-gj-finish]', '.gj-canvas', '.gj-stage', '.gj-phrase', '[data-gj-fullscreen]', '[data-gj-expand]', '[data-gj-slot]', '[data-gj-fullscreen-stage]', '[data-gj-collapse]', '[data-gj-fullscreen-shake]'];
	const nodes = Object.fromEntries(names.map(k => [k, new Element()]));
	nodes['[data-sp-past]'].hidden = true;
	const root = new Element(); root.dataset.exw = 'glitter-jar'; root.querySelector = s => nodes[s] || null;
	const sounds = ['white', 'rain'].map(name => { const e = new Element(); e.dataset.ambient = name; return e; });
	root.querySelectorAll = () => sounds;
	let draws = 0, clock = 0, saved = [], auth = true, activeSound = false, permissions = 0;
	const canvasContext = { setTransform() {}, clearRect() { draws++; }, beginPath() {}, arc(x, y, r) { assert.ok(Number.isFinite(x + y + r)); }, fill() {}, stroke() {} };
	nodes['.gj-canvas'].getContext = () => canvasContext;
	const document = new Element(); document.documentElement = { style: { overflow: 'auto' } }; document.hidden = false; document.createElement = () => new Element();
	const window = new Element(); window.devicePixelRatio = 2; window.DeviceMotionEvent = permissionRequired ? { requestPermission: () => { permissions++; return Promise.resolve('granted'); } } : {};
	const queue = [], flush = async () => { for (let i = 0; i < 10; i++) await Promise.resolve(); };
	const EXW = { init: (_, fn) => fn(root), vibrate() {}, sessionId: () => 'uuid', ambient: { stop: () => { activeSound = false; }, toggle: kind => { activeSound = activeSound === kind ? false : kind; return activeSound; } }, history: () => ({
		refresh: () => { root.emit('exw:history-auth', { auth }); return Promise.resolve(); },
		save: (data, sid) => { saved.push(JSON.parse(JSON.stringify(data))); root.emit('exw:history-saved', { sid }); return Promise.resolve({ durable: true }); }
	}) };
	const context = { EXW, document, window, performance: { now: () => clock }, requestAnimationFrame: fn => queue.push(fn), getComputedStyle: () => ({ getPropertyValue: () => '#47669d' }), CustomEvent: class { constructor(type, args) { this.type = type; this.detail = args?.detail; } }, Date: class extends Date { static now() { return 1791531800000 + clock; } } };
	vm.createContext(context);
	vm.runInContext(fs.readFileSync('inc/ex-widgets/support/session.js', 'utf8'), context);
	vm.runInContext(fs.readFileSync('inc/ex-widgets/glitter-jar/exw-glitter-jar.js', 'utf8'), context);
	function frames(n) { for (let i = 0; i < n; i++) { clock += 50; queue.splice(0).forEach(fn => fn(clock)); } }
	assert.equal(nodes['[data-sp-work]'].disabled, true);
	const initial = draws; frames(10); assert.equal(draws, initial);
	root.emit('exw:history-auth', { auth: true }); frames(40); assert.ok(draws > initial);
	const dialog = nodes['[data-gj-fullscreen]'];
	nodes['[data-gj-note]'].value = 'Черновик';
	nodes['[data-gj-expand]'].click(); assert.equal(dialog.open, true); assert.equal(document.documentElement.style.overflow, 'hidden');
	assert.equal(nodes['[data-gj-fullscreen-stage]'].children.at(-1), nodes['.gj-stage']);
	nodes['[data-gj-collapse]'].click(); assert.equal(dialog.open, false); assert.equal(document.documentElement.style.overflow, 'auto');
	assert.equal(nodes['[data-gj-slot]'].children.at(-1), nodes['.gj-stage']); assert.equal(nodes['[data-gj-note]'].value, 'Черновик');
	nodes['[data-gj-expand]'].click(); dialog.close(); assert.equal(document.documentElement.style.overflow, 'auto');
	if (permissionRequired) { assert.equal(nodes['[data-act="motion"]'].hidden, false); nodes['[data-act="motion"]'].click(); await flush(); assert.equal(permissions, 1); assert.equal(nodes['[data-act="motion"]'].hidden, true); }
	nodes['[data-act="shake"]'].click(); frames(20);
	window.emit('devicemotion', {});
	(window.listeners.devicemotion || []).forEach(fn => fn({ acceleration: { x: 25, y: 0, z: 0 } })); frames(20);
	(window.listeners.devicemotion || []).forEach(fn => fn({ acceleration: { x: 25, y: 0, z: 0 } }));
	sounds[0].click(); assert.equal(activeSound, 'white');
	const canvas = nodes['.gj-canvas'];
	(canvas.listeners.pointerdown || []).forEach(fn => fn({ pointerId: 1 }));
	(canvas.listeners.pointermove || []).forEach(fn => fn({ pointerId: 1, clientX: 130, clientY: 150 }));
	(canvas.listeners.pointermove || []).forEach(fn => fn({ pointerId: 1, clientX: 180, clientY: 190 })); canvas.emit('pointercancel');
	const beforeHidden = draws;
	document.hidden = true; document.emit('visibilitychange'); frames(200); assert.equal(draws, beforeHidden); assert.equal(activeSound, false);
	document.hidden = false; document.emit('visibilitychange'); await flush(); frames(20);
	nodes['[data-gj-note]'].value = '<img src=x onerror=alert(1)>';
	nodes['[data-gj-expand]'].click();
	root.emit('exw:history-open', { id: 4, data: { widget: 'glitter-jar', duration: 61, state: { shakes: 5, note: '<script>x</script>' } } });
	assert.equal(dialog.open, false); assert.equal(document.documentElement.style.overflow, 'auto');
	const beforePast = draws; frames(100); assert.equal(draws, beforePast);
	assert.equal(nodes['[data-sp-past-body]'].children[2].textContent, '<script>x</script>');
	nodes['[data-sp-close]'].click(); frames(20); assert.equal(nodes['[data-gj-note]'].value, '<img src=x onerror=alert(1)>');
	nodes['[data-gj-finish]'].click(); await flush();
	assert.equal(saved.length, 1); assert.equal(saved[0].state.shakes, 3); assert.equal(saved[0].state.note, '<img src=x onerror=alert(1)>');
	assert.ok(saved[0].duration >= 5 && saved[0].duration <= 7); assert.equal(saved[0].widget, 'glitter-jar');
	nodes['[data-gj-finish]'].click(); await flush(); assert.equal(saved.length, 1);
	nodes['[data-sp-again]'].click(); frames(20); assert.equal(nodes['[data-gj-note]'].value, '');
	nodes['[data-gj-note]'].value = 'private'; auth = false; root.emit('exw:history-auth', { auth: false }); frames(20);
	assert.equal(nodes['[data-gj-note]'].value, ''); assert.equal(nodes['[data-sp-work]'].disabled, true); assert.equal(nodes['[data-sp-past-body]'].children.length, 0);
	nodes['[data-gj-finish]'].click(); await flush(); assert.equal(saved.length, 1);
}
(async () => { await run(false); await run(true); console.log('aquarium: motion/permission, pointer input, fullscreen/close/draft preservation, hidden/past time exclusion, immutable save, safe note display, restart and account clearing passed'); })().catch(error => { console.error(error); process.exitCode = 1; });

