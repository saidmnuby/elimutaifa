# Form Five / middle-college selection

Separate public module: `/form-five/`. Uses the shared compact Form One CSS/layout and safe fetch/cache/rate-limit pipeline. Browsing traverses official links: cycle → region → council → previous secondary school/centre → selections. S/P centre codes are supported. Browsing uses GET with cycle/location/school codes only, so browser Back does not resubmit forms. Selection pages remain noindex; raw source HTML is never rendered.

Cycles come from the `form_five_cycles` database table. Only verified Published cycles appear in public browsing; the owner-selected Form Five default is independent of Form One. The initial cycle is 2026 First selection, CSEE 2025, on `selform.tamisemi.go.tz`. Index search uses a cycle-specific school-URL directory job; it never scans councils during a student request. No university admission integration is included.

## Index search

**Current local status:** enabled after completing the Published cycle's official directory (6,309 school/centre URLs, 211 hierarchy pages). `selection/form-five/index.php` sets `$indexSearchEnabled=true`. No cron has been installed; configure the refresh job when deploying. The user-supplied `form four.txt` contains 6,677 unique codes/names but no cycle-specific allocation URLs or source-year metadata, so it is reference material rather than an authoritative selection lookup directory.

The landing page defaults to **School search**, with a parallel **Index search** button. Accepts `S1234/0001`, `S1234.0001.2025` and equivalent P-centre codes. Omitted CSEE year comes from the selected cycle; an explicitly different year is rejected. The school URL is looked up in a complete directory, then only that school's records are fetched and matched against the full candidate/year. Other students are not rendered in the index-search response.

Candidate submissions use POST → session-bound opaque token, keeping the index out of the URL. Refresh/Back does not resubmit the form. Searches expire after 30 minutes and are limited to the last five per session. Source-unavailable, directory-not-ready and candidate-not-found have separate messages; none is a declaration that the student was not selected.

### Preparing and refreshing the directory

Run from the project directory, using the installation's PHP CLI:

```powershell
& C:\xampp\php\php.exe scripts/build_form_five_directory.php --cycle=2026-first --budget=20
```

Use the actual published cycle key. Repeat until JSON reports `"complete":true`. Omitting `--cycle` uses the current default Published cycle. Each run handles up to `--budget` source pages (maximum 100), pacing requests at 2.2 seconds; progress resumes after interruption or upstream failure. Only region/council pages are traversed. School/centre names, codes and validated official URLs are stored under protected `storage/`; no student records are bulk imported. A nonblocking job lock prevents overlapping builds. Completed indexes replace the previous file atomically; incomplete files are never used for searches. Source URL, exam/intake year and verification timestamp identify the index, so changed/reverified cycles need their own build.

For hosting, configure a cPanel cron every five minutes with the hosting PHP path and absolute project path, e.g. `PHP_PATH PROJECT_PATH/scripts/build_form_five_directory.php --cycle=2026-first --budget=20`. Run once per Published cycle. The script exits quickly while its directory is younger than one day, then refreshes in bounded batches. A previously complete directory remains usable for up to seven days during a refresh; older directories require school browsing until rebuilt. Use `--refresh` to start a manual refresh; ordinary subsequent runs resume its saved progress. No cron is installed automatically by these changes.

Run `tests/form_five_directory.php` for isolated resumable-build, exact-match, failure, safe-URL and cycle-isolation checks. The Windows sandbox can block atomic renames; run this test in the normal local PHP environment when needed. `tests/form_five_index_http.php` explicitly checks the local XAMPP URL, guest sessions and private redirects after a complete directory exists; add `--live-sample` to match one official student through localhost without printing identifiers. CLI directory fetches may wait up to 10 seconds to connect/30 seconds overall, with three bounded retries for transient failures; public requests retain 3/10-second limits, and all TLS/host/path/size/rate guards remain enabled. Mobile keyboard behavior must be checked on an actual phone.

## Cycle management

Open **Admin → Result Pages → Form Five / Vyuo vya kati → Simamia cycles**. Owners may write; other admins may view. Choose CSEE year and round; intake defaults to exam year + 1. Automatic source URLs use **intake**, not exam year. Advanced options allow intake override and a different official Manual URL. Save Draft → verify a live hierarchy sample → Published/default. Changes to source/metadata invalidate verification and demote an edited Published cycle to Draft. Archive removes a cycle from public choices; cache clearing removes tracked snapshots for that cycle only. Changes are audited.

Database setup: after the Form One cycles schema, run `scripts/setup_form_five_cycles.sql` with a DDL-capable database administrator. `scripts/activate_form_five_seed.php` verifies and activates the untouched initial Draft once; subsequent management belongs in the owner interface. Run `tests/form_five_cycles.php` for isolated cycle tests.

## Shared system integration

Both selection modules support owner/admin-managed top, bottom and popup placements with separate landing, browsing, result and error targets. Existing all/levels/schools/results/errors groups include the appropriate selection pages. Shared monitoring records traffic without query strings/candidate IDs and reports processing failures with module labels. Only landing pages appear in the sitemap; browsing/results/errors send noindex headers. Home and information-page navigation link to both modules. Healthcheck validates both cycle tables. Test shared hooks with `tests/selection_activity.php` and `tests/placements.php`.

The parser extracts exact school/year candidate rows, destination, course/combination, type, location and optional source notes. Only official TAMISEMI PDF links are shown as joining instructions. Generic college admission links are not mislabeled as PDFs. Fees/notes are source snapshots, not guarantees of current institution charges.

Tests: `C:\xampp\php\php.exe tests/form_five.php`; add `--live` for a four-page official-source smoke test. Terms/republication permissions still need review before public deployment. No bulk student import occurs.
