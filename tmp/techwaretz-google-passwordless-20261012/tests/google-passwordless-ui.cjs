'use strict';
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');
const assert = require('node:assert/strict');
const root = path.resolve(__dirname, '..');
const html = fs.readFileSync(root + '/account.php', 'utf8');
const code = fs.readFileSync(root + '/assets/account.js', 'utf8');
let checks = 0;
function ok(value, label) { assert.ok(value, label); checks++; }
function equal(a, b, label) { assert.deepEqual(a, b, label); checks++; }
function node(id = '') {
  return { id, innerHTML: '', textContent: '', hidden: false, dataset: {}, disabled: false, value: '', checked: false, type: '',
    classList: { toggle() {} }, attributes: {}, setAttribute(k, v) { this.attributes[k] = v; },
    focus() { this.focused = true; }, addEventListener() {}, replaceChildren() {}, append() {}, reset() { for (const item of Object.values(this.elements || {})) { item.value = ''; item.checked = false; } },
    reportValidity() { return true; }, querySelectorAll() { return []; }
  };
}
function harness(initial, search = '?google_error=account_exists&next=order') {
  const nodes = new Map();
  const translated = [];
  for (const match of html.matchAll(/<([\w-]+)\b([^>]*)>/g)) {
    const id = match[2].match(/\bid="([^"]+)"/)?.[1];
    const key = match[2].match(/\bdata-a="([^"]+)"/)?.[1];
    const item = id ? (nodes.get(id) || node(id)) : node();
    if (id) nodes.set(id, item);
    item.hidden = /\bhidden\b/.test(match[2]);
    if (key) { item.dataset.a = key; item.innerHTML = html.slice(match.index + match[0].length).split('</' + match[1] + '>')[0]; translated.push(item); }
  }
  for (const id of ['name', 'email', 'password', 'consent']) nodes.get('authForm').elements ||= {}, nodes.get('authForm').elements[id] = node(id);
  nodes.get('accountPassword').type = 'password';
  nodes.get('authForm').elements.password = nodes.get('accountPassword');
  for (const id of ['otpForm', 'googleLinkForm']) nodes.get(id).elements = { code: node('code') };
  nodes.get('googleSignupForm').elements = { consent: node('consent') };
  nodes.get('googlePendingView').querySelectorAll = () => ['sendGoogleLinkOtp', 'verifyGoogleLink', 'completeGoogleSignup', 'cancelGooglePending'].map(id => nodes.get(id)).concat(nodes.get('googleLinkForm').elements.code, nodes.get('googleSignupForm').elements.consent);
  nodes.get('verificationView').querySelectorAll = () => [nodes.get('sendOtp')];
  nodes.set('.tabs', node());
  const location = { href: 'http://localhost/techwaretz/account.php' + search, search, assigned: null, assign(url) { this.assigned = url; } };
  const queue = [{ status: 200, data: { csrf: 'fixture-csrf', user: null, google_available: true, google_pending: initial } }];
  const calls = [];
  const context = vm.createContext({
    URL, URLSearchParams, Intl, Date, console,
    document: { documentElement: { dataset: {} }, querySelector(selector) { return nodes.get(selector.startsWith('#') ? selector.slice(1) : selector); }, querySelectorAll() { return translated; }, createElement() { return node(); } },
    localStorage: { getItem() { return null; }, setItem() {} }, matchMedia() { return { matches: false, addEventListener() {} }; },
    location, history: { replaceState(_a, _b, url) { location.href = 'http://localhost' + url; location.search = new URL(location.href).search; } },
    async fetch(url, options = {}) {
      calls.push({ url, ...options });
      if (url === 'orders.php') return { ok: true, json: async () => ({ orders: [] }) };
      const response = queue.shift();
      if (!response) throw new Error('Unexpected network call');
      if (response.throw) throw new Error('Fixture connection failed');
      return { ok: response.status < 400, status: response.status, json: async () => response.data };
    }
  });
  vm.runInContext(code, context, { filename: 'account.js' });
  return { nodes, context, location, calls, queue };
}
const settle = async () => { for (let i = 0; i < 15; i++) await Promise.resolve(); };
const state = (pending, user = null, extra = {}) => ({ csrf: 'fixture-rotated-csrf', user, google_pending: pending, ...extra });
const user = { name: 'Sample User', email_verified: true };
const submit = form => form.onsubmit({ preventDefault() {}, target: form });
(async () => {
  const link = { kind: 'link', email_hint: 's***@example.test' };
  const h = harness(link);
  await settle();
  ok(h.nodes.get('authView').hidden, 'Existing Google completion hides password login');
  ok(!h.nodes.get('googlePendingView').hidden && !h.nodes.get('googleLinkView').hidden, 'Existing Google completion has its own link view');
  ok(h.nodes.get('googleSignupForm').hidden && h.nodes.get('customerView').hidden, 'Link view is distinct from signup and customer');
  equal(h.calls.length, 1, 'No code auto-sent during initial load');
  ok(!h.location.search.includes('google_error'), 'Stale error cleared when completion pending');
  h.queue.push({ status: 200, data: state(link) });
  const send = h.nodes.get('sendGoogleLinkOtp').onclick();
  ok(h.nodes.get('cancelGooglePending').disabled, 'Busy action prevents concurrent cancel');
  await send;
  equal(JSON.parse(h.calls.at(-1).body), { action: 'send_google_link_otp' }, 'Code action sends no password or editable account identifiers');
  ok(h.nodes.get('googlePendingMessage').dataset.kind === 'success', 'Code delivery status shown');
  h.nodes.get('googleLinkForm').elements.code.value = '123456';
  h.queue.push({ status: 422, data: state(link, null, { error_code: 'google_link_code_invalid', error: 'Invalid code' }) });
  await submit(h.nodes.get('googleLinkForm')); await settle();
  ok(!h.nodes.get('googlePendingView').hidden && h.nodes.get('authView').hidden, 'Wrong code stays in passwordless completion');
  ok(h.nodes.get('googlePendingMessage').textContent.includes('incorrect'), 'Wrong-code explanation shown');
  h.nodes.get('accountLanguage').onchange({ target: { value: 'sw' } });
  equal(h.nodes.get('googlePendingTitle').textContent, 'Kamilisha kuunganisha Google', 'Pending title updates to Kiswahili');
  ok(h.nodes.get('googlePendingMessage').textContent.includes('Msimbo'), 'Existing error updates to Kiswahili');
  h.queue.push({ status: 200, data: state(null, user) });
  await submit(h.nodes.get('googleLinkForm')); await settle();
  ok(!h.nodes.get('customerView').hidden && h.nodes.get('googlePendingView').hidden, 'Successful link goes to customer dashboard');
  equal(h.location.href, 'request.php?resume=1', 'Original order intent resumes after verified link');
  equal(JSON.parse(h.calls.findLast(c => c.body)?.body), { action: 'verify_google_link_otp', code: '123456' }, 'Verify action has code and no password');

  const r = harness({ kind: 'register', email_hint: 'n***@example.test' }, '?mode=register&next=order'); await settle();
  ok(r.nodes.get('authView').hidden && !r.nodes.get('googleSignupForm').hidden && r.nodes.get('googleLinkView').hidden, 'New Google user sees consent-only completion');
  equal(r.calls.length, 1, 'New Google completion sends no mail automatically');
  r.nodes.get('googleSignupForm').elements.consent.checked = true;
  r.queue.push({ status: 201, data: state(null, { ...user, email_verified: false }) });
  await submit(r.nodes.get('googleSignupForm')); await settle();
  equal(JSON.parse(r.calls.findLast(c => c.body)?.body), { action: 'complete_google_signup', consent: true }, 'New Google signup requires no password/name/email payload');
  ok(!r.nodes.get('verificationView').hidden, 'New Google account preserves email verification before orders');
  ok(r.location.href.includes('account.php'), 'Unverified account does not resume order early');

  const expired = harness(link); await settle();
  expired.queue.push({ status: 410, data: state(null, null, { error_code: 'google_pending_expired' }) });
  await expired.nodes.get('sendGoogleLinkOtp').onclick();
  ok(expired.nodes.get('googlePendingView').hidden && !expired.nodes.get('authView').hidden, 'Expired Google session returns to fresh sign-in');
  ok(expired.nodes.get('authMessage').textContent.includes('expired'), 'Expiry asks to restart Google');
  ok(!expired.nodes.get('sendGoogleLinkOtp').disabled, 'Controls reset after expired response');

  const cancelled = harness(link); await settle();
  cancelled.queue.push({ status: 200, data: state(null) });
  await cancelled.nodes.get('cancelGooglePending').onclick();
  ok(!cancelled.nodes.get('authView').hidden && cancelled.nodes.get('googlePendingView').hidden, 'Cancel returns to regular authentication');
  equal(JSON.parse(cancelled.calls.at(-1).body), { action: 'cancel_google_pending' }, 'Cancel explicitly clears server pending state');

  const failed = harness(link); await settle();
  failed.queue.push({ throw: true });
  await failed.nodes.get('sendGoogleLinkOtp').onclick();
  ok(!failed.nodes.get('googlePendingView').hidden, 'Network error preserves pending view');
  ok(!failed.nodes.get('sendGoogleLinkOtp').disabled && !failed.nodes.get('cancelGooglePending').disabled, 'Network errors restore controls');

  const race = harness({ kind: 'register', email_hint: 'n***@example.test' }); await settle();
  race.nodes.get('googleSignupForm').elements.consent.checked = true;
  race.queue.push({ status: 200, data: state(link) });
  await submit(race.nodes.get('googleSignupForm')); await settle();
  ok(!race.nodes.get('googleLinkView').hidden && race.nodes.get('googleSignupForm').hidden, 'Concurrent account creation moves to secure OTP link view');

  const normal = harness(null, '?mode=register&google_error=account_exists'); await settle();
  ok(normal.nodes.get('authMessage').textContent.includes('Continue with Google again'), 'Legacy collision guides Google retry');
  normal.queue.push({ status: 200, data: { url: 'https://accounts.google.com/o/oauth2/v2/auth?fixture=1' } });
  await normal.nodes.get('googleAuthButton').onclick();
  equal(normal.calls.length, 1, 'Google signup does not begin before policy consent');
  ok(normal.nodes.get('authMessage').textContent.includes('accept'), 'Google signup explains required consent before OAuth');
  normal.nodes.get('authForm').elements.consent.checked = true;
  await normal.nodes.get('googleAuthButton').onclick();
  equal(normal.location.assigned, 'https://accounts.google.com/o/oauth2/v2/auth?fixture=1', 'Google signup begins after consent without prefilled email/password');
  const login = harness(null, '?mode=login'); await settle();
  ok(login.nodes.get('consentLabel').hidden, 'Login does not ask to accept policy');
  login.queue.push({ status: 200, data: { url: 'https://accounts.google.com/o/oauth2/v2/auth?fixture=2' } });
  await login.nodes.get('googleAuthButton').onclick();
  equal(login.location.assigned, 'https://accounts.google.com/o/oauth2/v2/auth?fixture=2', 'Google login proceeds without policy consent');
  equal(JSON.parse(login.calls.findLast(c => c.body)?.body).consent, false, 'Google login sends no signup consent');
  ok(html.indexOf('id="googleAuthButton"') > html.indexOf('</form>'), 'Google button remains below email form');
  const signupMarkup = html.match(/<form id="googleSignupForm"[\s\S]*?<\/form>/)[0];
  equal((signupMarkup.match(/<input\b/g) || []).length, 1, 'Google signup form contains only consent input');
  ok(!/type="password"/.test(signupMarkup), 'Google signup contains no password field');
  console.log('Google passwordless UI: ' + checks + ' isolated checks passed. No browser, account, email, database or network used.');
})().catch(error => { console.error(error.message); process.exitCode = 1; });
