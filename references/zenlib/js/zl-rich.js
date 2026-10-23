(function () {
  'use strict';
  var boxes = [];

  function sel() { return window.getSelection ? window.getSelection() : null; }

  function hlOf(node, area) {
    var el = node && node.nodeType === 1 ? node : node && node.parentNode;
    while (el && el !== area) {
      if (el.classList && el.classList.contains('zn-hl')) return el;
      el = el.parentNode;
    }
    return null;
  }

  function hlNum(el) {
    var m = /zn-hl--(\d)/.exec(el.className);
    return m ? +m[1] : 0;
  }

  function isolate(h, p) {
    var b = document.createRange();
    b.setStart(h, 0);
    b.setEndBefore(p);
    if (b.toString()) {
      var pre = h.cloneNode(false);
      pre.appendChild(b.extractContents());
      h.parentNode.insertBefore(pre, h);
    }
    var a = document.createRange();
    a.setStartAfter(p);
    a.setEnd(h, h.childNodes.length);
    if (a.toString()) {
      var post = h.cloneNode(false);
      post.appendChild(a.extractContents());
      h.parentNode.insertBefore(post, h.nextSibling);
    }
  }

  function unwrap(el) {
    var par = el.parentNode;
    while (el.firstChild) par.insertBefore(el.firstChild, el);
    par.removeChild(el);
  }

  function tidy(area) {
    Array.prototype.slice.call(area.querySelectorAll('.zn-hl')).forEach(function (s) {
      if (!s.parentNode) return;
      if (!s.textContent && !s.querySelector('br,img')) { s.parentNode.removeChild(s); return; }
      var nx = s.nextSibling;
      while (nx && nx.nodeType === 1 && nx.className === s.className) {
        while (nx.firstChild) s.appendChild(nx.firstChild);
        var d = nx;
        nx = nx.nextSibling;
        d.parentNode.removeChild(d);
      }
    });
  }

  function applyHl(area, n) {
    var s = sel();
    if (!s || !s.rangeCount) return false;
    var r = s.getRangeAt(0);
    if (r.collapsed || !area.contains(r.commonAncestorContainer)) return false;

    var nodes = [], w = document.createTreeWalker(area, NodeFilter.SHOW_TEXT, null), t;
    while ((t = w.nextNode())) { if (r.intersectsNode(t)) nodes.push(t); }

    var parts = [];
    nodes.forEach(function (node) {
      var from = node === r.startContainer ? r.startOffset : 0;
      var to = node === r.endContainer ? r.endOffset : node.nodeValue.length;
      if (to <= from) return;
      var v = node.nodeValue.slice(from, to);
      var pn = node.parentNode.nodeName;
      if (!/\S/.test(v) && (/\n/.test(v) || pn === 'UL' || pn === 'OL' || node.parentNode === area)) return;
      var mid = node;
      if (to < node.nodeValue.length) node.splitText(to);
      if (from > 0) mid = node.splitText(from);
      parts.push(mid);
    });
    if (!parts.length) return false;

    var same = parts.every(function (p) {
      var h = hlOf(p, area);
      return h && hlNum(h) === n;
    });
    if (same) n = 0;

    parts.forEach(function (p) {
      var h = hlOf(p, area);
      if (h) {
        isolate(h, p);
        if (n) h.className = 'zn-hl zn-hl--' + n; else unwrap(h);
      } else if (n) {
        var sp = document.createElement('span');
        sp.className = 'zn-hl zn-hl--' + n;
        p.parentNode.insertBefore(sp, p);
        sp.appendChild(p);
      }
    });
    tidy(area);

    var first = parts[0], last = parts[parts.length - 1];
    if (first.parentNode && last.parentNode) {
      var nr = document.createRange();
      nr.setStart(first, 0);
      nr.setEnd(last, last.nodeValue.length);
      s.removeAllRanges();
      s.addRange(nr);
    }
    return true;
  }

  function tasksFrom(html) {
    var box = document.createElement('div');
    box.innerHTML = html || '';
    var out = [], buf = '';
    function flush() {
      var t = buf.replace(/\s+/g, ' ').trim();
      if (t) out.push(t);
      buf = '';
    }
    function walk(n) {
      Array.prototype.forEach.call(n.childNodes, function (c) {
        if (c.nodeType === 3) { buf += c.nodeValue; return; }
        if (c.nodeType !== 1) return;
        var tag = c.nodeName;
        if (tag === 'BR') { flush(); return; }
        if (tag === 'UL' || tag === 'OL' || tag === 'LI' || /^(P|DIV|H[1-6]|BLOCKQUOTE)$/.test(tag)) {
          flush(); walk(c); flush(); return;
        }
        buf += c.textContent;
      });
    }
    walk(box);
    flush();
    return out;
  }

  function refresh(b) {
    var s = sel();
    var on = !!(s && s.anchorNode && b.area.contains(s.anchorNode));
    b.cmds.forEach(function (btn) {
      var v = false;
      if (on) { try { v = document.queryCommandState(btn.getAttribute('data-cmd')); } catch (e) {} }
      btn.classList.toggle('is-active', v);
      btn.setAttribute('aria-pressed', String(v));
    });
    var h = on ? hlOf(s.anchorNode, b.area) : null, n = h ? hlNum(h) : 0;
    if (b.open) b.open.classList.toggle('is-active', n > 0);
    b.hls.forEach(function (x) {
      x.setAttribute('aria-pressed', String(n > 0 && +x.getAttribute('data-hl') === n));
    });
  }

  function setMenu(b, show) {
    if (!b.menu) return;
    b.menu.hidden = !show;
    b.open.setAttribute('aria-expanded', String(show));
    if (show) {
      b.menu.classList.remove('is-right');
      if (b.menu.getBoundingClientRect().right > window.innerWidth - 8) b.menu.classList.add('is-right');
    }
  }

  function bind(box, onChange) {
    if (!box || box.__zlRich) return;
    box.__zlRich = true;
    var bar = box.querySelector('.zn-rich__bar'), area = box.querySelector('.zn-rich__area');
    if (!bar || !area) return;
    var b = {
      box: box, area: area,
      cmds: Array.prototype.slice.call(bar.querySelectorAll('[data-cmd]')),
      hls: Array.prototype.slice.call(bar.querySelectorAll('[data-hl]')),
      open: bar.querySelector('[data-hl-open]'),
      menu: bar.querySelector('.zn-hl-menu')
    };
    boxes.push(b);
    var fire = function () { if (onChange) onChange(); };

    bar.addEventListener('mousedown', function (e) { if (e.target.closest('button')) e.preventDefault(); });
    bar.addEventListener('click', function (e) {
      var btn = e.target.closest('button');
      if (!btn) return;
      if (btn.hasAttribute('data-cmd')) {
        area.focus();
        document.execCommand(btn.getAttribute('data-cmd'), false, null);
        fire(); refresh(b);
      } else if (btn === b.open) {
        setMenu(b, b.menu.hidden);
      } else if (btn.hasAttribute('data-hl')) {
        area.focus();
        if (applyHl(area, +btn.getAttribute('data-hl'))) fire();
        setMenu(b, false);
        refresh(b);
      }
    });
    box.addEventListener('keydown', function (e) { if (e.key === 'Escape' && b.menu && !b.menu.hidden) { setMenu(b, false); b.open.focus(); } });
    area.addEventListener('input', fire);
    area.addEventListener('paste', function (e) {
      e.preventDefault();
      document.execCommand('insertText', false, (e.clipboardData || window.clipboardData).getData('text/plain'));
    });
  }

  document.addEventListener('selectionchange', function () { boxes.forEach(refresh); });
  document.addEventListener('pointerdown', function (e) {
    boxes.forEach(function (b) {
      if (b.menu && !b.menu.hidden && !b.menu.parentNode.contains(e.target)) setMenu(b, false);
    });
  });

  window.ZLRich = { bind: bind, tasks: tasksFrom };
})();
