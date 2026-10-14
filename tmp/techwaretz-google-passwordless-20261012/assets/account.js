'use strict';
const el = selector => document.querySelector(selector);
let mode = 'login', accountCsrf = '', customer = null, accountLang = 'en', accountTheme = 'light', googleAvailable = false, authBusy = false, googleChecked = false;
let ordersLoadId = 0, googlePending = null, googlePendingBusy = false;
const originalText = new Map([...document.querySelectorAll('[data-a]')].map(node => [node, node.innerHTML]));
const accountSw = {
  home: 'Nyumbani', newOrder: 'Mradi mpya ↗', themeLight: 'Mwanga', themeSystem: 'Mfumo', themeDark: 'Giza',
  accountEyebrow: 'TECHWARETZ / AKAUNTI YAKO', title: 'Mawazo makubwa.<br><span>Anza hapa.</span>',
  intro: 'Anza safari ya website yako mpya. Hifadhi mahitaji, maombi na maendeleo ya miradi yako pamoja kwenye akaunti yako ya TechwareTz.',
  pathBrief: 'Wazo lako', pathBuild: 'Tunatengeneza', pathLaunch: 'Unazindua',
  benefitBrief: 'Mahitaji yaliyo wazi', benefitBriefNote: 'Tueleze unachohitaji, hatua kwa hatua.', benefitUpdates: 'Fuatilia maendeleo', benefitUpdatesNote: 'Ona hatua ya kila ombi kwenye akaunti yako.', benefitPrivate: 'Sehemu yako binafsi', benefitPrivateNote: 'Ingia kupata taarifa za miradi yako.',
  guestNote: 'Maombi ya zamani yaliyotumwa bila akaunti yanaendelea kufuatiliwa kwa msimbo wake binafsi.',
  signIn: 'Ingia', register: 'Fungua akaunti', googleContinue: 'Endelea na Google', googleChecking: 'Tunakagua upatikanaji wa kuingia na Google…', orGoogle: 'au endelea na Google',
  accountLoading: 'Tunafungua akaunti yako…', googleCompletion: 'ENDELEA NA GOOGLE',
  googleLinkNote: 'Kulinda miradi yako iliyopo, thibitisha email hii mara moja kwa msimbo wa tarakimu sita. Baada ya kuunganisha, kuingia na Google hakutakuomba nenosiri la TechwareTz.',
  googleSendCode: 'Tuma / tuma tena msimbo kwa email', googleLinkExpiry: 'Msimbo unaisha baada ya dakika 10. Angalia email na Spam.', googleLinkButton: 'Thibitisha na uendelee na Google',
  googleSignupNote: 'Taarifa zako za Google zitatupatia jina na email. Huhitaji kutengeneza nenosiri la TechwareTz.', googleSignupButton: 'Fungua akaunti na Google', googleCancel: 'Ghairi na urudi sehemu ya kuingia',
  name: 'Jina lako', email: 'Barua pepe', password: 'Nenosiri', passwordHint: 'Tumia nenosiri la kipekee la byte 12–72. Usitumie nenosiri la email yako.',
  consent: 'Nakubali masharti ya huduma na Sera ya Faragha. Taarifa za oda zinaweza kutumwa kwa TechwareTz kwa email na kuhifadhiwa kwenye Google Sheet yake binafsi.',
  terms: 'Soma masharti ya huduma ↗', footerTerms: 'Masharti ya huduma', privacy: 'Sera ya Faragha', verificationNote: 'Uthibitisho wa email unahitajika kabla ya oda yako ya kwanza.',
  dashboard: 'MIRADI YAKO', dashboardNote: 'Maombi yako na maendeleo yake ya hivi karibuni, pamoja.', logout: 'Toka',
  verifyTitle: 'Thibitisha email yako', verifyNote: 'Omba msimbo wa tarakimu sita kuthibitisha email kabla ya oda. Unaisha baada ya dakika 10.', sendOtp: 'Tuma / tuma tena msimbo', otpCode: 'Msimbo wa kuthibitisha email', verifyButton: 'Thibitisha email'
};
const messages = {
  serviceUnavailable: ['Account service is unavailable. Please try again.', 'Huduma ya akaunti haipatikani kwa sasa. Jaribu tena.'],
  googleUnavailable: ['Google sign-in is not available yet. You can sign in with email.', 'Kuingia na Google bado hakupatikani. Unaweza kuingia kwa email.'],
  consentRequired: ['Please accept the service and privacy terms before creating an account with Google.', 'Kubali masharti ya huduma na faragha kabla ya kufungua akaunti na Google.'],
  cancelled: ['Google sign-in was cancelled. You can try again or use your email.', 'Kuingia na Google kumefutwa. Unaweza kujaribu tena au kutumia email.'],
  failed: ['Unable to complete Google sign-in. Please try again.', 'Imeshindikana kukamilisha kuingia na Google. Jaribu tena.'],
  account_exists: ['This email already has a TechwareTz account. Continue with Google again to securely connect it with an email code.', 'Email hii tayari ina akaunti ya TechwareTz. Endelea na Google tena kuiunganisha salama kwa msimbo wa email.'],
  provider_unavailable: ['Google sign-in is temporarily unavailable. Please use your email or try again later.', 'Kuingia na Google hakupatikani kwa sasa. Tumia email au ujaribu baadaye.'],
  consent_required: ['Please accept the service and privacy terms before creating an account with Google.', 'Kubali masharti ya huduma na faragha kabla ya kufungua akaunti na Google.'],
  signup_required: ['No TechwareTz account is connected to this Google account yet. Choose Create account to register.', 'Akaunti hii ya Google bado haina akaunti ya TechwareTz. Chagua Fungua akaunti ili kujisajili.'],
  signedOutFailed: ['Unable to sign out. Please try again.', 'Imeshindikana kutoka. Jaribu tena.'],
  ordersFailed: ['Unable to load orders. Please sign in again.', 'Imeshindikana kupata oda. Ingia tena.'],
  codeSent: ['Code sent. Check your inbox and Spam.', 'Msimbo umetumwa. Angalia email na Spam.'],
  emailVerified: ['Your email is verified. You can now place an order.', 'Email yako imethibitishwa. Sasa unaweza kutuma oda.'],
  googlePendingExpired: ['This Google sign-in session has expired. Continue with Google again.', 'Muda wa hatua hii ya Google umeisha. Endelea na Google tena.'],
  google_pending_expired: ['This Google sign-in session has expired. Continue with Google again.', 'Muda wa hatua hii ya Google umeisha. Endelea na Google tena.'],
  google_link_rate: ['Too many requests. Wait before requesting another code.', 'Maombi ni mengi. Subiri kabla ya kuomba msimbo mwingine.'],
  google_link_send_failed: ['Unable to send the code. Please try again or contact TechwareTz.', 'Imeshindikana kutuma msimbo. Jaribu tena au wasiliana na TechwareTz.'],
  google_link_code_invalid: ['The code is incorrect or has expired. Request another code if needed.', 'Msimbo si sahihi au umeisha muda. Omba mwingine ikihitajika.'],
  google_identity_conflict: ['This Google account cannot be connected. Please contact TechwareTz for help.', 'Akaunti hii ya Google haiwezi kuunganishwa. Wasiliana na TechwareTz kwa msaada.'],
  identity_conflict: ['This Google account is already connected to another TechwareTz account. Please contact TechwareTz for help.', 'Akaunti hii ya Google tayari imeunganishwa na akaunti nyingine ya TechwareTz. Wasiliana na TechwareTz kwa msaada.'],
  googleLinkCodeSent: ['Code sent to your account email. Enter it below to finish connecting Google.', 'Msimbo umetumwa kwenye email ya akaunti yako. Uweke hapa kukamilisha kuunganisha Google.'],
  googleLinkTitle: ['Finish connecting Google', 'Kamilisha kuunganisha Google'],
  googleRegisterTitle: ['Finish your Google signup', 'Kamilisha usajili na Google'],
  googleLinkIntro: ['Your existing TechwareTz account is ready to connect.', 'Akaunti yako ya TechwareTz iliyopo iko tayari kuunganishwa.'],
  googleRegisterIntro: ['One last step: accept the terms to create your account.', 'Hatua ya mwisho: kubali masharti kufungua akaunti yako.']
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
  'Email delivery is not configured. Please contact TechwareTz.': 'Utumaji wa email haujaunganishwa. Wasiliana na TechwareTz.'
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
  for (const selector of ['#authMessage', '#otpMessage', '#googlePendingMessage']) {
    const node = el(selector);
    if (node.dataset.message) statusMessage(selector, node.dataset.message, node.dataset.kind, node.dataset.keyed === '1');
  }
  updateGoogleButton();
  if (googlePending) {
    const linking = googlePending.kind === 'link';
    el('#googlePendingTitle').textContent = text(linking ? 'googleLinkTitle' : 'googleRegisterTitle');
    el('#googlePendingIntro').textContent = text(linking ? 'googleLinkIntro' : 'googleRegisterIntro');
    el('#googlePendingEmail').textContent = googlePending.email_hint;
    el('#googlePendingEmail').hidden = !googlePending.email_hint;
    el('#googleLinkView').hidden = !linking;
    el('#googleSignupForm').hidden = linking;
    const activeButton = el(linking ? '#verifyGoogleLink' : '#completeGoogleSignup');
    if (googlePendingBusy) activeButton.textContent = accountLang === 'sw' ? 'Tafadhali subiri…' : 'Please wait…';
  }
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
function showCustomer(user, pending = null) {
  const previousPending = googlePending?.kind;
  googlePending = !user && pending && ['link', 'register'].includes(pending.kind)
    ? { kind: pending.kind, email_hint: typeof pending.email_hint === 'string' ? pending.email_hint : '' }
    : null;
  customer = user;
  el('#accountLoading').hidden = true;
  el('#verificationView').hidden = !user || user.email_verified;
  el('#authView').hidden = Boolean(user || googlePending);
  el('#googlePendingView').hidden = !googlePending;
  el('#customerView').hidden = !user;
  if (googlePending) {
    el('#authForm').elements.password.value = '';
    el('#accountPassword').type = 'password';
    el('#passwordToggle').setAttribute('aria-pressed', 'false');
    statusMessage('#authMessage', '');
    clearGoogleError();
    if (previousPending !== googlePending.kind) {
      el('#googleLinkForm').reset();
      el('#googleSignupForm').reset();
      statusMessage('#googlePendingMessage', '');
    }
  }
  accountRender();
  if (googlePending && previousPending !== googlePending.kind) el('#googlePendingTitle').focus({ preventScroll: true });
  if (user) loadOrders();
}
function clearGoogleError() {
  const url = new URL(location.href);
  if (url.searchParams.has('google_error')) {
    url.searchParams.delete('google_error');
    history.replaceState(null, '', url.pathname + url.search + url.hash);
  }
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
    showCustomer(data.user, data.google_pending);
    const error = data.google_login_error || new URLSearchParams(location.search).get('google_error');
    if (['cancelled', 'failed', 'account_exists', 'provider_unavailable', 'consent_required', 'identity_conflict', 'signup_required'].includes(error) && !data.user && !googlePending) statusMessage('#authMessage', error, 'error', true);
    resumeOrder(data.user);
    return true;
  } catch {
    googleAvailable = false;
    googleChecked = true;
    showCustomer(null);
    updateGoogleButton();
    statusMessage('#authMessage', 'serviceUnavailable', 'error', true);
    return false;
  }
}
el('#authForm').onsubmit = async event => {
  event.preventDefault();
  if (authBusy) return;
  setAuthBusy(true);
  statusMessage('#authMessage', '');
  try {
    if (!accountCsrf && !await initAccount()) return;
    const fields = event.target.elements;
    const response = await fetch('auth.php', { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': accountCsrf }, body: JSON.stringify({ action: mode, name: fields.name.value, email: fields.email.value, password: fields.password.value, consent: fields.consent.checked }) });
    const data = await response.json();
    if (!response.ok) throw Error(data.error || text('serviceUnavailable'));
    accountCsrf = data.csrf;
    fields.password.value = '';
    el('#accountPassword').type = 'password';
    el('#passwordToggle').setAttribute('aria-pressed', 'false');
    showCustomer(data.user, data.google_pending);
    resumeOrder(data.user);
  } catch (error) { statusMessage('#authMessage', error.message || text('serviceUnavailable')); }
  finally { setAuthBusy(false); }
};
el('#googleAuthButton').onclick = async () => {
  if (authBusy || !googleAvailable) return;
  const consent = el('#authForm').elements.consent;
  if (mode === 'register' && !consent.checked) {
    statusMessage('#authMessage', 'consentRequired', 'error', true);
    consent.focus();
    return;
  }
  setAuthBusy(true);
  statusMessage('#authMessage', '');
  try {
    if (!accountCsrf && !await initAccount()) return;
    const response = await fetch('google-auth.php?action=start', { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': accountCsrf }, body: JSON.stringify({ mode, consent: consent.checked, next: new URLSearchParams(location.search).get('next') === 'order' ? 'order' : '' }) });
    const data = await response.json();
    if (!response.ok) throw Error(data.error || text('failed'));
    const destination = new URL(data.url);
    if (destination.protocol !== 'https:' || destination.hostname !== 'accounts.google.com') throw Error(text('failed'));
    location.assign(destination.href);
  } catch (error) { statusMessage('#authMessage', error.message || text('failed')); }
  finally { setAuthBusy(false); }
};
function setGooglePendingBusy(value) {
  googlePendingBusy = value;
  el('#googlePendingView').setAttribute('aria-busy', String(value));
  for (const control of el('#googlePendingView').querySelectorAll('button, input')) control.disabled = value;
  accountRender();
}
async function googlePendingAction(action, values = {}) {
  if (googlePendingBusy || !googlePending) return;
  setGooglePendingBusy(true);
  statusMessage('#googlePendingMessage', '');
  try {
    const response = await fetch('auth.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': accountCsrf },
      body: JSON.stringify({ action, ...values })
    });
    const data = await response.json();
    if (typeof data.csrf === 'string') accountCsrf = data.csrf;
    if (Object.prototype.hasOwnProperty.call(data, 'google_pending')) showCustomer(data.user, data.google_pending);
    if (!response.ok) {
      const keyed = Object.prototype.hasOwnProperty.call(messages, data.error_code);
      statusMessage(googlePending ? '#googlePendingMessage' : '#authMessage', keyed ? data.error_code : (data.error || text('serviceUnavailable')), 'error', keyed);
      return;
    }
    if (action === 'cancel_google_pending') {
      el('#googleLinkForm').reset();
      el('#googleSignupForm').reset();
      setMode('login');
      clearGoogleError();
      el('#loginTab').focus();
    } else if (action === 'send_google_link_otp' && googlePending) {
      statusMessage('#googlePendingMessage', 'googleLinkCodeSent', 'success', true);
    } else if (customer) {
      el('#googleLinkForm').reset();
      el('#googleSignupForm').reset();
      resumeOrder(customer);
    }
  } catch {
    statusMessage(googlePending ? '#googlePendingMessage' : '#authMessage', 'serviceUnavailable', 'error', true);
  } finally {
    setGooglePendingBusy(false);
    if (action === 'send_google_link_otp' && googlePending && el('#googlePendingMessage').dataset.kind === 'success') el('#googleLinkForm').elements.code.focus();
  }
}
el('#sendGoogleLinkOtp').onclick = () => googlePendingAction('send_google_link_otp');
el('#googleLinkForm').onsubmit = event => {
  event.preventDefault();
  googlePendingAction('verify_google_link_otp', { code: event.target.elements.code.value.trim() });
};
el('#googleSignupForm').onsubmit = event => {
  event.preventDefault();
  if (!event.target.elements.consent.checked) {
    statusMessage('#googlePendingMessage', 'consent_required', 'error', true);
    event.target.elements.consent.focus();
    return;
  }
  googlePendingAction('complete_google_signup', { consent: true });
};
el('#cancelGooglePending').onclick = () => googlePendingAction('cancel_google_pending');
el('#logout').onclick = async () => {
  el('#logout').disabled = true;
  try {
    const response = await fetch('auth.php', { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': accountCsrf }, body: JSON.stringify({ action: 'logout' }) });
    const data = await response.json();
    if (!response.ok) throw Error();
    accountCsrf = data.csrf;
    ++ordersLoadId;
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
setMode(accountQuery.get('mode') === 'register' ? 'register' : 'login');
initAccount();
