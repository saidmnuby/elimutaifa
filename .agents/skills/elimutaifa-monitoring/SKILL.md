---
name: elimutaifa-monitoring
description: Perform a requested ELIMUTAIFA health review using available code, local checks and redacted monitoring evidence, including exam sources and content review status. Does not start continuous monitoring.
---

# ELIMUTAIFA monitoring review

Read root AGENTS.md and determine the environment being reviewed. A local XAMPP check is not evidence that the public site or production database is healthy. Record the observation time in EAT and identify inaccessible components as unverified.

Inspect scripts/healthcheck.php and the initialization path in includes/admin_db.php before execution. The health check calls et_db(); do not assume it is read-only. Run it only against an environment whose initialization effects are authorized, or perform narrower checks such as PHP version, loaded extensions, directory existence and local HTTP responses.

Use includes/monitoring.php, includes/exam_monitoring.php and includes/content_monitoring.php to understand existing signals. For content read docs/content-monitoring.md: stored review status does not prove current source accuracy. For cycles use docs/exam-cycles.md and the appropriate selection guide. Inspect only the evidence needed and redact personal data, credentials and tokens.

When authorized access is available, check requested pages, failures, source availability, cycle state and supplied backup evidence. Do not claim backups work without evidence of backup and restore checks. Avoid writes, cache clearing, migrations, publication and email sending during an observational review unless separately authorized.

Deliver a concise report: environment/time; checks with observed results; confirmed issues and their impact; recommended next action; checks not performed. Separate source outages from application failures. Fixes may proceed if the user requested them and they fall within authorized local work.

This workflow runs when invoked. A recurring schedule requires an explicit scheduling request and configured execution environment; never claim monitoring continues after the chat ends merely because this skill exists.
