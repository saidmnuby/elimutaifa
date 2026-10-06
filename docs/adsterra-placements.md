# Adsterra placement deployment

Supported fixed formats: 728x90, 320x50, 300x250, 160x300, 160x600, 468x60. Native Banner is also supported. Every distinct unit needs its own provider key and matching HTTPS invoke.js URL; changing the format selector does not change the provider's actual unit dimensions.

- Top/bottom: any supported size. Publish a separate 320x50 mobile unit for the same target/position, below the desktop unit in priority. The renderer skips fixed banners wider than the actual slot and selects the next eligible placement. A 728x90 unit alone therefore does not appear in narrow slots.
- Left/right: announcements only, Native Banner or 160x300/160x600.
- Square: exam/school/selection targets, Native Banner or 300x250.
- Native: rendered in its own document with automatic height updates. Configure the provider's Native layout for the intended column width, especially narrow side rails.

Adsterra now uses the same dedicated frame endpoint for Native and fixed units. CSP requirements are confined to that endpoint. Cookies require allow-same-origin; combined with allow-scripts this sandbox is not a security boundary against the provider. Enable only scripts supplied by the intended trusted provider. Direct placements and AdSense keep their existing rendering/loading paths. Slot priorities and existing slot limits are preserved. Layout resize does not reload units when the selected placements remain the same.

The patch includes updated public cache versions, not credentials or SQL. Upload its contents directly into htdocs, including ad-frames/banner/.htaccess. Keep the existing database.php and two-factor-key.php. No database import is needed.

Regression tests: tests/adsterra_layout.cjs, tests/placements-js.cjs, tests/auto_ads_js.cjs, tests/ad_networks.php, tests/placements.php. JavaScript tests stub network traffic; they do not create real ad impressions. Live acceptance still requires actual provider units for each format: verify desktop/mobile top/bottom, desktop side rails, school squares, Native height changes, and direct/AdSense fallback. Provider fill and approval are not guaranteed by these tests.
