# Hafez System — R4 Local Acceptance & Deployment Report

**Date:** 11 December 2026 (Africa/Cairo)
**Scope:** R4 items in the approved owner brief, on the isolated worktree `C:\Users\MON3EM\.codex\worktrees\hafez-r4\hafez-system` and local preview `http://127.0.0.1:8033`.
**Production status:** Not deployed. No production database, files, settings, or article statuses were changed.

## Executive result

The four deferred items and the local homepage-header refinement are implemented. Three new Arabic article drafts and distinct local covers are prepared for editorial review. This follow-up created a separate SSH-based production backup outside `public_html` and restored it successfully in an isolated local environment. Hostinger still reports no scheduled restore point, but the manual backup/restore gate has now been evidenced. R4 was not deployed, no production migration or CMS write was performed, and article publication remains withheld pending the reviews below.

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

The current R4 package was re-opened in Playwright and checked at exact CSS viewports 320, 360, 375, 390, 430, 768, 1024, and 1440px. At every size, `document.documentElement.scrollWidth` equaled the viewport width, and no header link, button, text span, or image crossed the viewport or had scrollable text overflow. At 320–1024px the menu was opened and closed; all five main links were visible when open and `aria-expanded` returned to `false` afterward. At 1440px the desktop navigation was visible and the compact toggle absent. Cairo was awaited and confirmed loaded before each capture. All 22 exact-size captures were visually reviewed and are in `output/playwright/r4-mobile-header-visual-proof-20261211/`.

The nine earlier files in the requested `final-mobile-header-verification` folder do not represent their names: their actual raster sizes are 315×700, 322×697, and 323×699 rather than 360×800, 390×844, and 430×932. They show a cropped screenshot capture. The current R4 candidate did not reproduce CSS clipping at correctly sized viewports, so no speculative CSS edit was made. This closes the current-candidate visual check, but it is not a physical-phone test.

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

Migration `database/migrations/2026_12_11_000001_add_registration_manually_opened_at_to_competitions_table.php` adds one nullable timestamp and drops only that column on rollback. It passed the SQLite test suite and was then applied successfully to a restored copy of the production database using MariaDB 12.3.4 with the R4 candidate running under PHP 8.3.37. The restored clone went from 44 to 45 migration records; the new column exists, and article/user/registration/certificate row counts remained 10/3/2/0. Neither production nor the backup archive was modified. Apply the migration to production only in a separately authorized deployment window after reviewing ordering and rollback.

Hostinger hPanel still displays “لا توجد نسخ احتياطية متاحة حتى الآن” and the first scheduled backup date 2026-12-11; no Hostinger restore point was verified. As an alternative, SSH access, `mysqldump`, `tar`, and `sha256sum` were available. A fresh, complete manual backup was created at `/home/u252966049/hafez-r4-production-backup-20261211-01`, outside `public_html`, with directory mode 0700 and files mode 0600. It contains the production DB dump, active R3 payload (including protected environment/configuration and storage), public_html assets/bootstrap, and a manifest/checksum list. A restricted local copy is at `C:\Users\MON3EM\.codex\hafez-private\hafez-r4-production-backup-20261211-01`. All five artifact hashes passed both local and remote verification. Do not expose or move these archives; they include live production data and secrets.

The archives were extracted into separate Docker volumes on an internal-only network with no outbound route. MariaDB 12.3.4 restored all 27 tables and `mariadb-check` returned OK for all 27. Production article counts were 10 published, 0 drafts; all 10 referenced cover files existed in restored storage. Certificate count in this production snapshot is 0. The restored application and public_html webroot returned HTTP 200 for `/`, `/knowledge`, and `/build/manifest.json`. The production `.env` was not used by the test runtime: a QA-only environment (fresh local APP_KEY, test DB user, `MAIL_MAILER=log`) was used, while the original archived config remains protected and unchanged. The combined DB/files capture was sequential, not an atomic cross-system snapshot; cross-reference checks passed, but a write occurring between file and DB capture could still create a consistency window. No restore was run against production.

No SSH upload/deployment, production migration, CMS publication, DNS/SSL change, Google/Bing/GA4/SMTP/IndexNow action, or production test-data creation occurred in this round. The only production-related write was creation of the explicitly requested private backup directory and archives outside `public_html`; isolated restores and migration tests touched only local Docker copies. R3, production settings, certificates, users, competitions, and the ten existing public articles remain untouched.

## Release candidate and remaining actions

