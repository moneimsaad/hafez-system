# Hafez System — R4 Local Acceptance & Deployment Report

**Date:** 11 December 2026 (Africa/Cairo)
**Scope:** R4 items in the approved owner brief, on the isolated worktree `C:\Users\MON3EM\.codex\worktrees\hafez-r4\hafez-system` and local preview `http://127.0.0.1:8033`.
**Production status:** Not deployed. No production database, files, settings, or article statuses were changed.

## Executive result

The four deferred items and the local homepage-header refinement are implemented and verified locally. Three new Arabic article drafts and distinct local covers are prepared for editorial review. A local R4 package can be produced from this worktree, but deployment and production article publishing are blocked: Hostinger's backup page currently reports that no restore points are available and that the first backup is due on 11 December 2026. The required fresh production backup and isolated restore verification therefore have not been established. No production write was attempted.

## Four deferred items

| ID | Local change | Evidence | Production state |
|---|---|---|---|
| HAF-UX-001 | Arabic inline validation, invalid styling/ARIA, preserved safe fields, first-invalid focus, corrected-field error clearing; passwords are not repopulated. | `tests/Feature/Auth/RegistrationTest.php`; actual browser empty-submit returned Arabic messages beside every required field and focused `name`. Filling `name` removed the error and set `aria-invalid=false`. | Not deployed. |
| HAF-UX-002 | Username normalized to lowercase, 3–50 English letters/digits/underscore; uniqueness is checked case-insensitively and rechecked server-side. Existing database unique index remains the final concurrent-write guard for normalized new values. | `tests/Feature/Auth/UsernameAvailabilityTest.php`; stale HTML-pattern assertion updated in `tests/Feature/Auth/AuthenticationTest.php`. Browser showed a valid available value as available. | Not deployed. Existing usernames were not altered. |
| HAF-UX-003 | Debounced availability endpoint, validation before querying, stale-response protection, useful unavailable/error states, and a 20/minute IP rate limit. | `routes/auth.php`, `OrganizerRegistrationController.php`, `AppServiceProvider.php`; `UsernameAvailabilityTest.php`; browser check on local preview. No account was created in the verification flow. | Not deployed. |
| HAF-FUNC-001 | A nullable `registration_manually_opened_at` marker distinguishes a manual early opening from a scheduled future status. Closing/transitions clear the marker; end date and archived-state guards remain enforced. | `CompetitionLifecycleTest.php`, `CompetitionRegistrationAvailabilityTest.php`; SQLite migration run on the isolated test database, manual-open GET/POST and manual-close cases verified. | Migration not run on production; requires backup/restore gate and deployment ordering. |

The backlog now records these as **completed locally, production pending**. It does not imply production deployment. No eligibility, judging, result, certificate, account, OTP, or analytics policy was changed.

## Homepage header

The responsive collapse boundary was moved to the XL breakpoint so that the navigation uses the compact menu below 1200px, and repeated header CSS rules were consolidated. The 320px, 360px, 375px, 390px, 430px, 768px, 1024px, and 1440px viewports all measured `scrollWidth == innerWidth`. The menu opened and closed at 320px; mobile open/closed captures at 360px, 390px, and 430px are retained. At 390px, the logo/menu remain clear and the two action buttons now use the available row width more evenly; screenshot differences from the pre-change capture are confined to header layout and normal browser rendering. These are browser viewport checks, not tests on a physical phone.

Screenshots (local worktree):

- Before: `output/playwright/r4-header-before/home-390.png`
- After: `output/playwright/r4-header-after/home-320-open.png`, `home-360-closed.png`, `home-360-open.png`, `home-390-final-closed.png`, `home-390-final-open.png`, `home-430-closed.png`, `home-430-open.png`, `home-1024.png`, `home-desktop-1440.png`
- An additional 1024px capture is in `.playwright-cli/page-2026-12-11T01-21-20-113Z.png`.

## Three article drafts

The three existing files in `docs/growth/drafts/` were retained and edited locally; no CMS status or production record was touched:

1. `competition-day-operations.md` — day-of-competition operations; needs review by an experienced competition coordinator.
2. `participant-data-minimization.md` — data minimization guidance; explicitly avoids legal-compliance claims and needs privacy/legal review for the intended jurisdiction.
3. `post-competition-archive.md` — close-out and archiving practices; does not impose retention periods and needs owner/privacy-policy review before publication.

Each draft has distinct SEO fields/slug, internal links, the approved public author attribution `منعم سعد` and LinkedIn URL, and a separate descriptive Arabic-alt WebP cover. Cover provenance and source notes are in `docs/growth/drafts/R4_COVER_IMAGE_SOURCES.md`; the three new generated covers are under `public/knowledge-preview/covers/`. The current source package verifier checks for the full 13-cover set. The ten existing published articles were not replaced. The three drafts are **not accepted for production publication yet** because the stated reviewer/owner approvals are absent.

## Test and quality results

Commands run in the isolated worktree:

