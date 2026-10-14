'use strict';
const el = selector => document.querySelector(selector);
let mode = 'login', accountCsrf = '', customer = null, accountLang = 'en', accountTheme = 'light', googleAvailable = false, authBusy = false, googleChecked = false, googleLinkPending = false;
let ordersLoadId = 0, googleConnectedNotice = false;
const originalText = new Map([...document.querySelectorAll('[data-a]')].map(node => [node, node.innerHTML]));
const accountSw = {
  home: 'Nyumbani', newOrder: 'Mradi mpya ↗', themeLight: 'Mwanga', themeSystem: 'Mfumo', themeDark: 'Giza',
  accountEyebrow: 'TECHWARETZ / AKAUNTI YAKO', title: 'Mawazo makubwa.<br><span>Anza hapa.</span>',
  intro: 'Anza safari ya website yako mpya. Hifadhi mahitaji, maombi na maendeleo ya miradi yako pamoja kwenye akaunti yako ya TechwareTz.',
  pathBrief: 'Wazo lako', pathBuild: 'Tunatengeneza', pathLaunch: 'Unazindua',
  benefitBrief: 'Mahitaji yaliyo wazi', benefitBriefNote: 'Tueleze unachohitaji, hatua kwa hatua.', benefitUpdates: 'Fuatilia maendeleo', benefitUpdatesNote: 'Ona hatua ya kila ombi kwenye akaunti yako.', benefitPrivate: 'Sehemu yako binafsi', benefitPrivateNote: 'Ingia kupata taarifa za miradi yako.',
  guestNote: 'Maombi ya zamani yaliyotumwa bila akaunti yanaendelea kufuatiliwa kwa msimbo wake binafsi.',
  signIn: 'Ingia', register: 'Fungua akaunti', googleContinue: 'Endelea na Google', googleChecking: 'Tunakagua upatikanaji wa kuingia na Google…', orGoogle: 'au endelea na Google',
  name: 'Jina lako', email: 'Barua pepe', password: 'Nenosiri', passwordHint: 'Tumia nenosiri la kipekee la byte 12–72. Usitumie nenosiri la email yako.',
  googleLinkHelp: 'Email hii tayari ina akaunti ya TechwareTz. Ingia kwa nenosiri la akaunti hiyo. Chagua hapa chini ili uweze kutumia Google kuingia siku zijazo pia.',
  googleLinkConsent: 'Unganisha Google na akaunti hii iliyopo baada ya mimi kuingia.',
  googleConnected: 'Google imeunganishwa. Unaweza kutumia Google kuingia wakati mwingine.',
  consent: 'Nakubali masharti ya huduma na faragha. Taarifa za oda zinaweza kutumwa kwa TechwareTz kwa email na kuhifadhiwa kwenye Google Sheet yake binafsi.',
  terms: 'Soma masharti ya huduma na faragha ↗', footerTerms: 'Masharti ya huduma na faragha', verificationNote: 'Uthibitisho wa email unahitajika kabla ya oda yako ya kwanza.',
  dashboard: 'MIRADI YAKO', dashboardNote: 'Maombi yako na maendeleo yake ya hivi karibuni, pamoja.', logout: 'Toka',
  verifyTitle: 'Thibitisha email yako', verifyNote: 'Omba msimbo wa tarakimu sita kuthibitisha email kabla ya oda. Unaisha baada ya dakika 10.', sendOtp: 'Tuma / tuma tena msimbo', otpCode: 'Msimbo wa kuthibitisha email', verifyButton: 'Thibitisha email'
};
const messages = {
  serviceUnavailable: ['Account service is unavailable. Please try again.', 'Huduma ya akaunti haipatikani kwa sasa. Jaribu tena.'],
  googleUnavailable: ['Google sign-in is not available yet. You can sign in with email.', 'Kuingia na Google bado hakupatikani. Unaweza kuingia kwa email.'],
  consentRequired: ['Please accept the service and privacy terms before creating an account with Google.', 'Kubali masharti ya huduma na faragha kabla ya kufungua akaunti na Google.'],
  cancelled: ['Google sign-in was cancelled. You can try again or use your email.', 'Kuingia na Google kumefutwa. Unaweza kujaribu tena au kutumia email.'],
  failed: ['Unable to complete Google sign-in. Please try again.', 'Imeshindikana kukamilisha kuingia na Google. Jaribu tena.'],
  account_exists: ['An account already uses this email. Sign in with your password to keep your existing projects safe.', 'Email hii tayari ina akaunti. Ingia kwa nenosiri lako kupata miradi yako iliyopo.'],
  link_expired: ['The Google connection request has expired. Continue with Google again, then sign in with your password.', 'Ombi la kuunganisha Google limeisha muda. Endelea na Google tena, kisha ingia kwa nenosiri lako.'],
  link_conflict: ['Unable to connect this Google account. Your existing account and projects have not changed.', 'Imeshindikana kuunganisha akaunti hii ya Google. Akaunti yako iliyopo na miradi yake haijabadilika.'],
  provider_unavailable: ['Google sign-in is temporarily unavailable. Please use your email or try again later.', 'Kuingia na Google hakupatikani kwa sasa. Tumia email au ujaribu baadaye.'],
  consent_required: ['Please accept the service and privacy terms before creating an account with Google.', 'Kubali masharti ya huduma na faragha kabla ya kufungua akaunti na Google.'],
  signedOutFailed: ['Unable to sign out. Please try again.', 'Imeshindikana kutoka. Jaribu tena.'],
  ordersFailed: ['Unable to load orders. Please sign in again.', 'Imeshindikana kupata oda. Ingia tena.'],
  codeSent: ['Code sent. Check your inbox and Spam.', 'Msimbo umetumwa. Angalia email na Spam.'],
  emailVerified: ['Your email is verified. You can now place an order.', 'Email yako imethibitishwa. Sasa unaweza kutuma oda.']
};
const serverTranslations = {
  'Email or password is incorrect.': 'Email au nenosiri si sahihi.',
  'Too many attempts. Please wait 15 minutes.': 'Majaribio ni mengi. Subiri dakika 15.',
  'Refresh this page and try again.': 'Fungua upya ukurasa huu kisha ujaribu tena.',
  'Email and password required.': 'Email na nenosiri vinahitajika.',
  'Use a valid email and a password of at most 72 bytes.': 'Tumia email sahihi na nenosiri lisilozidi byte 72.',
  'Enter your name, accept the terms and use a password of 12–72 bytes.': 'Weka jina lako, kubali masharti na utumie nenosiri la byte 12–72.',
  'Unable to create an account with these details. Try signing in.': 'Imeshindikana kufungua akaunti kwa taarifa hizi. Jaribu kuingia.',
  'Account service is temporarily unavailable.': 'Huduma ya akaunti haipatikani kwa sasa.',
  'Invalid or expired code. Request a new code after five failed attempts.': 'Msimbo si sahihi au umeisha muda. Omba mpya baada ya majaribio matano yasiyofaulu.',
  'Email delivery is not configured. Please contact TechwareTz.': 'Utumaji wa email haujaunganishwa. Wasiliana na TechwareTz.',
  'Google connection has expired. Continue with Google again.': 'Ombi la kuunganisha Google limeisha muda. Endelea na Google tena.',
  'Google connection could not be completed. Continue with Google again or sign in without connecting.': 'Imeshindikana kuunganisha Google. Endelea na Google tena au ingia bila kuunganisha.',
  'Invalid Google connection choice.': 'Chaguo la kuunganisha Google si sahihi.'
};
function text(key) { return messages[key]?.[accountLang === 'sw' ? 1 : 0] || key; }
function statusMessage(selector, message, kind = 'error', keyed = false) {
  const node = el(selector);
  node.dataset.message = message;
  node.dataset.keyed = keyed ? '1' : '0';
  node.dataset.kind = kind;
  node.textContent = keyed ? text(message) : (accountLang === 'sw' ? serverTranslations[message] || message : message);
  node.hidden = !message;
}
function updateGoogleButton() {
  el('#googleAuthButton').disabled = !googleAvailable || authBusy;
  el('#googleAvailability').hidden = googleAvailable;
  el('#googleAvailability').textContent = googleChecked ? text('googleUnavailable') : (accountLang === 'sw' ? accountSw.googleChecking : originalText.get(el('#googleAvailability')));
}
function setGoogleLinkPending(value) {
  googleLinkPending = value === true;
  el('#authForm').elements.link_google.checked = false;
  updateGoogleLinkPrompt();
}
function updateGoogleLinkPrompt() {
  const visible = googleLinkPending && mode === 'login' && !customer;
  const checkbox = el('#authForm').elements.link_google;
  el('#googleLinkPrompt').hidden = !visible;
  checkbox.disabled = !visible || authBusy;
  if (!visible) checkbox.checked = false;
}
function clearAuthQuery() {
  const url = new URL(location.href);
  url.searchParams.delete('mode');
  url.searchParams.delete('google_error');
  history.replaceState(null, '', url.pathname + url.search + url.hash);
}
function accountRender() {
  document.documentElement.lang = accountLang;
  el('#accountLanguage').value = accountLang;
  el('#accountTheme').value = accountTheme;
  el('#accountTheme').setAttribute('aria-label', accountLang === 'sw' ? 'Muonekano' : 'Appearance');
  for (const [node, value] of originalText) node.innerHTML = accountLang === 'sw' ? accountSw[node.dataset.a] || value : value;
  const registering = mode === 'register';
  el('#authSubmit').textContent = authBusy ? (accountLang === 'sw' ? 'Tafadhali subiri…' : 'Please wait…') : (registering ? (accountLang === 'sw' ? 'Fungua akaunti' : 'Create account') : (accountLang === 'sw' ? 'Ingia' : 'Sign in'));
  el('#formTitle').textContent = registering ? (accountLang === 'sw' ? 'Anza jambo jipya.' : 'Start something new.') : (accountLang === 'sw' ? 'Karibu tena.' : 'Welcome back.');
  el('#formIntro').textContent = registering ? (accountLang === 'sw' ? 'Fungua akaunti kwa ajili ya mradi wako unaofuata.' : 'Create an account for your next project.') : (accountLang === 'sw' ? 'Ingia kuendelea na miradi yako.' : 'Sign in to pick up where you left off.');
  el('#switchPrompt').textContent = registering ? (accountLang === 'sw' ? 'Tayari una akaunti?' : 'Already have an account?') : (accountLang === 'sw' ? 'Mpya TechwareTz?' : 'New to TechwareTz?');
  el('#switchMode').textContent = registering ? (accountLang === 'sw' ? 'Ingia' : 'Sign in') : (accountLang === 'sw' ? 'Fungua akaunti' : 'Create an account');
  el('#authForm').elements.name.placeholder = accountLang === 'sw' ? 'Mf. Amina Said' : 'e.g. Amina Said';
  el('#authForm').elements.password.placeholder = accountLang === 'sw' ? (registering ? 'Tengeneza nenosiri' : 'Weka nenosiri lako') : (registering ? 'Create a password' : 'Enter your password');
  el('#passwordToggle').setAttribute('aria-label', accountLang === 'sw' ? (el('#accountPassword').type === 'password' ? 'Onyesha nenosiri' : 'Ficha nenosiri') : (el('#accountPassword').type === 'password' ? 'Show password' : 'Hide password'));
  for (const selector of ['#authMessage', '#otpMessage']) {
    const node = el(selector);
    if (node.dataset.message) statusMessage(selector, node.dataset.message, node.dataset.kind, node.dataset.keyed === '1');
  }
  updateGoogleButton();
  updateGoogleLinkPrompt();
  el('#googleConnectedMessage').hidden = !customer || !googleConnectedNotice;
  if (customer) el('#welcome').textContent = (accountLang === 'sw' ? 'Karibu, ' : 'Welcome, ') + customer.name;
}
function applyAccountTheme() {
  document.documentElement.dataset.theme = accountTheme === 'system' ? (matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light') : accountTheme;
}
try {
  accountLang = localStorage.getItem('tw-language') === 'sw' ? 'sw' : 'en';
  const savedTheme = localStorage.getItem('tw-theme');
  accountTheme = ['light', 'dark', 'system'].includes(savedTheme) ? savedTheme : 'light';
} catch {}
applyAccountTheme();
el('#accountLanguage').onchange = event => { accountLang = event.target.value; try { localStorage.setItem('tw-language', accountLang); } catch {} accountRender(); if (customer) loadOrders(); };
el('#accountTheme').onchange = event => { accountTheme = event.target.value; try { localStorage.setItem('tw-theme', accountTheme); } catch {} applyAccountTheme(); };
matchMedia('(prefers-color-scheme: dark)').addEventListener('change', () => { if (accountTheme === 'system') applyAccountTheme(); });
function setMode(value, clearMessage = true) {
  mode = value === 'register' ? 'register' : 'login';
  const registering = mode === 'register';
  el('#nameLabel').hidden = !registering;
  el('#consentLabel').hidden = !registering;
  el('#passwordHint').hidden = !registering;
  el('#authForm').elements.name.required = registering;
  el('#authForm').elements.consent.required = registering;
  el('#authForm').elements.password.minLength = registering ? 12 : 1;
  el('#authForm').elements.password.autocomplete = registering ? 'new-password' : 'current-password';
  for (const [id, selected] of [['#loginTab', !registering], ['#registerTab', registering]]) {
    el(id).classList.toggle('active', selected);
    el(id).setAttribute('aria-selected', String(selected));
    el(id).tabIndex = selected ? 0 : -1;
  }
  el('#authPanel').setAttribute('aria-labelledby', registering ? 'registerTab' : 'loginTab');
  if (clearMessage) statusMessage('#authMessage', '');
  accountRender();
}
el('#loginTab').onclick = () => setMode('login');
el('#registerTab').onclick = () => setMode('register');
el('#switchMode').onclick = () => { setMode(mode === 'login' ? 'register' : 'login'); (mode === 'register' ? el('#authForm').elements.name : el('#authForm').elements.email).focus(); };
el('.tabs').addEventListener('keydown', event => { if (['ArrowLeft', 'ArrowRight', 'Home', 'End'].includes(event.key)) { event.preventDefault(); setMode(event.key === 'Home' ? 'login' : event.key === 'End' ? 'register' : mode === 'login' ? 'register' : 'login'); el(mode === 'login' ? '#loginTab' : '#registerTab').focus(); } });
el('#passwordToggle').onclick = () => { const input = el('#accountPassword'); const visible = input.type === 'password'; input.type = visible ? 'text' : 'password'; el('#passwordToggle').setAttribute('aria-pressed', String(visible)); accountRender(); };
function setAuthBusy(value) {
  authBusy = value;
  el('#authSubmit').disabled = value;
  el('#loginTab').disabled = value;
  el('#registerTab').disabled = value;
  el('#switchMode').disabled = value;
  el('#authForm').setAttribute('aria-busy', String(value));
  accountRender();
}
function showCustomer(user) {
  customer = user;
  if (user) { setGoogleLinkPending(false); clearAuthQuery(); }
  el('#verificationView').hidden = !user || user.email_verified;
  el('#authView').hidden = Boolean(user);
  el('#customerView').hidden = !user;
  accountRender();
  if (user) loadOrders();
}
function resumeOrder(user) { if (user?.email_verified && new URLSearchParams(location.search).get('next') === 'order') location.href = 'request.php?resume=1'; }
async function initAccount() {
  try {
    const response = await fetch('auth.php', { cache: 'no-store' });
    const data = await response.json();
    if (!response.ok || typeof data.csrf !== 'string') throw Error();
    accountCsrf = data.csrf;
    googleAvailable = data.google_available === true;
    googleChecked = true;
    setGoogleLinkPending(data.google_link_pending === true);
    showCustomer(data.user);
    const error = data.google_login_error || new URLSearchParams(location.search).get('google_error');
    if (error === 'account_exists' && !data.user) setMode('login', false);
    if (['cancelled', 'failed', 'account_exists', 'link_expired', 'link_conflict', 'provider_unavailable', 'consent_required'].includes(error) && !data.user) statusMessage('#authMessage', error, 'error', true);
    resumeOrder(data.user);
    return true;
  } catch {
    googleAvailable = false;
    googleChecked = true;
    updateGoogleButton();
    statusMessage('#authMessage', 'serviceUnavailable', 'error', true);
    return false;
  }
}
el('#authForm').onsubmit = async event => {
  event.preventDefault();
  if (authBusy) return;
  googleConnectedNotice = false;
  setAuthBusy(true);
  statusMessage('#authMessage', '');
  try {
    if (!accountCsrf && !await initAccount()) return;
    const fields = event.target.elements;
    const linkGoogleRequested = mode === 'login' && googleLinkPending && fields.link_google.checked === true;
    const response = await fetch('auth.php', { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': accountCsrf }, body: JSON.stringify({ action: mode, name: fields.name.value, email: fields.email.value, password: fields.password.value, consent: fields.consent.checked, link_google: linkGoogleRequested }) });
    const data = await response.json();
    if (data.google_link_pending === false) setGoogleLinkPending(false);
    if (!response.ok) {
      const error = Error(data.error || text('serviceUnavailable'));
      if (['link_expired', 'link_conflict'].includes(data.error_code)) error.authCode = data.error_code;
      throw error;
    }
    accountCsrf = data.csrf;
    fields.password.value = '';
    el('#accountPassword').type = 'password';
    el('#passwordToggle').setAttribute('aria-pressed', 'false');
    googleConnectedNotice = linkGoogleRequested && data.google_linked === true;
    showCustomer(data.user);
    resumeOrder(data.user);
  } catch (error) { error.authCode ? statusMessage('#authMessage', error.authCode, 'error', true) : statusMessage('#authMessage', error.message || text('serviceUnavailable')); }
  finally { setAuthBusy(false); }
};
el('#googleAuthButton').onclick = async () => {
  if (authBusy || !googleAvailable) return;
  const consent = el('#authForm').elements.consent;
  if (mode === 'register' && !consent.checked) { statusMessage('#authMessage', 'consentRequired', 'error', true); consent.focus(); consent.reportValidity(); return; }
  setAuthBusy(true);
  statusMessage('#authMessage', '');
  try {
    if (!accountCsrf && !await initAccount()) return;
    const response = await fetch('google-auth.php?action=start', { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': accountCsrf }, body: JSON.stringify({ mode, consent: consent.checked, next: new URLSearchParams(location.search).get('next') === 'order' ? 'order' : '' }) });
    const data = await response.json();
    if (!response.ok) throw Error(data.error || text('failed'));
    const destination = new URL(data.url);
    if (destination.protocol !== 'https:' || destination.hostname !== 'accounts.google.com') throw Error(text('failed'));
    setGoogleLinkPending(false);
    location.assign(destination.href);
  } catch (error) { statusMessage('#authMessage', error.message || text('failed')); }
  finally { setAuthBusy(false); }
};
el('#logout').onclick = async () => {
  el('#logout').disabled = true;
  try {
    const response = await fetch('auth.php', { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': accountCsrf }, body: JSON.stringify({ action: 'logout' }) });
    const data = await response.json();
    if (!response.ok) throw Error();
    accountCsrf = data.csrf;
    ++ordersLoadId;
    googleConnectedNotice = false;
    setGoogleLinkPending(false);
    clearAuthQuery();
    showCustomer(null);
    el('#ordersList').replaceChildren();
    el('#ordersMessage').textContent = '';
    el('#otpForm').reset();
    statusMessage('#otpMessage', '');
    statusMessage('#authMessage', '');
  } catch { el('#ordersMessage').textContent = text('signedOutFailed'); }
  finally { el('#logout').disabled = false; }
};
async function loadOrders() {
  const requestId = ++ordersLoadId;
  try {
    const response = await fetch('orders.php', { cache: 'no-store' });
    const data = await response.json();
    if (!response.ok) throw Error();
    if (requestId !== ordersLoadId || !customer) return;
    el('#ordersList').replaceChildren();
    el('#ordersMessage').textContent = data.orders.length ? '' : (accountLang === 'sw' ? 'Bado hujatuma oda. Anza mradi wako wa kwanza.' : 'No orders yet. Start your first project.');
    const states = { received: ['Received', 'Limepokelewa'], reviewing: ['Under review', 'Linapitiwa'], building: ['Building', 'Linatengenezwa'], approval: ['Awaiting approval', 'Linasubiri uhakiki'], completed: ['Completed', 'Limekamilika'] };
    for (const order of data.orders) {
      const article = document.createElement('article'); article.className = 'order-card';
      const reference = document.createElement('small'); reference.textContent = order.reference;
      const title = document.createElement('h3'); title.textContent = order.siteName || order.style;
      const details = document.createElement('p');
      details.textContent = order.plan + ' · ' + order.style + ' · ' + (states[order.status] || states.received)[accountLang === 'sw' ? 1 : 0] + '\n' + new Intl.DateTimeFormat(accountLang === 'sw' ? 'sw-TZ' : 'en-GB', { dateStyle: 'medium', timeStyle: 'short', timeZone: 'Africa/Dar_es_Salaam' }).format(new Date(order.createdAt));
      article.append(reference, title, details); el('#ordersList').append(article);
    }
  } catch { if (requestId === ordersLoadId && customer) el('#ordersMessage').textContent = text('ordersFailed'); }
}
async function verificationAction(action, code = '') {
  const controls = [...el('#verificationView').querySelectorAll('button')];
  controls.forEach(button => button.disabled = true);
  statusMessage('#otpMessage', '');
  try {
    const response = await fetch('auth.php', { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': accountCsrf }, body: JSON.stringify({ action, code }) });
    const data = await response.json();
    if (!response.ok) throw Error(data.error || text('serviceUnavailable'));
    accountCsrf = data.csrf;
    showCustomer(data.user);
    statusMessage('#otpMessage', data.user.email_verified ? 'emailVerified' : 'codeSent', 'success', true);
    if (data.user.email_verified) el('#otpForm').reset();
    resumeOrder(data.user);
  } catch (error) { statusMessage('#otpMessage', error.message || text('serviceUnavailable')); }
  finally { controls.forEach(button => button.disabled = false); }
}
el('#sendOtp').onclick = () => verificationAction('send_otp');
el('#otpForm').onsubmit = event => { event.preventDefault(); verificationAction('verify_otp', event.target.elements.code.value.trim()); };
const accountQuery = new URLSearchParams(location.search);
setMode(accountQuery.get('mode') === 'register' && accountQuery.get('google_error') !== 'account_exists' ? 'register' : 'login');
initAccount();
