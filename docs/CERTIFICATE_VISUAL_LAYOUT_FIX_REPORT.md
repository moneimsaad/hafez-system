# Certificate Visual Layout Fix Report

**Date:** 2026-12-09
**Scope:** Local release-candidate visual verification only. No production connection, database update, certificate record update, or historical PDF regeneration was performed. The existing `hafez-hostinger-clean-20261209-r1` package was not replaced.

## Root cause

The saved release-candidate image `output/playwright/hostinger-clean-20261209/candidate-certificate-qa-download.png` shows the QR caption below the inner gold border and the issue date nearly touching that border. The preview and print images from the same earlier evidence set do not show the same footer position.

The source explains how this can happen:

- The footer is absolutely positioned using a fixed bottom offset. Screen, mobile, print, and print-measuring layouts use different offsets and page geometry.
- `fitCertificateContent()` previously compared the body bottom with the footer top, but never checked the actual QR caption, issue date, or certificate number against the inner frame. A footer child could therefore escape the frame even if the body fit check passed.
- Print uses a fixed A4 landscape sheet with different padding and footer measurements from the on-screen surface. The duplicate certificate rules in `app.css` and `certificate-shared.css` also need to stay synchronized.
- The header used `space-between`, but had no symmetric inline inset. Its children could sit visually too close to the inner frame in the older capture.

This is a layout-measurement and CSS-geometry issue. It is not evidence that html2canvas or jsPDF alone caused the displacement. A fresh pre-fix capture of the isolated test harness did not reproduce the old screenshot’s exact overflow, while that saved candidate image did; this inconsistency is recorded rather than presented as a deterministic reproduction. The revised layout adds a measured frame-safety guard for future viewport/font/layout differences.

## Changes made

- Added a runtime footer-boundary measurement in `resources/js/app.js`. It reads the inner frame inset and the rendered bottom of the QR, caption, date, and certificate number. If any visible footer text or image crosses the safe boundary, the footer is lifted by the measured amount before body fitting runs.
- Raised the screen/mobile footer baseline modestly and the print footer from 9 mm to 17 mm. This gives short certificates more balanced spacing and additional clearance without changing type sizes or compressing the content.
- Added 12 px of symmetric inline padding to the shared header row so the Arabic phrase and logo have balanced insets.
- Kept the matching declarations synchronized in `resources/css/app.css` and `resources/css/certificate-shared.css` because both participate in the current compiled cascade.
- Did not change the shared Blade template, Cairo fonts, logo, colors, ornament, QR data, certificate content, export libraries, or historical files.

## Visual test method

An isolated local browser harness used the release candidate’s rendered certificate HTML/assets and local fixture variants. The exact candidate screenshot values were reproduced in `reference-rc`; certificate 108 used the real existing display data and QR image rendered by the local application. Other cases changed only the isolated browser DOM; no database records were changed.

For each case, the browser captured the preview, clicked the actual `تحميل PDF` button and saved its downloaded PDF, then generated a separate Chromium Print-to-PDF file. Both PDFs were rendered to PNG and visually inspected against the preview.

| Case | Preview | Download PDF | Browser print PDF | Result |
|---|---|---|---|---|
| Release-candidate screenshot data (`CERT-20261209181816-8CA528D1`) | `reference-rc-preview.png` | `reference-rc-download.pdf` | `reference-rc-print.pdf` | Same displayed fields as the saved RC screenshot; caption/date now have frame clearance |
| Certificate 108 | `reference-108-preview.png` | `reference-108-download.pdf` | `reference-108-print.pdf` | QR caption, issue date, and number inside frame; Arabic readable |
| Short certificate | `short-preview.png` | `short-download.pdf` | `short-print.pdf` | No overlap; baseline design retained |
| Participation, no percentage | `participation-preview.png` | `participation-download.pdf` | `participation-print.pdf` | No missing-space artifact or overlap |
| Percentage shown | `percentage-preview.png` | `percentage-download.pdf` | `percentage-print.pdf` | Percentage and achievement text remain inside the body |
| Long student name | `long-student-preview.png` | `long-student-download.pdf` | `long-student-print.pdf` | Name wraps; no footer collision |
| Long competition name | `long-competition-preview.png` | `long-competition-download.pdf` | `long-competition-print.pdf` | Competition wraps within content area |
| Long level description | `long-level-preview.png` | `long-level-download.pdf` | `long-level-print.pdf` | Description remains within content area |

