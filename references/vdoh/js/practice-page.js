(() => {
  'use strict';
  const page = document.querySelector('[data-practice]');
  if (!page) return;
  const id = page.dataset.practice;
  const fav = page.querySelector('[data-static-fav]');
  const hide = page.querySelector('[data-static-hide]');
  const share = page.querySelector('[data-static-share]');
  const status = page.querySelector('[data-static-status]');
  const message = text => { status.hidden = false; status.textContent = text; };
  const read = key => {
    const value = JSON.parse(localStorage.getItem(key) || '[]');
    if (!Array.isArray(value)) throw new Error('invalid list');
    return value.filter(x => typeof x === 'string');
  };
  const sync = () => {
    try {
      const on = read('vdoh-fav').includes(id), hidden = read('vdoh-hidden').includes(id);
      fav.setAttribute('aria-pressed', String(on));
      fav.setAttribute('aria-label', on ? 'Убрать из избранного' : 'Добавить в избранное');
      hide.textContent = hidden ? 'Вернуть в подборки' : 'Не моё — не показывать в подборках';
      fav.disabled = hide.disabled = false;
    } catch (err) { fav.disabled = hide.disabled = true; }
  };
  const toggle = key => {
    try {
      const values = read(key), on = values.includes(id);
      localStorage.setItem(key, JSON.stringify(on ? values.filter(x => x !== id) : [...values, id]));
      sync();
      if (key === 'vdoh-hidden') message(on ? 'Практика снова в подборках.' : 'Больше не покажем её в подборках. Вернуть можно внизу раздела «Практики».');
    } catch (err) { sync(); }
  };
  fav.addEventListener('click', () => toggle('vdoh-fav'));
  hide.addEventListener('click', () => toggle('vdoh-hidden'));
  share.disabled = false;
  share.addEventListener('click', async () => {
    const url = document.querySelector('link[rel="canonical"]').href;
    if (navigator.share) {
      try { await navigator.share({ title: 'Вдох', text: `${page.dataset.title} — практика на «Вдохе».`, url }); } catch (err) {}
      return;
    }
    try { await navigator.clipboard.writeText(url); message('Ссылка скопирована. Её можно вставить в любой мессенджер.'); }
    catch (err) { message('Скопируй ссылку из адресной строки: ' + url); }
  });
  addEventListener('storage', () => { if (document.contains(page)) sync(); });
  sync();
})();
