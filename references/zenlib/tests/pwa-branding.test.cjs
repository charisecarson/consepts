const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { execFileSync } = require('node:child_process');
const { JSDOM } = require('jsdom');

const html = process.env.PWA_PROMPT_HTML ? fs.readFileSync(process.env.PWA_PROMPT_HTML, 'utf8') : execFileSync(process.env.PHP_BIN || 'php', [path.join(__dirname, 'pwa-branding.test.php'), '--render'], { encoding: 'utf8' });
const dom = new JSDOM(html, { url: 'https://example.org/', runScripts: 'outside-only' });
const { window } = dom;
window.eval(fs.readFileSync(path.join(__dirname, '../js/zl-pwa.js'), 'utf8'));
const prompt = window.document.querySelector('.zl-pwa-prompt');
let installations = 0;
prompt.addEventListener('click', () => { installations += 1; });
prompt.style.display = 'block';
prompt.querySelector('.zl-pwa-prompt__logo').click();
prompt.querySelector('p').click();
assert.equal(installations, 0, 'Text must not open installation');
prompt.querySelector('.zl-pwa-prompt__install').click();
assert.equal(installations, 1, 'Install button must reach existing plugin handler');
prompt.querySelector('.zl-pwa-prompt__close svg path').dispatchEvent(new window.MouseEvent('click', { bubbles: true }));
assert.equal(installations, 1, 'Close must not open installation');
assert.equal(prompt.style.display, 'none');
assert.match(window.document.cookie, /pwaforwp_prompt_close=/);
dom.window.close();

const empty = new JSDOM('', { url: 'https://example.org/', runScripts: 'outside-only' });
empty.window.eval(fs.readFileSync(path.join(__dirname, '../js/zl-pwa.js'), 'utf8'));
empty.window.close();
console.log('PWA branding: DOM checks passed');