| Command | Result |
|---|---|
| `php artisan test --compact --no-progress` | PASS — 342 passed, 1 skipped, 2,327 assertions. The skipped integration is the local SMTP capture check, intentionally skipped because no isolated SMTP capture service was started; no real mail was sent. |
| `npm run build` | PASS — Vite production build completed. Vite left the known `/brand/certificate-pattern.png` and Cairo font references to resolve at runtime. |
| `vendor/bin/pint` on changed PHP files | PASS |
| `composer audit` / `composer audit --no-dev` | PASS — no advisories reported. |
| `composer validate --strict` | PASS |
| `composer check-platform-reqs` | PASS on local PHP 8.4.12; this does not certify the production host. |
| `npm audit` / `npm audit --omit=dev` | PASS — zero vulnerabilities reported. |
| `git diff --check` | PASS |

An initial full-suite attempt without an `APP_KEY` in the clean worktree failed during framework boot. After setting an ephemeral local-only key, the suite exposed two stale/environment-dependent assertions: the old username HTML pattern and the profile flash assertion running under the default English locale. The username regression expectation was aligned to the new 3–50 rule, and the profile test now selects Arabic, the locale required by its existing Arabic assertion. No profile application behavior was changed. The final run above passed.

## Migration and production deployment gate

Migration `database/migrations/2026_12_11_000001_add_registration_manually_opened_at_to_competitions_table.php` adds one nullable timestamp and drops only that column on rollback. It ran on the isolated SQLite test schema. MySQL/MariaDB production compatibility was not independently exercised against a matching engine in this round. Apply it only after confirming the production engine/version, taking a complete fresh backup, restoring that backup to an isolated target, and reviewing migration order. Deploy the additive migration before code that reads the marker.

Hostinger hPanel was inspected read-only at **Files → Backups → Restore/Download** for `hafez-system.com`. The UI displayed “لا توجد نسخ احتياطية متاحة حتى الآن” and “سيتم إنشاء نسختك الاحتياطية الأولى في 2026-12-11.” Thus there is no demonstrated recent restore point yet, and no completed files+database backup or isolated restore evidence for the current production state. R4 deployment and CMS publishing are blocked by the explicit backup/restore gate. Do not rely on the old pre-R3 manual backup as a substitute.

No SSH upload, deployment, migration, CMS publication, DNS/SSL change, restore, Google/Bing/GA4/SMTP/IndexNow action, or production test-data creation occurred in this round. R3, the www rules, GA4/SMTP settings, certificates, users, competitions, and the ten existing public articles remain untouched.

## Release candidate and remaining actions

The release candidate is `output/release-candidate/hafez-r4-20261211-local-final/`, built by `deployment/shared-hosting/prepare-package.ps1` from source commit `a354b7cfc958f10db7103aa07dc276ff328949f7` while the worktree was clean. It contains 7,065 payload files (34,666,246 bytes). The SHA-256 of `SHA256SUMS.txt` is `C9B519A005B308CCE3FD353DF364ECA449F3F3B60A1C2D9C115D0BA98B19DB5B`; all 7,065 listed hashes were independently recomputed and matched. The package contains local build, official brand assets, Cairo fonts, Composer production dependencies, all migrations, and 13 WebP covers; it contains no `.env`, `node_modules`, PDF, database, tests, `output/`, or developer tool directories.

The candidate was copied to `output/r4-package-smoke-final/` for an isolated runtime smoke test. A new SQLite database ran all 45 migrations successfully; `storage:link` succeeded. The homepage, registration page, Vite manifest, logo, and one article cover each returned HTTP 200 with expected content types. A real browser displayed the packaged homepage and navigation; capture: `output/r4-checks/package-homepage.png`. This validates local package boot and assets, not Hostinger/MariaDB behavior. The two supplied Apache files now include a canonical `www` → apex HTTPS 301 that keeps the request path and query string. The actual production redirect chain remains untested in Apache/Hostinger. The older first candidate is retained under `output/release-candidate/hafez-r4-20261211-local-superseded/` and must not be used.

The candidate is a generic shared-PHP local candidate only. It is not a production release or provider compatibility claim. Its recorded source commit predates the documentation-only commit that records this candidate; no runtime files changed after `a354b7cfc958f10db7103aa07dc276ff328949f7`.

Before any production release:

1. Obtain a fresh Hostinger backup including database, application/storage files and current article assets, stored privately outside web root.
2. Restore it to an isolated database/files target and verify file/database hashes and application boot before touching production.
3. Confirm PHP/extensions and MySQL/MariaDB version, run the additive migration in a production-like isolated copy, and approve migration/rollback order.
4. Obtain the required coordinator/privacy/owner reviews for the three drafts; publish only the approved three through the CMS after R4 health checks.
5. Deploy the source-matched local candidate with `.env`, `APP_KEY`, storage, www rules, GA4, SMTP, and R3 data preserved. Then verify the changed flows and public pages.

The owner asked for Hibernate at the end. This report follows the explicit device policy in the approved R4 goal: the machine, browser and local preview are left running; no power-state or session-control command was issued.