Every download and print PDF reported one A4 landscape page. Download dimensions were 841.89 × 595.28 pt; browser print dimensions were 841.92 × 594.96 pt. The small difference is Chromium page-box rounding. The logo, QR appearance, framing, and certificate typography remained intact in the inspected output.

## Before/after evidence

Each contact sheet has the before preview/download/print in the first row and the after set in the second row. Individual PNGs and PDFs are in `output/playwright/certificate-visual-layout-20261209/{before,after}/`.

- [Certificate 108 comparison](../output/playwright/certificate-visual-layout-20261209/after/reference-108-before-after-contact.png)
- [Short certificate comparison](../output/playwright/certificate-visual-layout-20261209/after/short-before-after-contact.png)
- [Participation comparison](../output/playwright/certificate-visual-layout-20261209/after/participation-before-after-contact.png)
- [Percentage comparison](../output/playwright/certificate-visual-layout-20261209/after/percentage-before-after-contact.png)
- [Long student name comparison](../output/playwright/certificate-visual-layout-20261209/after/long-student-before-after-contact.png)
- [Long competition comparison](../output/playwright/certificate-visual-layout-20261209/after/long-competition-before-after-contact.png)
- [Long level comparison](../output/playwright/certificate-visual-layout-20261209/after/long-level-before-after-contact.png)
- [Earlier release-candidate capture showing the original caption/date issue](../output/playwright/hostinger-clean-20261209/candidate-certificate-qa-download.png)
- [Reported release-candidate capture next to the actual post-fix download and print](../output/playwright/certificate-visual-layout-20261209/after/reference-rc-reported-issue-before-after.png)

## Checks

- `npm run build` — passed. Vite reported existing runtime-resolved local font/pattern asset notices; output completed successfully.
- `php artisan test --compact --filter=Certificate` — 30 tests passed, 314 assertions.
- `git diff --check` — passed; Git only reported CRLF normalization notices for the edited CSS files.
- Browser visual inspection — eight cases × preview/download/print inspected; no observed footer escape, text overlap, clipping, or extra page in the after set.
- QR decode — decoded from the actual downloaded and browser-printed PDFs after 300-DPI rendering with the already available local `jsQR` POC dependency. For certificate 108 and the matching release-candidate fixture, both PDFs returned the exact local verification URL and that route returned HTTP 200 with the same certificate ID. Evidence: `output/audit/certificate-visual-layout-20261209/qr-pdf-validation.json`. No external network request was made.

## Final verification update — 2026-12-09

- Added `tests/Browser/certificate-layout-regression.js`, a Playwright CLI regression that alters only the browser DOM for six representative variants, downloads each PDF through the real button, and measures the QR image, QR caption, footer text, issue date, serial, and header margins against the rendered inner frame in both screen and print media. It completed 12 geometry checks with zero failures and saved 12 output PDFs under `output/audit/certificate-visual-layout-20261209/regression/`.
- Re-run from the repository root with the local app on 8000: `playwright-cli -s=certificate-geometry-regression run-code --filename tests/Browser/certificate-layout-regression.js`.
- Full suite with a temporary SMTP capture bound only to `127.0.0.1:1025`: **317 passed, 2,117 assertions, zero failures, zero skips**. The captured `.test` message was locally MIME-decoded; no external message was sent. The capture service was stopped after the suite.
- `npm run build`, `composer audit` (zero advisories), `npm audit` (zero vulnerabilities), `composer validate --strict`, `composer check-platform-reqs`, and `git diff --check` passed.
- `vendor/bin/pint --test` was attempted repository-wide and reported pre-existing style drift across numerous unrelated PHP files under application, drafts, and output trees. No PHP source file was changed in this certificate fix, so no formatter changes were applied outside scope.
- `vendor/bin/pint --test --dirty` — passed for the changed-file set; there are no changed PHP files.
- Independent PDF QR results: four of four tested actual download/print outputs decoded to the exact local URL; each local verification page returned HTTP 200 and contained the expected identifier.

