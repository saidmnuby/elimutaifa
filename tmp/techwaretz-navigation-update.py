from pathlib import Path
import re

root = Path('C:/xampp/htdocs/elimutaifa/tmp/techwaretz-google-passwordless-20261012')
icons = {
    'home': '<path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-5v-7H9v7H4a1 1 0 0 1-1-1Z"/>',
    'templates': '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>',
    'contact': '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 6 9 7 9-7"/>',
    'account': '<circle cx="12" cy="8" r="4"/><path d="M4 21v-2a8 8 0 0 1 16 0v2"/>',
    'privacy': '<path d="m12 3 8 3v6c0 5-8 9-8 9s-8-4-8-9V6l8-3Z"/><path d="m8 12 3 3 5-6"/>',
}
links = [('index.html', 'home', 'Home'), ('templates.html', 'templates', 'Templates'), ('contact.html', 'contact', 'Contact'), ('account.php', 'account', 'My account'), ('privacy.html', 'privacy', 'Privacy')]

def navigation(page, language_id, theme_id):
    items = []
    for href, key, text in links:
        current = ' aria-current="page"' if page == href else ''
        items.append(f'<a href="{href}"{current}><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">{icons[key]}</svg><span data-n="{key}">{text}</span></a>')
    secondary = []
    for href, key, text in [('pricing.html', 'pricing', 'Pricing'), ('ai.html', 'ai', 'AI Generation')]:
        current = ' aria-current="page"' if page == href else ''
        secondary.append(f'<a href="{href}"{current} data-n="{key}">{text}</a>')
    request_current = ' aria-current="page"' if page == 'request.php' else ''
    return '''
<a class="site-skip" href="#siteContent" data-n="skip">Skip to content</a>
<div id="siteNavOverlay" class="site-nav-overlay" aria-hidden="true" hidden></div>
<aside id="siteSidebar" class="site-sidebar" aria-labelledby="siteNavTitle">
  <div class="site-sidebar-heading"><p id="siteNavTitle" data-n="explore">EXPLORE TECHWARETZ</p><button id="siteSidebarClose" class="site-sidebar-close" type="button" aria-label="Close menu" data-n-label="close"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="m6 6 12 12M18 6 6 18"/></svg></button></div>
  <nav class="site-primary-nav" aria-label="Main navigation" data-n-label="mainNavigation">''' + ''.join(items) + '''</nav>
  <div class="site-secondary"><p data-n="more">MORE TO EXPLORE</p><nav aria-label="More pages" data-n-label="morePages">''' + ''.join(secondary) + '''</nav></div>
  <div class="site-sidebar-bottom"><a class="button site-start-project" href="request.php"''' + request_current + '''><span data-n="start">Start a project</span><span aria-hidden="true">↗</span></a><p data-n="sidebarNote">Your ideas. A place to begin.</p></div>
</aside>
<header class="site-header">
  <a class="brand" href="index.html" aria-label="TechwareTz Home"><span class="brandmark" aria-hidden="true"></span>Techware<span>Tz</span></a>
  <div class="controls site-header-controls">
    <select id="''' + theme_id + '''" aria-label="Appearance"><option value="light">Light</option><option value="system">System</option><option value="dark">Dark</option></select>
    <select id="''' + language_id + '''" aria-label="Language"><option value="en">EN</option><option value="sw">SW</option></select>
    <button id="siteMenuToggle" class="site-menu-toggle" type="button" aria-controls="siteSidebar" aria-expanded="false" aria-label="Open menu" data-n-label="open"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 6h16M4 12h16M4 18h16"/></svg></button>
  </div>
</header>'''