The release candidate is `output/release-candidate/hafez-r4-20261211-local-final/`, built by `deployment/shared-hosting/prepare-package.ps1` from source commit `a354b7cfc958f10db7103aa07dc276ff328949f7` while the worktree was clean. It contains 7,065 payload files (34,666,246 bytes). The SHA-256 of `SHA256SUMS.txt` is `C9B519A005B308CCE3FD353DF364ECA449F3F3B60A1C2D9C115D0BA98B19DB5B`; all 7,065 listed hashes were independently recomputed and matched. The package contains local build, official brand assets, Cairo fonts, Composer production dependencies, all migrations, and 13 WebP covers; it contains no `.env`, `node_modules`, PDF, database, tests, `output/`, or developer tool directories.

The candidate was copied to `output/r4-package-smoke-final/` for an isolated runtime smoke test. A new SQLite database ran all 45 migrations successfully; `storage:link` succeeded. The homepage, registration page, Vite manifest, logo, Cairo font, and three new draft covers returned HTTP 200. A real browser displayed the packaged homepage/navigation at all requested widths; captures are in `output/playwright/r4-mobile-header-visual-proof-20261211/`. Source `npm run build` succeeded and its six manifest assets are byte-identical to those in the candidate. This validates the candidate and its assets locally, not production routing or all host configuration. The candidate has not been rebuilt because no tracked runtime file changed. The two supplied Apache files include canonical `www` → apex HTTPS 301 rules, but the production redirect chain remains untested. The older candidate remains retained under `output/release-candidate/hafez-r4-20261211-local-superseded/`.

The candidate is a generic shared-PHP local candidate only. It is not a production release or provider compatibility claim. Its recorded source commit predates the documentation-only commit that records this candidate; no runtime files changed after `a354b7cfc958f10db7103aa07dc276ff328949f7`.

### Follow-up quality results and remaining gates

- `php artisan test --compact --no-progress`: PASS — 342 passed, 1 skipped, 2,327 assertions; the skipped check requires a local SMTP capture service, and no email was sent.
- `npm run build`: PASS. Known public `/brand/certificate-pattern.png` and Cairo font references are intentionally resolved from `public` at runtime.
- `composer audit`, `composer audit --no-dev`, `npm audit`, `npm audit --omit=dev`, `composer validate --strict`, and `composer check-platform-reqs`: PASS; no dependency advisories, both audit suites returned zero.
- Candidate SHA-256 manifest: PASS — all 7,065 entries match; manifest file SHA-256 remains `C9B519A005B308CCE3FD353DF364ECA449F3F3B60A1C2D9C115D0BA98B19DB5B`. The runtime file set is unchanged from source commit `a354b7cfc958f10db7103aa07dc276ff328949f7`; HEAD `c0cc8a8` adds only documentation. All six compiled candidate assets match the latest source build.
- `vendor/bin/pint --test`: FAIL on pre-existing formatting findings across unchanged source files and retained release-candidate copies under `output/`. No PHP file changed in this follow-up; no broad formatting was applied. This is a reported repository-wide quality debt, not evidence of a regression in R4.
- `git diff --check` is recorded after the documentation update below.

The nine original mobile screenshots are mismatched to their named viewport dimensions; exact-size candidate screenshots and geometry/menu evidence supersede them. Browser viewport testing is not a physical-phone test. The three drafts remain outside CMS; no duplicate slug exists against the ten public production articles. Their covers are distinct generated WebP assets and their internal routes exist. Article 1 awaits coordinator review, article 2 privacy/legal review, and article 3 owner/privacy-policy review. Their Markdown contains no stored canonical field; the CMS should generate canonical `/knowledge/{slug}` only after an approved record is created. None was published or imported.

Before production release:

1. Keep the verified manual backup in its restricted locations and separately check whether Hostinger's scheduled weekly restore point becomes available; do not treat the manual snapshot as proof of Hostinger automation.
2. Confirm the live PHP runtime/extensions and Apache rewrite behavior at the deployment time; PHP 8.3.37/MariaDB 12.3.4 were matched in the local container test, while live request-path redirects still need host confirmation.
3. Approve migration/rollback order, then apply the additive migration only within a separately approved production window.
4. Obtain coordinator/privacy/owner review before deciding on any future publication of the three drafts; publishing is not part of this R4 package deployment.
5. Deploy only with the live `.env`, APP_KEY, storage, www rules, GA4/SMTP settings, R3 data and rollback artifacts preserved. Verify changed flows and public pages after the owner authorizes deployment.

The owner asked for Hibernate at the end. This report follows the explicit device policy in the approved R4 goal: the machine, browser and local preview are left running; no power-state or session-control command was issued.
