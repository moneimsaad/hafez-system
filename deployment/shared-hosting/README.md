# Hafez System — Generic PHP Shared-Hosting Candidate

This is a local packaging profile for a PHP shared host. It does not identify or certify a provider, plan, account, PHP runtime, database, or production document root. The owner must confirm those facts before upload. Do not send credentials, `.env`, database dumps, uploaded documents, or certificates to this repository or chat.

## Build the local candidate

From the repository root in PowerShell:

```powershell
powershell -NoProfile -ExecutionPolicy Bypass -File deployment/shared-hosting/prepare-package.ps1
```

An existing output path is never overwritten. The script builds Composer production dependencies locally (`--no-dev`), includes the current Vite build and required public assets, rejects sensitive/test artifacts, and emits `SHA256SUMS.txt` plus a source revision record. It does not package `.env`, database contents, uploads, private certificates, test fixtures, documentation, `node_modules`, or Git metadata. Keep the candidate local until the host layout and migration procedure have been approved.

## Layout and host compatibility

The package contains the Laravel application beside `public/`. Its root `.htaccess` is a standard Apache rewrite profile that denies access to source/runtime directories and routes requests into `public/`. It requires a compatible Apache `mod_rewrite` configuration and permitted `.htaccess` overrides if the archive root is the document root. Both supplied Apache files preserve the Hafez canonical `www` to apex HTTPS redirect with request path and query string. If Hostinger already handles that redirect upstream, verify the actual redirect chain after deployment; do not replace or remove the active production rule blindly. A host configured to serve the package's `public/` directory directly should use that document root and its `public/.htaccess`; do not expose the application root. Nginx or a provider-specific web server requires an equivalent host configuration and is not certified by this package.

The ten knowledge covers are included under `storage/app/public/knowledge-preview/covers`, matching the paths stored by article records. After extraction, create Laravel's `public/storage` link with `php artisan storage:link` (or the host's supported equivalent), then request a known `/storage/knowledge-preview/covers/<slug>.webp` URL and confirm HTTP 200 before launch. The root rewrite profile now allows only public storage URLs through to `public/storage` while rejecting private/runtime subpaths. If the host does not allow a safe storage link, resolve an equivalent public-disk mapping and verify it on staging before publishing articles; do not assume the files in `public/knowledge-preview` are the active URLs.

Before deployment, confirm the real PHP version/extensions, MySQL/MariaDB version and InnoDB engines, memory/time limits, writable Laravel directories, private filesystem, TLS mail egress, public storage rules, upload method/limits and restore capabilities. Do not infer these from local tests or from a domain suffix.

## Backup, migrations, certificates and rollback

Before any deployment, preserve the current application files, production `.env`, database export, uploaded files, historical certificate PDFs, storage directories and current frontend assets. Verify the backup can be restored in a separate location. Compare production migration history and schema with the included `database/migrations`; never replay all migrations or overwrite the production database. The certificate QR and presentation Snapshot migrations are nullable and local tests verify they preserve existing rows, but production remains unverified. Plan only the required schema delta after staging review.

Historical certificates must remain unchanged until an approved migration is performed. The local `hafez:migrate-legacy-certificates` command is included for environments with authorized CLI access and requires a separately verified database/PDF backup. On a host without CLI, use an owner-reviewed manual procedure on staging, with per-file SHA-256 verification, collision/missing-file stop conditions, private authorized downloads, old-URL denial, resume checks and tested rollback. Do not rely on Apache rules alone; verify behavior on the actual host. No migration is performed by the package builder.

## Manifest verification

The package contains:

- Laravel runtime source, bootstrap/configuration, language and routes, plus the guarded legacy-certificate migration command.
- All database migrations, the safe non-overwriting `AdminUserSeeder`, and `ImportApprovedKnowledgeArticlesSeeder` plus its ten-record content-only JSON. The general and QA seeders, QA commands and factories are omitted. The content importer always creates drafts, skips existing slugs unchanged, leaves `author_id`/`created_by` null and verifies the cover SHA-256 before inserting.
- Composer lockfile and production-only `vendor` dependencies.
- Vite manifest/chunks, `public/brand`, and `public/fonts` (including Cairo, logo, site mark and certificate motif).
- Ten public article covers in `storage/app/public/knowledge-preview/covers`; other uploaded/private storage remains excluded. The deployment must create and verify the public storage link.
- Writable storage/cache/session directories and required `.gitignore` placeholders.
- Apache root and Laravel public access files.

It excludes credentials, real environment files, local databases/SQL dumps, logs, PDFs, private/uploaded files, tests, QA seeders, POC files, audit evidence, Git, `node_modules`, and other development dependencies. It contains only a placeholder-only `.env.example` and the two operational Hostinger/bootstrap guides; audit reports and other documentation stay outside the runtime payload. Recompute every entry in `SHA256SUMS.txt` after transfer using a trusted local tool; do not modify the candidate in place. This is a candidate-integrity check, not deployment authorization.
