'use strict';
const fs = require('node:fs');
const vm = require('node:vm');
const assert = require('node:assert/strict');
const root = 'C:/xampp/htdocs/elimutaifa/tmp/techwaretz-google-passwordless-20261012';
let checks = 0;
const ok = (value, text) => { assert.ok(value, text); checks++; };
const equal = (a, b, text) => { assert.deepEqual(a, b, text); checks++; };
for (const file of ['index.html', 'templates.html', 'pricing.html', 'ai.html', 'request.php', 'account.php', 'privacy.html', 'contact.html']) {
  const html = fs.readFileSync(root + '/' + file, 'utf8');
  const header = html.match(/<header\b[^>]*>[\s\S]*?<\/header>/g);
  equal(header?.length, 1, file + ': one shared header');
  ok(!header[0].includes('<nav') && (header[0].match(/<a\b/g) || []).length === 1, file + ': header only logo and controls');
  ok(header[0].includes('siteMenuToggle') && header[0].includes('aria-expanded="false"'), file + ': accessible mobile toggle');
  const nav = html.match(/<nav class="site-primary-nav"[^>]*>([\s\S]*?)<\/nav>/)?.[1];
  equal([...nav.matchAll(/href="([^"]+)"/g)].map(item => item[1]), ['index.html', 'templates.html', 'contact.html', 'account.php', 'privacy.html'], file + ': requested primary links');
  equal((html.match(/assets\/navigation\.js/g) || []).length, 1, file + ': one shared behavior script');
  equal((html.match(/assets\/navigation\.css/g) || []).length, 1, file + ': one shared stylesheet');
  equal((html.match(/id="siteContent"/g) || []).length, 1, file + ': content skip target');
  const ids = [...html.matchAll(/\bid="([^"]+)"/g)].map(item => item[1]);
  equal(new Set(ids).size, ids.length, file + ': IDs remain unique');
  const expected = file === 'account.php' ? ['accountLanguage', 'accountTheme'] : file === 'privacy.html' ? ['privacyLanguage', 'privacyTheme'] : file === 'contact.html' ? ['contactLanguage', 'contactTheme'] : ['language', 'theme'];
  ok(expected.every(id => ids.includes(id)), file + ': preference IDs preserved');
}
const css = fs.readFileSync(root + '/assets/navigation.css', 'utf8');
ok(/\.site-layout>\.site-header\{position:static/.test(css), 'Header stays in normal flow');
ok(!/site-header[^}]*position:(sticky|fixed)/.test(css), 'Header has no sticky or fixed rule');
const contact = fs.readFileSync(root + '/contact.html', 'utf8');
ok(contact.includes('mailto:saidmnuby@elimutaifa.co.tz') && !contact.includes('saidmnuby@gmail.com'), 'Contact uses approved public email');

let activeElement = null;
function element(name) {
  const events = new Map(), classes = new Set();
  return { name, tagName: 'DIV', dataset: {}, textContent: '', value: '', hidden: false, inert: false, options: [], attributes: {}, children: [],
    classList: { add(value) { classes.add(value); }, contains(value) { return classes.has(value); }, toggle(value, enabled) { if (enabled) classes.add(value); else classes.delete(value); } },
    setAttribute(key, value) { this.attributes[key] = value; }, removeAttribute(key) { delete this.attributes[key]; },
    addEventListener(key, handler) { const items = events.get(key) || []; items.push(handler); events.set(key, items); },
    dispatchEvent(event) { event.target ||= this; for (const handler of events.get(event.type) || []) handler(event); if (this['on' + event.type]) this['on' + event.type](event); },
    focus() { activeElement = this; }, getClientRects() { return [1]; }, contains(item) { return this.children.includes(item); }
  };
}
const sidebar = element('sidebar'), toggle = element('toggle'), close = element('close'), overlay = element('overlay');
const language = element('language'), theme = element('theme'), header = element('header'), main = element('main'), footer = element('footer');
theme.options = ['light', 'system', 'dark'].map(value => ({ value, textContent: value }));
const home = element('home'), templates = element('templates'), contactLink = element('contact');
for (const [node, file] of [[home, 'index.html'], [templates, 'templates.html'], [contactLink, 'contact.html']]) node.href = 'http://localhost/techwaretz/' + file;
sidebar.children = [close, home, templates, contactLink];
sidebar.querySelectorAll = selector => selector === 'a[href]' ? [home, templates, contactLink] : sidebar.children;
const translated = element('translated'); translated.dataset.n = 'home'; translated.textContent = 'Home';
const body = element('body'); body.children = [sidebar, overlay, header, main, footer];
const html = element('html'), documentEvents = new Map(), windowEvents = new Map(), store = new Map();
const mobile = { matches: true, listeners: [], addEventListener(_name, fn) { this.listeners.push(fn); } };
const system = { matches: false, listeners: [], addEventListener(_name, fn) { this.listeners.push(fn); } };
const dom = {
  body, documentElement: html,
  querySelector(selector) { return { '#siteSidebar': sidebar, '#siteMenuToggle': toggle, '#siteSidebarClose': close, '#siteNavOverlay': overlay, '#language, #accountLanguage, #privacyLanguage, #contactLanguage': language, '#theme, #accountTheme, #privacyTheme, #contactTheme': theme }[selector]; },
  querySelectorAll(selector) { return selector === '[data-n]' ? [translated] : []; },
  addEventListener(type, handler) { documentEvents.set(type, handler); },
  get activeElement() { return activeElement; }
};
let existingLanguageHandler = 0;
language.onchange = () => existingLanguageHandler++;
vm.runInNewContext(fs.readFileSync(root + '/assets/navigation.js', 'utf8'), {
  document: dom, window: { addEventListener(type, handler) { windowEvents.set(type, handler); } },
  matchMedia(query) { return query.includes('980px') ? mobile : system; },
  localStorage: { getItem(key) { return store.get(key) ?? null; }, setItem(key, value) { store.set(key, value); } },
  URL, location: { href: 'http://localhost/techwaretz/', pathname: '/techwaretz/' },
  Event: class { constructor(type, options = {}) { this.type = type; Object.assign(this, options); } }
});
ok(sidebar.inert && sidebar.attributes['aria-hidden'] === 'true' && overlay.hidden, 'Mobile drawer starts inaccessible and closed');
equal(home.attributes['aria-current'], 'page', 'Directory Home URL gets active state');
toggle.dispatchEvent({ type: 'click' });
ok(!sidebar.inert && !overlay.hidden && toggle.attributes['aria-expanded'] === 'true', 'Toggle opens mobile drawer');
equal(sidebar.attributes['aria-modal'], 'true', 'Drawer is announced as modal');
ok(header.inert && main.inert && footer.inert, 'Background cannot receive focus while drawer open');
equal(activeElement, close, 'Opening focuses close control');
let prevented = false;
activeElement = contactLink;
documentEvents.get('keydown')({ key: 'Tab', shiftKey: false, preventDefault() { prevented = true; } });
ok(prevented && activeElement === close, 'Forward Tab wraps within drawer');
prevented = false;
documentEvents.get('keydown')({ key: 'Tab', shiftKey: true, preventDefault() { prevented = true; } });
ok(prevented && activeElement === contactLink, 'Reverse Tab wraps within drawer');
documentEvents.get('keydown')({ key: 'Escape', preventDefault() {} });
ok(sidebar.inert && overlay.hidden && toggle.attributes['aria-expanded'] === 'false', 'Escape closes drawer');
ok(!header.inert && !main.inert && !footer.inert && activeElement === toggle, 'Closing restores background and toggle focus');
toggle.dispatchEvent({ type: 'click' }); overlay.dispatchEvent({ type: 'click' });
ok(sidebar.inert && activeElement === toggle, 'Overlay closes and restores focus');
toggle.dispatchEvent({ type: 'click' }); sidebar.dispatchEvent({ type: 'click', target: { closest() { return home; } } });
ok(sidebar.inert && overlay.hidden, 'Choosing a sidebar link closes drawer');
language.value = 'sw'; language.dispatchEvent({ type: 'change' });
equal(translated.textContent, 'Nyumbani', 'Sidebar updates to Kiswahili');
equal(theme.options[0].textContent, 'Mwanga', 'Header appearance options are translated');
equal(store.get('tw-language'), 'sw', 'Language preference is shared');
equal(existingLanguageHandler, 1, 'Existing page preference handler preserved');
theme.value = 'dark'; theme.dispatchEvent({ type: 'change' });
equal(html.dataset.theme, 'dark', 'Dark appearance applied');
theme.value = 'system'; theme.dispatchEvent({ type: 'change' });
equal(html.dataset.theme, 'light', 'System appearance initially follows OS');
system.matches = true; system.listeners[0]();
equal(html.dataset.theme, 'dark', 'System appearance follows OS changes');
windowEvents.get('storage')({ key: 'tw-language', newValue: 'en' });
equal(translated.textContent, 'Home', 'Cross-tab preferences update navigation');
equal(existingLanguageHandler, 2, 'Cross-tab update also reaches existing page handler');
toggle.dispatchEvent({ type: 'click' }); mobile.matches = false; mobile.listeners[0]();
ok(!sidebar.inert && !sidebar.attributes['aria-hidden'] && overlay.hidden && !main.inert, 'Desktop resize restores normal sidebar and background');
console.log('Shared navigation: ' + checks + ' isolated checks passed; browser visual checks remain separate.');
