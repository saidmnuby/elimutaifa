'use strict';
(() => {
  const sidebar = document.querySelector('#siteSidebar');
  const toggle = document.querySelector('#siteMenuToggle');
  const close = document.querySelector('#siteSidebarClose');
  const overlay = document.querySelector('#siteNavOverlay');
  if (!sidebar || !toggle || !close || !overlay) return;
  const languageControl = document.querySelector('#language, #accountLanguage, #privacyLanguage, #contactLanguage');
  const themeControl = document.querySelector('#theme, #accountTheme, #privacyTheme, #contactTheme');
  const nodes = [...document.querySelectorAll('[data-n]')];
  const english = new Map(nodes.map(node => [node, node.textContent]));
  const labels = {
    en: { open: 'Open menu', close: 'Close menu', mainNavigation: 'Main navigation', morePages: 'More pages' },
    sw: { open: 'Fungua menyu', close: 'Funga menyu', mainNavigation: 'Menyu kuu', morePages: 'Kurasa nyingine' }
  };
  const sw = {
    skip: 'Ruka hadi maudhui', explore: 'ANGALIA TECHWARETZ', home: 'Nyumbani', templates: 'Templates', contact: 'Mawasiliano', account: 'Akaunti yangu', privacy: 'Faragha', more: 'ANGALIA ZAIDI', pricing: 'Bei', ai: 'Uzalishaji wa AI', start: 'Anza mradi', sidebarNote: 'Mawazo yako. Mahali pa kuanzia.',
    contactEyebrow: 'MAZUNGUMZO YANAANZIA HAPA', contactTitle: 'Tuliunde wazo lako linalofuata.', contactIntro: 'Tueleze unachotaka kutengeneza, au uliza kuhusu taarifa zako. Chagua sehemu sahihi ya kuanzia.',
    projectTitle: 'Website au mradi wa software', projectText: 'Tueleze malengo yako, muonekano unaopenda na huduma unazohitaji. Fomu yetu ya hatua kwa hatua inakusaidia kuweka mahitaji yaliyo wazi.', projectCta: 'Tueleze kuhusu mradi wako ↗', existingProject: 'Umeshatoa ombi? Angalia akaunti yako →',
    privacyTitle: 'Faragha na taarifa zako', privacyText: 'Kwa maswali kuhusu taarifa zako, kuzipata, kuzirekebisha au kuzifuta, tutumie email yenye email ya akaunti au reference ya oda.', privacySafety: 'Usitume password, misimbo ya uthibitisho au tracking codes binafsi.', readPrivacy: 'Soma Sera ya Faragha →',
    needDirection: 'Bado unatafuta mwelekeo?', browseTemplates: 'Angalia templates ↗', comparePlans: 'Linganisha vifurushi ↗', footerNote: 'Website bora. Software yenye kusudi.', terms: 'Masharti ya huduma'
  };
  const mobile = matchMedia('(max-width: 980px)');
  const systemDark = matchMedia('(prefers-color-scheme: dark)');
  let language = 'en', theme = 'light', opened = false;
  const backgroundState = new Map();
  function read(key) { try { return localStorage.getItem(key); } catch { return null; } }
  function save(key, value) { try { localStorage.setItem(key, value); } catch {} }
  language = read('tw-language') === 'sw' ? 'sw' : 'en';
  const savedTheme = read('tw-theme');
  if (['light', 'system', 'dark'].includes(savedTheme)) theme = savedTheme;
  function render() {
    for (const node of nodes) node.textContent = language === 'sw' ? (sw[node.dataset.n] || english.get(node)) : english.get(node);
    for (const node of document.querySelectorAll('[data-n-label]')) node.setAttribute('aria-label', labels[language][node.dataset.nLabel] || labels.en[node.dataset.nLabel]);
    toggle.setAttribute('aria-label', labels[language][opened ? 'close' : 'open']);
    if (languageControl) {
      languageControl.value = language;
      languageControl.setAttribute('aria-label', language === 'sw' ? 'Lugha' : 'Language');
    }
    if (themeControl) {
      themeControl.value = theme;
      themeControl.setAttribute('aria-label', language === 'sw' ? 'Muonekano' : 'Appearance');
      for (const option of themeControl.options) option.textContent = (language === 'sw' ? { light: 'Mwanga', system: 'Mfumo', dark: 'Giza' } : { light: 'Light', system: 'System', dark: 'Dark' })[option.value] || option.textContent;
    }
    document.documentElement.lang = language;
    if (document.body.classList.contains('contact-page')) document.title = (language === 'sw' ? 'Mawasiliano' : 'Contact') + ' — TechwareTz';
  }
  function appearance() { document.documentElement.dataset.theme = theme === 'system' ? (systemDark.matches ? 'dark' : 'light') : theme; }
  function setOpen(value, restoreFocus = true) {
    const wasOpen = opened;
    opened = Boolean(value && mobile.matches);
    sidebar.classList.toggle('is-open', opened);
    document.body.classList.toggle('site-nav-open', opened);
    toggle.setAttribute('aria-expanded', String(opened));
    toggle.setAttribute('aria-label', labels[language][opened ? 'close' : 'open']);
    overlay.hidden = !opened;
    sidebar.inert = mobile.matches && !opened;
    if (mobile.matches && !opened) sidebar.setAttribute('aria-hidden', 'true'); else sidebar.removeAttribute('aria-hidden');
    if (opened) {
      sidebar.setAttribute('role', 'dialog');
      sidebar.setAttribute('aria-modal', 'true');
      if (!wasOpen) for (const node of document.body.children) {
        if (node === sidebar || node === overlay || ['SCRIPT', 'STYLE'].includes(node.tagName)) continue;
        backgroundState.set(node, node.inert);
        node.inert = true;
      }
    } else {
      sidebar.removeAttribute('role');
      sidebar.removeAttribute('aria-modal');
      for (const [node, inert] of backgroundState) node.inert = inert;
      backgroundState.clear();
    }
    if (opened) close.focus(); else if (wasOpen && restoreFocus) toggle.focus();
  }
  const page = location.pathname.split('/').pop() || 'index.html';
  for (const link of sidebar.querySelectorAll('a[href]')) {
    if (new URL(link.href, location.href).pathname.split('/').pop() === page) link.setAttribute('aria-current', 'page');
    else link.removeAttribute('aria-current');
  }
  toggle.addEventListener('click', () => setOpen(!opened));
  close.addEventListener('click', () => setOpen(false));
  overlay.addEventListener('click', () => setOpen(false));
  sidebar.addEventListener('click', event => { if (event.target.closest('a[href]')) setOpen(false, false); });
  document.addEventListener('keydown', event => {
    if (!opened || !mobile.matches) return;
    if (event.key === 'Escape') { event.preventDefault(); setOpen(false); return; }
    if (event.key !== 'Tab') return;
    const focusable = [...sidebar.querySelectorAll('a[href], button:not([disabled])')].filter(node => node.getClientRects().length && !node.hidden);
    const first = focusable[0], last = focusable.at(-1);
    if (!first) return;
    if (event.shiftKey && (document.activeElement === first || !sidebar.contains(document.activeElement))) { event.preventDefault(); last.focus(); }
    else if (!event.shiftKey && (document.activeElement === last || !sidebar.contains(document.activeElement))) { event.preventDefault(); first.focus(); }
  });
  mobile.addEventListener('change', () => setOpen(false, false));
  languageControl?.addEventListener('change', () => { language = languageControl.value === 'sw' ? 'sw' : 'en'; save('tw-language', language); render(); });
  themeControl?.addEventListener('change', () => { theme = ['light', 'system', 'dark'].includes(themeControl.value) ? themeControl.value : 'light'; save('tw-theme', theme); appearance(); });
  systemDark.addEventListener('change', () => { if (theme === 'system') appearance(); });
  window.addEventListener('storage', event => {
    if (event.key === 'tw-language' && languageControl) { languageControl.value = event.newValue === 'sw' ? 'sw' : 'en'; languageControl.dispatchEvent(new Event('change', { bubbles: true })); }
    if (event.key === 'tw-theme' && themeControl) { themeControl.value = ['light', 'system', 'dark'].includes(event.newValue) ? event.newValue : 'light'; themeControl.dispatchEvent(new Event('change', { bubbles: true })); }
  });
  document.documentElement.classList.add('nav-enhanced');
  render(); appearance(); setOpen(false, false);
})();