## Files changed and boundaries

- `resources/js/app.js`
- `resources/css/app.css`
- `resources/css/certificate-shared.css`
- `tests/Browser/certificate-layout-regression.js`
- `docs/CERTIFICATE_VISUAL_LAYOUT_FIX_REPORT.md`

The release-candidate directory, production, application database, historical PDFs, certificate IDs, and QR verification permissions were not modified. The application export path remains html2canvas + jsPDF; browser printing remains browser-native.

## Remaining limitation

The exact legacy screenshot condition was present in the saved RC artifact but did not recur in a fresh pre-fix harness capture with the same certificate text. The new footer guard enforces the frame boundary based on rendered geometry, and all after outputs passed inspection. QR decoding has since been independently verified from the actual PDFs, including a PDF downloaded from the newly packaged r2 candidate; details follow below.

## Final package verification — 9 December 2026

- Local source commit: `708a2af40b91baf878deab4ac346782897267c45` (`fix: keep certificate footer inside frame`). The working tree was clean at package creation; `SOURCE-REVISION.txt` records this exact revision.
- Candidate: `output/release-candidate/hafez-hostinger-clean-20261209-r2/`; r1 was retained. The package contains 6,697 payload files and `SHA256SUMS.txt` contains 6,697 entries. Every listed hash was rechecked successfully. Manifest-file SHA-256: `76BC46B35BB3F227843D8D6101F53A79219692D7B1A29E77D806C2B356D9B404`.
- Package audit found 10 approved article import records, 4 brand files, 3 Cairo font/license files, 8 built assets and 43 migrations. The candidate has no real `.env`, database dump, PDF, log, test/POC or Git metadata. Its importer retains the approved drafts-only behavior.
- The extracted candidate was copied to `output/audit/certificate-r2-runtime-isolated/` and served locally on `127.0.0.1:8041`; a test-only `.env` exists only in this runtime copy. The actual candidate page returned 200. The real `تحميل PDF` button downloaded certificate 108. The package download PDF is one A4 Landscape page (`841.89 × 595.28 pt`), rendered at 300 DPI to `3508 × 2481 px`, and was visually inspected: Arabic, logo, QR, inner/outer frame, footer and full certificate number are visible within the page.
- All 6,697 payload files in the extracted runtime were compared against the package checksum entries: zero missing files and zero hash mismatches. A live DOM geometry check on the r2 page measured the seven footer items against the inner gold frame; all were inside the safe boundary. The actual download PDF was visually checked separately from the earlier six-case regression suite.
- Independently decoded the QR from that package-generated PDF with the existing local `jsQR` dependency. It returned `http://127.0.0.1:8000/certificates/verify/CERT-20261205190657-231734D8`, matching the record identifier; both local verification routes on ports 8000 and 8041 returned HTTP 200 and showed that identifier. No external request was made. Evidence: `output/audit/certificate-visual-layout-20261209/r2-certificate-108-download.pdf`, adjacent PNG and `r2-package-validation.json`.
- The development database before/after read-only checks had the same certificate count (106), certificate 108 identity/date/path and state hash (`ba0c0c7cf73f0441b3528b9f0898f59912ae8fc0f4fd77ae538f22d31d4379cb`). The candidate runtime created no persistent PDF under `storage/app`.
- The earlier full-suite and build/audit results above remain applicable; no runtime source changed after the package was built. The requested documentation was committed separately after package creation, so it does not alter the package payload. No Hostinger or production access occurred.

The current candidate remains a locally verified, generic shared-PHP package, not a production deployment approval. Host capability checks and owner deployment authorization remain outstanding.
