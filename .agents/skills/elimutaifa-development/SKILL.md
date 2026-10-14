---
name: elimutaifa-development
description: Implement or extend features in the ELIMUTAIFA PHP education portal, preserving its routes, shared helpers and administration rules. Use for feature development, not a monitoring-only review.
---

# ELIMUTAIFA development

Read root AGENTS.md, README.md and the documentation for the affected module. Trace the public page or admin action through its shared helper, endpoint, storage and relevant tests before editing.

Use existing PHP, CSS and vanilla JavaScript conventions. For route changes inspect .htaccess and tests/grouped_routes.php. For examination or selection changes read docs/exam-cycles.md, docs/form-one.md or docs/form-five.md as appropriate; preserve year/round selection, source validation, cache boundaries and publication controls.

For admin changes preserve roles, CSRF, audit history and authentication. Read docs/two-factor.md for account changes, docs/placements.md for sponsors, and docs/content-monitoring.md for source review. Do not treat a saved source review as publication permission.

Check PHP syntax on changed files with the XAMPP PHP executable specified in AGENTS.md. Inspect and run relevant test scripts with isolated data. Add a regression test when the behavior is consequential and not already covered. Verify changed interfaces on mobile and desktop when available.

Finish with the behavior delivered, checks and remaining limitations. Update module documentation when usage changes. Do not deploy merely because implementation passed.
