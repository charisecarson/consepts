/* ZenLib: фоновые звуки дыхания.
   Если для звука задан файл (ZL_SOUNDS), играет файл по кругу. Иначе звук синтезируется Web Audio API.
   ambient(key) → { setBreath(0..1), stop() } */
window.ZLAudio = (function () {
  'use strict';
  var AC = window.AudioContext || window.webkitAudioContext;
  var ctx = null, out = null, brown = null, white = null;
  var FILES = window.ZL_SOUNDS || {};

  function ensure() {
    if (!AC) return null;
    if (!ctx) {
      try { ctx = new AC(); } catch (e) { return null; }
      out = ctx.createDynamicsCompressor();
      out.threshold.value = -20; out.knee.value = 18; out.ratio.value = 4;
      out.connect(ctx.destination);
    }
    if (ctx.state === 'suspended') ctx.resume().catch(function () {});
    return ctx;
  }
  function brownNoise() {
    if (brown) return brown;
    var len = ctx.sampleRate * 4, last = 0;
    brown = ctx.createBuffer(1, len, ctx.sampleRate);
    var d = brown.getChannelData(0);
    for (var i = 0; i < len; i++) { last = (last + 0.02 * (Math.random() * 2 - 1)) / 1.02; d[i] = last * 3.5; }
    return brown;
  }
  function whiteNoise() {
    if (white) return white;
    var len = ctx.sampleRate * 3;
    white = ctx.createBuffer(1, len, ctx.sampleRate);
    var d = white.getChannelData(0);
    for (var i = 0; i < len; i++) d[i] = Math.random() * 2 - 1;
    return white;
  }
  function panner(p) {
    if (ctx.createStereoPanner) { var n = ctx.createStereoPanner(); n.pan.value = p; return n; }
    return ctx.createGain();
  }
  function envelope(g, t, peak, attack, dur) {
    g.gain.setValueAtTime(0.0001, t);
    g.gain.exponentialRampToValueAtTime(peak, t + attack);
    g.gain.exponentialRampToValueAtTime(0.0001, t + dur);
  }
  function bus(level, fade) {
    var b = ctx.createGain();
    b.gain.value = 0; b.connect(out);
    b.gain.linearRampToValueAtTime(level, ctx.currentTime + fade);
    return b;
  }
  function closeBus(b, sources, extra) {
    var t = ctx.currentTime;
    b.gain.cancelScheduledValues(t);
    b.gain.setValueAtTime(b.gain.value, t);
    b.gain.linearRampToValueAtTime(0, t + 0.8);
    setTimeout(function () {
      sources.forEach(function (s) { try { s.stop(); } catch (e) {} });
      if (extra) extra();
      b.disconnect();
    }, 950);
  }
  function loopNoise(buf, node) {
    var n = ctx.createBufferSource();
    n.buffer = buf; n.loop = true; n.connect(node); n.start();
    return n;
  }

  /* Птицы: ветер и короткие трели */
  function birds(level) {
    var b = bus(level || 0.8, 1.5), src = [];
    var lp = ctx.createBiquadFilter(); lp.type = 'lowpass'; lp.frequency.value = 850;
    var wind = ctx.createGain(); wind.gain.value = 0.05;
    src.push(loopNoise(brownNoise(), lp)); lp.connect(wind); wind.connect(b);
    var alive = true, timer = null;
    function chirp() {
      if (!alive) return;
      var t = ctx.currentTime + 0.02, base = 2500 + Math.random() * 2300, notes = 2 + Math.floor(Math.random() * 4);
      var g0 = ctx.createGain(), p = panner((Math.random() * 2 - 1) * 0.8);
      g0.gain.value = 0.035 + Math.random() * 0.05; g0.connect(p); p.connect(b);
      var st = t;
      for (var i = 0; i < notes; i++) {
        var d = 0.05 + Math.random() * 0.07, f1 = base * (0.9 + Math.random() * 0.25), f2 = f1 * (Math.random() < 0.5 ? 1.35 : 0.72);
        var o = ctx.createOscillator(), g = ctx.createGain();
        o.type = 'sine'; o.frequency.setValueAtTime(f1, st); o.frequency.exponentialRampToValueAtTime(f2, st + d);
        envelope(g, st, 1, 0.01, d); o.connect(g); g.connect(g0); o.start(st); o.stop(st + d + 0.02);
        st += d + 0.03 + Math.random() * 0.06;
      }
      timer = setTimeout(chirp, 700 + Math.random() * 2600);
    }
    timer = setTimeout(chirp, 500);
    return {
      setBreath: function (l) { wind.gain.setTargetAtTime(0.03 + l * 0.08, ctx.currentTime, 0.3); lp.frequency.setTargetAtTime(650 + l * 500, ctx.currentTime, 0.3); },
      stop: function () { alive = false; clearTimeout(timer); closeBus(b, src); }
    };
  }

  /* Релакс: тёплый аккорд и шум, который следует за дыханием */
  function relax() {
    var b = bus(0.8, 2), src = [];
    var lp = ctx.createBiquadFilter(); lp.type = 'lowpass'; lp.frequency.value = 600; lp.Q.value = 0.4; lp.connect(b);
    [110, 164.81, 220, 277.18, 329.63].forEach(function (f, i) {
      var o = ctx.createOscillator(), g = ctx.createGain();
      o.type = i % 2 ? 'sine' : 'triangle'; o.frequency.value = f; o.detune.value = (Math.random() - 0.5) * 10;
      g.gain.value = 0.06 / (1 + i * 0.4); o.connect(g); g.connect(lp); o.start();
      var lfo = ctx.createOscillator(), lg = ctx.createGain();
      lfo.frequency.value = 0.04 + Math.random() * 0.08; lg.gain.value = 0.022 / (1 + i * 0.4);
      lfo.connect(lg); lg.connect(g.gain); lfo.start();
      src.push(o, lfo);
    });
    var bp = ctx.createBiquadFilter(); bp.type = 'bandpass'; bp.frequency.value = 500; bp.Q.value = 0.7;
    var ng = ctx.createGain(); ng.gain.value = 0.04;
    src.push(loopNoise(brownNoise(), bp)); bp.connect(ng); ng.connect(b);
    return {
      setBreath: function (l) {
        var t = ctx.currentTime;
        lp.frequency.setTargetAtTime(420 + l * 900, t, 0.25);
        bp.frequency.setTargetAtTime(340 + l * 520, t, 0.3);
        ng.gain.setTargetAtTime(0.04 + l * 0.16, t, 0.25);
      },
      stop: function () { closeBus(b, src); }
    };
  }

  /* Дождь: ровный шум и редкие капли */
  function rain() {
    var b = bus(0.7, 2), src = [];
    var hp = ctx.createBiquadFilter(); hp.type = 'highpass'; hp.frequency.value = 900;
    var lp = ctx.createBiquadFilter(); lp.type = 'lowpass'; lp.frequency.value = 7000;
    var g = ctx.createGain(); g.gain.value = 0.09;
    src.push(loopNoise(whiteNoise(), hp)); hp.connect(lp); lp.connect(g); g.connect(b);
    var low = ctx.createBiquadFilter(); low.type = 'lowpass'; low.frequency.value = 400;
    var lg = ctx.createGain(); lg.gain.value = 0.12;
    src.push(loopNoise(brownNoise(), low)); low.connect(lg); lg.connect(b);
    var alive = true, timer = null;
    function drop() {
      if (!alive) return;
      var t = ctx.currentTime + 0.01, o = ctx.createOscillator(), dg = ctx.createGain(), p = panner(Math.random() * 1.6 - 0.8);
      var f = 1800 + Math.random() * 2600;
      o.type = 'sine'; o.frequency.setValueAtTime(f, t); o.frequency.exponentialRampToValueAtTime(f * 0.55, t + 0.05);
      envelope(dg, t, 0.02 + Math.random() * 0.03, 0.003, 0.07);
      o.connect(dg); dg.connect(p); p.connect(b); o.start(t); o.stop(t + 0.1);
      timer = setTimeout(drop, 40 + Math.random() * 260);
    }
    timer = setTimeout(drop, 300);
    return {
      setBreath: function () {},
      stop: function () { alive = false; clearTimeout(timer); closeBus(b, src); }
    };
  }

  /* Лес без файла: птицы и шелест листвы */
  function forest() {
    var bird = birds(0.6), b = bus(0.6, 2), src = [];
    var bp = ctx.createBiquadFilter(); bp.type = 'bandpass'; bp.frequency.value = 1400; bp.Q.value = 0.5;
    var g = ctx.createGain(); g.gain.value = 0.05;
    src.push(loopNoise(whiteNoise(), bp)); bp.connect(g); g.connect(b);
    var lfo = ctx.createOscillator(), lg = ctx.createGain();
    lfo.frequency.value = 0.12; lg.gain.value = 0.035; lfo.connect(lg); lg.connect(g.gain); lfo.start(); src.push(lfo);
    return {
      setBreath: function (l) { bird.setBreath(l); },
      stop: function () { bird.stop(); closeBus(b, src); }
    };
  }

  /* Дыхание: мягкий «воздух», громче на вдохе */
  function breath() {
    var b = bus(0.9, 1), src = [];
    var bp = ctx.createBiquadFilter(); bp.type = 'bandpass'; bp.frequency.value = 700; bp.Q.value = 0.6;
    var lp = ctx.createBiquadFilter(); lp.type = 'lowpass'; lp.frequency.value = 2400;
    var g = ctx.createGain(); g.gain.value = 0.02;
    src.push(loopNoise(whiteNoise(), bp)); bp.connect(lp); lp.connect(g); g.connect(b);
    var last = 0;
    return {
      setBreath: function (l) {
        var t = ctx.currentTime, moving = Math.min(1, Math.abs(l - last) * 60);
        last = l;
        g.gain.setTargetAtTime(0.012 + moving * 0.16, t, 0.2);
        bp.frequency.setTargetAtTime(520 + l * 700, t, 0.3);
      },
      stop: function () { closeBus(b, src); }
    };
  }

  /* Файл по кругу, с плавным появлением и затуханием */
  function file(url) {
    var a = new Audio(url), iv = null;
    a.loop = true; a.volume = 0;
    var p = a.play(); if (p && p.catch) p.catch(function () {});
    function fade(to, ms, done) {
      clearInterval(iv);
      var from = a.volume, t0 = Date.now();
      iv = setInterval(function () {
        var k = Math.min(1, (Date.now() - t0) / ms);
        a.volume = Math.max(0, Math.min(1, from + (to - from) * k));
        if (k >= 1) { clearInterval(iv); if (done) done(); }
      }, 50);
    }
    fade(0.8, 1500);
    return {
      setBreath: function () {},
      stop: function () { fade(0, 800, function () { a.pause(); a.src = ''; }); }
    };
  }

  var SYNTH = { birds: birds, relax: relax, rain: rain, forest: forest, breath: breath };

  function ambient(key) {
    if (FILES[key]) return file(FILES[key]);
    if (!ensure() || !SYNTH[key]) return null;
    return SYNTH[key]();
  }

  return { ensure: ensure, ambient: ambient, ok: !!AC };
})();
