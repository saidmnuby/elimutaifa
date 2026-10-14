<?php declare(strict_types=1); header('Cache-Control: no-store'); ?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="theme-color" content="#0757ed">
<title>TechwareTz — Your account</title>
<script>try{const t=localStorage.getItem('tw-theme')||'light';document.documentElement.dataset.theme=t==='system'?(matchMedia('(prefers-color-scheme: dark)').matches?'dark':'light'):t}catch{}</script>
<link rel="stylesheet" href="assets/style.css?v=6">
<link rel="stylesheet" href="assets/account.css?v=2">
<script src="assets/account.js?v=10" defer></script>
<link rel="stylesheet" href="assets/navigation.css?v=1"><script src="assets/navigation.js?v=1" defer></script></head>
<body class="account-page site-layout">

<a class="site-skip" href="#siteContent" data-n="skip">Skip to content</a>
<div id="siteNavOverlay" class="site-nav-overlay" aria-hidden="true" hidden></div>
<aside id="siteSidebar" class="site-sidebar" aria-labelledby="siteNavTitle">
  <div class="site-sidebar-heading"><p id="siteNavTitle" data-n="explore">EXPLORE TECHWARETZ</p><button id="siteSidebarClose" class="site-sidebar-close" type="button" aria-label="Close menu" data-n-label="close"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="m6 6 12 12M18 6 6 18"/></svg></button></div>
  <nav class="site-primary-nav" aria-label="Main navigation" data-n-label="mainNavigation"><a href="index.html"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-5v-7H9v7H4a1 1 0 0 1-1-1Z"/></svg><span data-n="home">Home</span></a><a href="templates.html"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg><span data-n="templates">Templates</span></a><a href="contact.html"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 6 9 7 9-7"/></svg><span data-n="contact">Contact</span></a><a href="account.php" aria-current="page"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><circle cx="12" cy="8" r="4"/><path d="M4 21v-2a8 8 0 0 1 16 0v2"/></svg><span data-n="account">My account</span></a><a href="privacy.html"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="m12 3 8 3v6c0 5-8 9-8 9s-8-4-8-9V6l8-3Z"/><path d="m8 12 3 3 5-6"/></svg><span data-n="privacy">Privacy</span></a></nav>
  <div class="site-secondary"><p data-n="more">MORE TO EXPLORE</p><nav aria-label="More pages" data-n-label="morePages"><a href="pricing.html" data-n="pricing">Pricing</a><a href="ai.html" data-n="ai">AI Generation</a></nav></div>
  <div class="site-sidebar-bottom"><a class="button site-start-project" href="request.php"><span data-n="start">Start a project</span><span aria-hidden="true">↗</span></a><p data-n="sidebarNote">Your ideas. A place to begin.</p></div>
</aside>
<header class="site-header">
  <a class="brand" href="index.html" aria-label="TechwareTz Home"><span class="brandmark" aria-hidden="true"></span>Techware<span>Tz</span></a>
  <div class="controls site-header-controls">
    <select id="accountTheme" aria-label="Appearance"><option value="light">Light</option><option value="system">System</option><option value="dark">Dark</option></select>
    <select id="accountLanguage" aria-label="Language"><option value="en">EN</option><option value="sw">SW</option></select>
    <button id="siteMenuToggle" class="site-menu-toggle" type="button" aria-controls="siteSidebar" aria-expanded="false" aria-label="Open menu" data-n-label="open"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 6h16M4 12h16M4 18h16"/></svg></button>
  </div>
