# Production optimization and SEO

Reviewed 4 October 2026. GitHub URLs remain intentional placeholders until deployment. This is a configuration plan, not a claim that Cloudflare or production OPcache is enabled.

## Current verified baseline

- 13 sitemap landing URLs return HTTP 200 locally with title, description, canonical, H1, robots allowing indexing and Open Graph title. Run `php scripts/audit_public_seo.php http://localhost/elimutaifa` after changes. The audit covers sitemap landing pages, not every query, candidate, school or administrative route, and does not prove Google indexing.
- Candidate result pages and school responses use nonindex/private no-store headers. Admin routes use no-store. These are intentionally excluded from public indexing and shared caching.
- Announcements currently share `/announcements/` with fragment anchors. Individual article URLs redirect to anchors; independently indexable article pages remain an SEO improvement to implement. The listing loads at most 100 articles and has no public pagination.
- CSS/JS browser expiry is seven days; image expiry is 30 days. Apache compression is configured when its modules are available. Asset updates need a versioned URL or a purge.
- Public announcement JSON feed uses a 15-second browser/shared-cache TTL on successful GET/HEAD responses. Edits, expiry and scheduled changes may take up to that TTL to appear. Errors and other request methods retain no-store. This is an HTTP cache policy, not a server-side full-page cache.
- Upstream result HTML has a five-minute fresh cache and bounded stale fallback; TLS checks, request limits and timeouts remain enabled. Personal candidate pages are not shared-cacheable.
- Existing MariaDB publication, placement and event indexes were verified. `scripts/setup_performance_indexes.php` adds date indexes for settings retention and traffic cleanup, and can be rerun safely. They do not eliminate all scans of JSON outbox data or make every query faster.

## Cloudflare and CDN deployment

Connect the actual domain and proxy the appropriate web DNS records. Use a valid origin certificate with Full strict TLS. Start with normal static-asset caching; do not apply Cache Everything to the whole website.

Use explicit bypass rules for `/admin/`, candidate/result response routes, school results, form responses, all POST requests and requests carrying the `elimutaifa_admin` session cookie. Initially bypass `/api/` except an explicit successful public announcements-feed rule respecting its 15-second origin TTL. Keep placement responses uncached because they carry expiring delivery tokens and publication/schedule information.

Optional HTML edge caching should use a narrow allowlist: Home, About, Contact and Privacy, GET/HEAD without query strings or authentication cookies, successful responses only, initial TTL 60 seconds. Do not extend this to examination or selection pages until their session, CSRF, cycle freshness and response behaviour are verified. Announcements HTML currently sends no-store; do not override it with a broad CDN rule. Keep request query strings in cache keys where caching is allowed.

Purge cached HTML after template changes and purge/version changed assets. Verify HIT/MISS for intended public resources and BYPASS/DYNAMIC plus preserved cookies for sign-in and forms. Cached HTML reduces origin PHP work, but telemetry endpoints still need capacity; avoid serving stale publication state by ignoring origin headers.

Behind Cloudflare, current direct-IP rate limits and visitor hashes may see proxy IPs. Add a trusted-proxy configuration and origin access policy before relying on client identity. Never trust arbitrary client-supplied forwarding headers. Re-test login limits, result limits and visitor counting after the proxy is enabled.

## PHP on hosting

Enable Zend OPcache through the hosting PHP configuration. Initial settings to review with host resources:

```ini
opcache.enable=1
opcache.memory_consumption=128
opcache.interned_strings_buffer=16
opcache.max_accelerated_files=10000
opcache.validate_timestamps=1
opcache.revalidate_freq=2
```

Keep timestamp validation enabled during regular releases. If it is later disabled, every deployment must explicitly reset OPcache or restart PHP workers. CLI OPcache is not evidence of web-server OPcache; the local CLI did not have the extension loaded during this review. Measure the hosting web SAPI separately without publishing phpinfo or credentials.

Tune PHP-FPM worker counts against measured memory and the hosting limit. Keep database credentials and encryption keys protected. Install Composer production dependencies. Move email and source monitoring to server cron every minute. There is no local php.ini change in this update.

## Database and validation

Run `php scripts/setup_performance_indexes.php` on deployments using existing schemas. New MariaDB installs include the same indexes in `scripts/mysql-schema.sql`. Review EXPLAIN and slow queries with representative data before adding more indexes; indexes also add write and storage cost.

Before public launch, measure cached and uncached traffic separately with representative school searches and concurrent requests. Check latency, errors, PHP worker memory, database activity and upstream request volume. A source cache or CDN does not prove traffic capacity, and an SEO checklist does not predict visitor numbers.

Deployment also needs domain replacement across canonicals, social URLs, sitemap generation and robots.txt, followed by Search Console verification. Do not change the current placeholder hostname selectively.

References: [Cloudflare cache rules](https://developers.cloudflare.com/cache/how-to/cache-rules/settings/), [dynamic content and login issues](https://developers.cloudflare.com/cache/troubleshooting/dynamic-content-and-login-issues/), [PHP OPcache configuration](https://www.php.net/manual/en/opcache.configuration.php).
