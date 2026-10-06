# AdSense Auto ads / Vignette

Main owner: Sponsors & Ads -> Network ads & monitoring -> Add network ad unit -> Google Auto ads / Vignette.

Enter a name and the approved publisher ID. No numeric ad slot is needed. Choose Home, About and/or Announcements, schedule if desired, confirm provider/privacy readiness, then publish. Use Draft or Archived to stop this integration. No setup is published automatically by this update.

In AdSense: Ads -> edit the site -> Auto ads On -> Overlay formats -> Vignette On. Start with a frequency of 10 minutes or longer. Turn off additional triggers for a calmer experience. Turn off other Auto ad formats if only Vignette is wanted. These settings are controlled by Google, not by the local form. The local consent-readiness checkbox is a declaration, not a CMP or an approval test.

Add search, results, school browsing, selection, contact/contribution forms, privacy and admin paths to AdSense Page exclusions. IMPORTANT: existing AdSense Display code can also activate Auto ads; local Auto ads targeting alone cannot prevent that. Google Page exclusions remain necessary for a site-wide restriction.

The public placement API exposes approved/scheduled Auto ads only on Home, About and Announcements. The public renderer appends Google's official script to the document head immediately after configuration is fetched and shares one loader with display units. Auto ads use no local popup, skip timer or ad click listener. Localhost does not load live network ads. Google decides when an eligible vignette appears; script readiness is not proof of ad fill or impressions. Provider earnings and Vignette reports remain in AdSense.

CSP now permits named Google ad-service origins for scripts, frames and connections. Real deployment still requires an approved domain, provider-required consent and browser/network verification. Adsterra's own script host may require a separate reviewed CSP configuration. Do not enable Adsterra Popunder on an AdSense site.

Official guides:
- https://support.google.com/adsense/answer/9261307
- https://support.google.com/adsense/answer/16531962
- https://support.google.com/adsense/answer/13956167
- https://support.google.com/adsense/answer/9274634
