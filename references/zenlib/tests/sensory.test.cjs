const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');
const base = path.resolve(__dirname, '..');
class Element {
	constructor(dataset = {}) {
		this.dataset = dataset; this.listeners = {}; this.hidden = false; this.disabled = false; this.textContent = ''; this.children = []; this.attributes = {};
		this.classList = { toggle() {}, add() {}, remove() {} }; this.style = { setProperty() {} };
	}
	addEventListener(type, fn) { (this.listeners[type] ||= []).push(fn); }
	dispatchEvent(event) { for (const fn of this.listeners[event.type] || []) fn(event); }
	click() { if (!this.disabled) this.dispatchEvent({ type: 'click', target: this }); }
	focus() {}
	setAttribute(k, v) { this.attributes[k] = v; }
	set innerHTML(value) { this.children = Array.from(value.matchAll(/<i>/g), () => new Element()); }
}
function setup(widget) {
	const root = new Element(), nodes = new Map(), groups = new Map(), records = [], audio = { starts: 0, stops: 0, filters: [], gains: [] };
	const q = selector => { if (!nodes.has(selector)) nodes.set(selector, new Element()); return nodes.get(selector); };
	root.querySelector = q; root.querySelectorAll = selector => groups.get(selector) || [];
	for (const [selector, field, values] of [
		['[data-relief]', 'relief', ['yes', 'some', 'no', 'skip']],
		['[data-gr-mode]', 'grMode', ['senses', 'return']],
		['[data-cc-noise]', 'ccNoise', ['white', 'pink', 'brown', 'rain']],
		['[data-cc-minutes]', 'ccMinutes', ['10', '20', '30']]
	]) groups.set(selector, values.map(v => new Element({ [field]: v })));
	let now = 0, raf = null, sequence = 0, fail = false;
	const timers = new Map(), document = new Element(), window = new Element();
	document.hidden = false;
	class AudioContext {
		constructor() { this.sampleRate = 20; this.currentTime = 0; this.destination = {}; }
		resume() { return Promise.resolve(); }
		createBuffer(n, length) { return { getChannelData: () => new Float32Array(length) }; }
		createBufferSource() { return { connect() {}, disconnect() {}, start() { audio.starts++; }, stop() { audio.stops++; } }; }
		createGain() { const values = []; audio.gains.push(values); return { connect() {}, disconnect() {}, gain: { value: 0, linearRampToValueAtTime(v) { values.push(v); }, setTargetAtTime(v) { values.push(v); } } }; }
		createBiquadFilter() { const filter = { frequency: {}, connect() {}, disconnect() {} }; audio.filters.push(filter); return filter; }
	}
	window.AudioContext = AudioContext;
	const context = { window, document, navigator: {}, console, Promise, Float32Array, Math, Number, String, Array, JSON, Date: { now: () => 1791388800000 + now }, performance: { now: () => now },
		requestAnimationFrame: fn => { raf = fn; },
		setTimeout: (fn, delay) => { const id = ++sequence; timers.set(id, { fn, at: now + delay }); return id; },
		clearTimeout: id => timers.delete(id),
		EXW: { init: (slug, fn) => { assert.equal(slug, widget); fn(root); }, vibrate() {}, sessionId: () => 'sid-' + ++sequence,
			history: () => ({ save: (data, sid) => { records.push({ data: JSON.parse(JSON.stringify(data)), sid }); return fail ? Promise.reject(Error('auth')) : Promise.resolve({ durable: true }); } }) }
	};
	vm.createContext(context);
	for (const file of ['sensory/session.js', widget + '/exw-' + widget + '.js']) vm.runInContext(fs.readFileSync(path.join(base, 'inc/ex-widgets', file), 'utf8'), context);
	function tick(seconds) {
		for (let i = 0; i < Math.round(seconds * 10); i++) {
			now += 100; const fn = raf; raf = null; fn(now);
			for (const [id, timer] of timers) if (timer.at <= now) { timers.delete(id); timer.fn(); }
		}
	}
	const choice = (selector, value) => { const el = groups.get(selector).find(el => Object.values(el.dataset).includes(value)); assert.ok(el); el.click(); };
	return { root, q, choice, tick, records, audio, window, document, fail: v => { fail = v; }, hidden: value => { document.hidden = value; document.dispatchEvent({ type: 'visibilitychange' }); } };
}
const flush = async () => { for (let i = 0; i < 8; i++) await Promise.resolve(); };
(async () => {
	let x = setup('grounding');
	x.choice('[data-gr-mode]', 'senses');
	assert.equal(x.q('.gr-num').textContent, 5);
	x.q('[data-gr-tap]').click(); assert.equal(x.q('.gr-num').textContent, 4);
	for (let i = 0; i < 4; i++) x.q('[data-gr-mark]').click();
	assert.equal(x.q('.gr-num').textContent, 0);
	x.q('[data-gr-tap]').click(); x.tick(.8);
	assert.equal(x.q('.gr-num').textContent, 4);
	x.q('[data-gr-skip]').click(); assert.equal(x.q('.gr-num').textContent, 3);
	x.tick(2); x.q('[data-gr-end]').click();
	x.choice('[data-relief]', 'some'); x.fail(true); x.q('[data-sensory-save]').click(); await flush();
	assert.equal(x.records.length, 1);
	const sid = x.records[0].sid;
	x.fail(false); x.q('[data-sensory-save]').click(); await flush();
	assert.equal(x.records[1].sid, sid); assert.equal(x.records[1].data.relief, 'some');
	x.q('[data-sensory-save]').click(); assert.equal(x.records.length, 2);
	x.root.dispatchEvent({ type: 'exw:history-open', detail: { data: x.records[1].data } });
	assert.equal(x.q('[data-sensory-past]').hidden, false);
	assert.equal(x.records.length, 2);
	console.log('PASS circle and button count, transition lock, skip, retry UUID and history read');
	x = setup('grounding'); x.choice('[data-gr-mode]', 'return');
	x.tick(10); x.q('[data-gr-pause]').click(); x.tick(15);
	assert.equal(x.q('.gr-title').textContent, 'Почувствуй стопы');
	x.q('[data-gr-pause]').click(); x.tick(10.1);
	assert.equal(x.q('.gr-title').textContent, 'Согрей ладони');
	x.hidden(true); x.tick(40); x.hidden(false); x.tick(30);
	assert.equal(x.q('.gr-title').textContent, 'Согрей ладони');
	x.q('[data-gr-pause]').click(); x.tick(110);
	assert.equal(x.q('[data-gr-run]').hidden, true);
	x.choice('[data-relief]', 'yes'); x.q('[data-sensory-save]').click(); await flush();
	assert.equal(x.records[0].data.mode, 'return'); assert.ok(x.records[0].data.duration >= 130 && x.records[0].data.duration <= 131, JSON.stringify(x.records[0].data));
	console.log('PASS timed return: all six durations, manual pause and hidden-tab pause excluded');
	x = setup('cocoon'); x.q('[data-cc-ready]').click();
	assert.equal(x.audio.starts, 0); x.choice('[data-cc-minutes]', '10'); x.q('[data-cc-play]').click(); await flush();
	assert.equal(x.audio.starts, 1); x.tick(539);
	assert.ok(x.audio.gains[0].at(-1) >= .49);
	x.tick(31); assert.ok(x.audio.gains[0].at(-1) < .3 && x.audio.gains[0].at(-1) > .2);
	x.hidden(true); const stopped = x.audio.stops; x.tick(40); x.hidden(false);
	assert.equal(x.audio.stops, stopped); assert.equal(x.q('[data-cc-play]').textContent, 'Продолжить');
	x.q('[data-cc-play]').click(); await flush(); x.tick(31);
	assert.equal(x.q('[data-cc-player]').hidden, true);
	x.choice('[data-relief]', 'skip'); x.q('[data-sensory-save]').click(); await flush();
	assert.equal(x.records[0].data.duration, 600); assert.equal(x.records[0].data.mode, 'pink');
	console.log('PASS cocoon audio start, fade in final minute, visibility pause, finish and active duration');
	for (const kind of ['white', 'pink', 'brown', 'rain']) {
		x = setup('cocoon'); x.q('[data-cc-ready]').click(); x.choice('[data-cc-noise]', kind); x.q('[data-cc-play]').click(); await flush(); x.tick(2);
		x.q('[data-cc-volume]').dispatchEvent({ type: 'input', target: { value: '20' } });
		assert.equal(x.audio.gains.at(-1).at(-1), .2);
		x.q('[data-cc-end]').click();
		assert.equal(x.audio.stops, 1);
		if (kind === 'rain') assert.deepEqual(x.audio.filters.map(f => f.type), ['highpass', 'lowpass']);
	}
	console.log('PASS all four sounds, volume and audio cleanup');
	x = setup('cocoon'); x.q('[data-cc-ready]').click(); x.q('[data-cc-play]').click(); x.hidden(true); await flush();
	assert.equal(x.audio.starts, 0);
	console.log('PASS pending audio resume cannot start after page is hidden');
})().catch(error => { console.error(error); process.exitCode = 1; });
