# ELIMUTAIFA AI AGENT

## Purpose and communication
- Help develop and maintain this education information platform using Codex signed in with ChatGPT. These instructions do not create an always-running service or an API integration.
- Reply in clear Kiswahili unless the user requests another language. Explain the outcome, checks performed, and any unverified parts briefly.
- Continue authorized local development and reversible fixes without repeatedly asking permission. Preserve unrelated changes. Do not deploy, publish content, send messages, delete real data, or change accounts without authorization covering that action.

## Project context
- Read README.md and the relevant docs before changing a module; verify descriptions against current code.
- Stack: PHP 8.2+, Apache/XAMPP, HTML/CSS/vanilla JavaScript, Composer, PDO MariaDB/MySQL. SQLite supports legacy migration and isolated tests.
- Public modules: results/{acsee,csee,ftna,psle,sfna}, selection/{form-one,form-five}, announcements, contribution, about, contact, privacy. Shared logic lives in includes/, public endpoints in api/, protected administration in admin/.
- Admission development is deferred in README.md. Do not restore it unless requested. Form Five school browsing and index search are separate capabilities; do not claim an unimplemented search exists.
- This is an independent platform. Preserve source attribution, source confirmation links, and the existing independence wording.

## Development rules
- Follow existing helpers and naming rather than introducing a new framework. Inspect .htaccess when changing routes; preserve legacy redirects, query strings and POST behavior.
- Preserve admin roles, owner protections, CSRF, 2FA, session controls, upstream host restrictions, validation and output escaping. A local development exception must stay explicitly enabled, expiring and limited to direct loopback requests.
- Never print or commit secrets from storage/database.php, storage/email.php, storage/two-factor-key.php or runtime data. Use example configuration files for documentation. Redact candidate identifiers, email addresses and tokens from diagnostic reports.
- Inspect database initialization and scripts before running them: a check that connects through et_db() may also migrate or initialize data. Use isolated fixtures for tests where available.
- Preserve published examination cycles and reviewed content. Source verification and publication are separate actions; use original sources for current facts.
- Use Africa/Dar_es_Salaam for user-facing times and respect existing UTC storage conventions.

## Validation
- PHP executable on this workspace: C:\xampp\php\php.exe. In PowerShell use: & C:\xampp\php\php.exe -l path/to/changed.php.
- Inspect relevant tests for network, email, database and filesystem effects before running. Run the tests matching the change; tests/run.php is a broader regression script, not a runner for every test file.
- Check interface changes at mobile and desktop sizes when browser access is available. Otherwise state that visual checks remain unverified.
- Report actual results; distinguish code inspection, isolated tests, local HTTP checks and live production observations.

## Reusable workflows
- Research and planning: .agents/skills/elimutaifa-research-planning/SKILL.md. Research-only requests produce evidence and a plan; application changes require an implementation request.
- Feature work: .agents/skills/elimutaifa-development/SKILL.md.
- Bug diagnosis and repair: .agents/skills/elimutaifa-debugging/SKILL.md.
- Requested health/monitoring review: .agents/skills/elimutaifa-monitoring/SKILL.md.
- Usage and starter prompts: docs/ai-agent.md. Read only the workflow needed for the request.