</header>
<main id="siteContent" class="account-wrap">
  <p id="accountLoading" class="account-loading" role="status" data-a="accountLoading">Loading your account…</p>
  <div id="authView" class="auth-layout" hidden>
    <section class="account-story" aria-labelledby="accountTitle">
      <p class="eyebrow" data-a="accountEyebrow">TECHWARETZ / YOUR WORKSPACE</p>
      <h1 id="accountTitle" data-a="title">Big ideas.<br><span>One place to start.</span></h1>
      <p class="account-intro" data-a="intro">Bring your next website to life. Keep your project brief, requests and progress together in your TechwareTz account.</p>
      <div class="account-path" aria-label="Project journey">
        <span><i aria-hidden="true">01</i><b data-a="pathBrief">Your idea</b></span><em aria-hidden="true">→</em>
        <span><i aria-hidden="true">02</i><b data-a="pathBuild">We build</b></span><em aria-hidden="true">→</em>
        <span><i aria-hidden="true">03</i><b data-a="pathLaunch">Your launch</b></span>
      </div>
      <div class="account-benefits">
        <div><span class="benefit-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M7 3h7l4 4v14H6V3h1Z"/><path d="M14 3v5h4M9 12h6M9 16h6"/></svg></span><div><h2 data-a="benefitBrief">A clear project brief</h2><p data-a="benefitBriefNote">Tell us what you need, one step at a time.</p></div></div>
        <div><span class="benefit-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M4 18V6M4 18h16M8 14l4-5 4 3 4-7"/></svg></span><div><h2 data-a="benefitUpdates">Progress you can follow</h2><p data-a="benefitUpdatesNote">See the status of every request in your account.</p></div></div>
        <div><span class="benefit-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="m12 3 8 3v6c0 5-8 9-8 9s-8-4-8-9V6l8-3Z"/><path d="m8.5 12 2.3 2.3 4.7-4.6"/></svg></span><div><h2 data-a="benefitPrivate">Your own workspace</h2><p data-a="benefitPrivateNote">Sign in to access your project details.</p></div></div>
      </div>
      <p class="account-legacy-note" data-a="guestNote">Earlier requests made without an account remain accessible with their private tracking code.</p>
    </section>
    <section class="auth-card" aria-labelledby="formTitle">
      <div class="tabs" role="tablist" aria-label="Account access">
        <button id="loginTab" class="active" type="button" role="tab" aria-selected="true" aria-controls="authPanel" data-a="signIn">Sign in</button>
        <button id="registerTab" type="button" role="tab" aria-selected="false" aria-controls="authPanel" tabindex="-1" data-a="register">Create account</button>
      </div>
      <div id="authPanel" role="tabpanel" aria-labelledby="loginTab">
        <div class="auth-heading"><h2 id="formTitle">Welcome back.</h2><p id="formIntro">Sign in to pick up where you left off.</p></div>
        <form id="authForm">
          <label id="nameLabel" hidden><span data-a="name">Your name</span><input name="name" autocomplete="name" minlength="2" maxlength="120" placeholder="e.g. Amina Said"></label>
          <label><span data-a="email">Email address</span><input name="email" type="email" required autocomplete="email" maxlength="190" placeholder="you@example.com" autocapitalize="none" spellcheck="false"></label>
          <label class="password-label"><span data-a="password">Password</span><span class="password-field"><input id="accountPassword" name="password" type="password" required autocomplete="current-password" maxlength="72" placeholder="Enter your password"><button id="passwordToggle" type="button" aria-controls="accountPassword" aria-pressed="false" aria-label="Show password"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg></button></span></label>
          <p class="note password-hint" id="passwordHint" hidden data-a="passwordHint">Use a unique password of 12–72 bytes. Never reuse your email password.</p>
          <label class="check" id="consentLabel" hidden><input name="consent" type="checkbox"><span data-a="consent">I agree to the service terms and Privacy Policy. Order details may be sent to TechwareTz by email and stored in its private Google Sheet.</span></label>
          <a class="textlink auth-terms" href="index.html#terms" data-a="terms">Read service terms ↗</a> <a class="textlink auth-terms" href="privacy.html" data-a="privacy">Privacy Policy</a>
          <p id="authMessage" class="auth-message" role="status" aria-live="polite" hidden></p>
          <button class="button auth-submit" id="authSubmit" type="submit" data-a="signIn">Sign in</button>
        </form>
        <div class="auth-divider"><span data-a="orGoogle">or continue with Google</span></div>
        <button id="googleAuthButton" class="google-button" type="button" disabled aria-describedby="googleAvailability"><svg aria-hidden="true" viewBox="0 0 24 24"><path fill="#4285F4" d="M21.6 12.2c0-.7-.1-1.5-.2-2.2H12v4.2h5.4c-.2 1.2-1 2.3-2 3v2.5h3.3c1.9-1.8 2.9-4.4 2.9-7.5Z"/><path fill="#34A853" d="M12 22c2.7 0 5-.9 6.7-2.4l-3.3-2.5c-.9.6-2 .9-3.4.9-2.6 0-4.9-1.8-5.7-4.1H2.9v2.6C4.6 19.8 8 22 12 22Z"/><path fill="#FBBC05" d="M6.3 13.9a6 6 0 0 1 0-3.8V7.5H2.9a10 10 0 0 0 0 9l3.4-2.6Z"/><path fill="#EA4335" d="M12 6c1.5 0 2.8.5 3.8 1.5l2.8-2.8A9.4 9.4 0 0 0 12 2a10 10 0 0 0-9.1 5.5l3.4 2.6C7.1 7.8 9.4 6 12 6Z"/></svg><span data-a="googleContinue">Continue with Google</span></button>
        <p id="googleAvailability" class="google-availability" aria-live="polite" data-a="googleChecking">Checking Google sign-in availability…</p>
        <p class="auth-switch"><span id="switchPrompt">New to TechwareTz?</span> <button id="switchMode" type="button">Create an account</button></p>
        <p class="auth-verification-note"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg><span data-a="verificationNote">Email verification is required before your first order.</span></p>
      </div>
    </section>
  </div>
  <section id="googlePendingView" class="google-pending-wrap" aria-labelledby="googlePendingTitle" hidden>
    <div class="auth-card google-pending-card">
      <span class="google-pending-mark" aria-hidden="true"><svg viewBox="0 0 24 24"><path fill="#4285F4" d="M21.6 12.2c0-.7-.1-1.5-.2-2.2H12v4.2h5.4c-.2 1.2-1 2.3-2 3v2.5h3.3c1.9-1.8 2.9-4.4 2.9-7.5Z"/><path fill="#34A853" d="M12 22c2.7 0 5-.9 6.7-2.4l-3.3-2.5c-.9.6-2 .9-3.4.9-2.6 0-4.9-1.8-5.7-4.1H2.9v2.6C4.6 19.8 8 22 12 22Z"/><path fill="#FBBC05" d="M6.3 13.9a6 6 0 0 1 0-3.8V7.5H2.9a10 10 0 0 0 0 9l3.4-2.6Z"/><path fill="#EA4335" d="M12 6c1.5 0 2.8.5 3.8 1.5l2.8-2.8A9.4 9.4 0 0 0 12 2a10 10 0 0 0-9.1 5.5l3.4 2.6C7.1 7.8 9.4 6 12 6Z"/></svg></span>
      <p class="eyebrow" data-a="googleCompletion">CONTINUE WITH GOOGLE</p>
      <h1 id="googlePendingTitle" tabindex="-1">Finish connecting Google</h1>
      <p id="googlePendingIntro" class="google-pending-intro"></p>
      <p id="googlePendingEmail" class="google-pending-email"></p>
      <div id="googleLinkView" hidden>
        <p class="google-pending-note" data-a="googleLinkNote">To protect your existing projects, confirm this email once with a six-digit code. After linking, Google sign-in will not ask for your TechwareTz password.</p>
        <button id="sendGoogleLinkOtp" type="button" class="button outline google-link-send" data-a="googleSendCode">Send / resend email code</button>
        <form id="googleLinkForm">
          <label><span data-a="otpCode">Email verification code</span><input name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required placeholder="000000" aria-describedby="googleLinkExpiry"></label>
          <p id="googleLinkExpiry" class="note" data-a="googleLinkExpiry">The code expires in 10 minutes. Check your inbox and Spam.</p>
          <button id="verifyGoogleLink" type="submit" class="button auth-submit" data-a="googleLinkButton">Verify and continue with Google</button>
        </form>
      </div>
      <form id="googleSignupForm" hidden>
        <label class="check"><input name="consent" type="checkbox" required><span data-a="consent">I agree to the service terms and Privacy Policy. Order details may be sent to TechwareTz by email and stored in its private Google Sheet.</span></label>
        <a class="textlink auth-terms" href="index.html#terms" data-a="terms">Read service terms ↗</a> <a class="textlink auth-terms" href="privacy.html" data-a="privacy">Privacy Policy</a>
        <p class="google-pending-note" data-a="googleSignupNote">Your Google profile provides your name and email. You do not need to create a TechwareTz password.</p>
        <button id="completeGoogleSignup" type="submit" class="button auth-submit" data-a="googleSignupButton">Create account with Google</button>
      </form>
      <p id="googlePendingMessage" class="auth-message" role="status" aria-live="polite" hidden></p>
      <button id="cancelGooglePending" type="button" class="google-pending-cancel" data-a="googleCancel">Cancel and return to sign in</button>
    </div>
  </section>
  <section id="customerView" hidden>
    <div class="dashboard-heading"><div><p class="eyebrow" data-a="dashboard">YOUR PROJECTS</p><h1 id="welcome"></h1><p data-a="dashboardNote">Your requests and their latest progress, all together.</p></div><div class="actions"><a class="button" href="request.php" data-a="newOrder">New project ↗</a><button id="logout" type="button" class="button outline" data-a="logout">Sign out</button></div></div>
    <section id="verificationView" class="auth-card verification-card" hidden>
      <div class="verification-heading"><span class="benefit-icon" aria-hidden="true">✉</span><div><h2 data-a="verifyTitle">Verify your email</h2><p data-a="verifyNote">Request a six-digit code to confirm your email before placing an order. It expires in 10 minutes.</p></div></div>
      <button type="button" id="sendOtp" class="button outline" data-a="sendOtp">Send / resend code</button>
      <form id="otpForm"><label><span data-a="otpCode">Email verification code</span><input name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required placeholder="000000"></label><button type="submit" class="button" data-a="verifyButton">Verify email</button></form>
      <p id="otpMessage" class="auth-message" role="status" aria-live="polite" hidden></p>
    </section>
    <div id="ordersList"></div>
    <p id="ordersMessage" class="orders-message" role="status" aria-live="polite"></p>
  </section>
</main>
<footer class="account-footer"><span>© TechwareTz</span><a href="index.html#terms" data-a="footerTerms">Service terms</a><a href="privacy.html" data-a="privacy">Privacy Policy</a></footer>
</body>
</html>