for page in ['index.html', 'templates.html', 'pricing.html', 'ai.html', 'request.php', 'account.php', 'privacy.html']:
    path = root / page
    text = path.read_text(encoding='utf-8')
    ids = ('accountLanguage', 'accountTheme') if page == 'account.php' else ('privacyLanguage', 'privacyTheme') if page == 'privacy.html' else ('language', 'theme')
    text, count = re.subn(r'<header\b[^>]*>[\s\S]*?</header>', lambda _: navigation(page, *ids), text, count=1)
    assert count == 1, page + ': header missing'
    text = text.replace('</head>', '<link rel="stylesheet" href="assets/navigation.css?v=1"><script src="assets/navigation.js?v=1" defer></script></head>', 1)
    def body(match):
        attrs = match.group(1)
        if 'class=' in attrs:
            attrs = re.sub(r'class="([^"]*)"', lambda m: 'class="' + m.group(1) + ' site-layout"', attrs, count=1)
        else:
            attrs += ' class="site-layout"'
        return '<body' + attrs + '>'
    text, count = re.subn(r'<body([^>]*)>', body, text, count=1)
    assert count == 1
    text, count = re.subn(r'<main\b([^>]*)>', lambda m: '<main id="siteContent"' + m.group(1) + '>', text, count=1)
    assert count == 1
    if page == 'privacy.html':
        text = re.sub(r'<a class="privacy-skip"[\s\S]*?</a>\s*', '', text, count=1)
    path.write_text(text, encoding='utf-8', newline='\n')

contact = '''<!doctype html>
<html lang="en" data-theme="light"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Contact — TechwareTz</title><meta name="description" content="Talk to TechwareTz about a website, software project or a privacy request.">
<script>try{const t=localStorage.getItem('tw-theme')||'light';document.documentElement.dataset.theme=t==='system'?(matchMedia('(prefers-color-scheme: dark)').matches?'dark':'light'):t}catch{}</script>
<link rel="stylesheet" href="assets/style.css?v=6"><link rel="stylesheet" href="assets/navigation.css?v=1"><script src="assets/navigation.js?v=1" defer></script>
</head><body class="site-layout contact-page">''' + navigation('contact.html', 'contactLanguage', 'contactTheme') + '''
<main id="siteContent" class="wrap contact-main">
  <section class="contact-hero"><p class="eyebrow" data-n="contactEyebrow">A CONVERSATION STARTS HERE</p><h1 data-n="contactTitle">Let’s shape your next idea.</h1><p class="intro" data-n="contactIntro">Tell us what you want to build, or ask about your information. Choose the right place to start.</p></section>
  <div class="contact-options">
    <section class="contact-card"><span class="contact-number" aria-hidden="true">01 /</span><h2 data-n="projectTitle">A website or software project</h2><p data-n="projectText">Share your goals, preferred style and the features you need. Our guided project form helps you put a clear brief together.</p><a class="button" href="request.php" data-n="projectCta">Tell us about your project ↗</a><a class="textlink" href="account.php" data-n="existingProject">Already sent a request? View your account →</a></section>
    <section class="contact-card"><span class="contact-number" aria-hidden="true">02 /</span><h2 data-n="privacyTitle">Privacy and your information</h2><p data-n="privacyText">For questions about your information, access, correction or deletion, email us with your account email or order reference.</p><a class="contact-email" href="mailto:saidmnuby@elimutaifa.co.tz">saidmnuby@elimutaifa.co.tz ↗</a><p class="note" data-n="privacySafety">Keep passwords, verification codes and private tracking codes to yourself.</p><a class="textlink" href="privacy.html" data-n="readPrivacy">Read the Privacy Policy →</a></section>
  </div>
  <section class="contact-next"><p data-n="needDirection">Still exploring your direction?</p><a href="templates.html" data-n="browseTemplates">Explore the templates ↗</a><a href="pricing.html" data-n="comparePlans">Compare the plans ↗</a></section>
</main>
<footer class="wrap"><a class="brand" href="index.html">Techware<span>Tz</span></a><p data-n="footerNote">Thoughtful websites. Purpose-built software.</p><a href="index.html#terms" data-n="terms">Service terms</a><a href="privacy.html" data-n="privacy">Privacy</a><small>© TechwareTz</small></footer>
</body></html>
'''
(root / 'contact.html').write_text(contact, encoding='utf-8', newline='\n')
print('Updated 7 page shells and created contact.html; preserved existing page content and scripts.')
