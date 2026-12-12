[CmdletBinding()]
param(
    [string] $OutputDirectory = ("output\release-candidate\hafez-shared-php-" + (Get-Date -Format 'yyyyMMdd-HHmmss')),
    [string] $RootHtaccessSource
)

$ErrorActionPreference = 'Stop'
$repoRoot = (Resolve-Path (Join-Path $PSScriptRoot '..\..')).Path
if ([string]::IsNullOrWhiteSpace($RootHtaccessSource)) {
    $RootHtaccessSource = Join-Path $PSScriptRoot 'root.htaccess'
}
$target = [System.IO.Path]::GetFullPath((Join-Path $repoRoot $OutputDirectory))
$repoPrefix = $repoRoot.TrimEnd('\') + '\'

if (-not $target.StartsWith($repoPrefix, [System.StringComparison]::OrdinalIgnoreCase)) {
    throw 'Output directory must stay inside the repository workspace.'
}
if (Test-Path -LiteralPath $target) {
    throw "Output directory already exists; choose a new empty directory: $target"
}

function Copy-TreeContents([string] $Source, [string] $Destination) {
    if (-not (Test-Path -LiteralPath $Source -PathType Container)) {
        throw "Required source directory is missing: $Source"
    }
    New-Item -ItemType Directory -Path $Destination -Force | Out-Null
    Get-ChildItem -LiteralPath $Source -Force | Copy-Item -Destination $Destination -Recurse -Force
}

function Assert-TreeMatches([string] $Source, [string] $Destination, [string] $Label) {
    $sourceFiles = @(Get-ChildItem -LiteralPath $Source -File -Recurse | ForEach-Object { $_.FullName.Substring($Source.TrimEnd('\').Length + 1) } | Sort-Object)
    $targetFiles = @(Get-ChildItem -LiteralPath $Destination -File -Recurse | ForEach-Object { $_.FullName.Substring($Destination.TrimEnd('\').Length + 1) } | Sort-Object)
    if (($sourceFiles -join "`n") -cne ($targetFiles -join "`n")) {
        throw "$Label file list differs from source."
    }
    foreach ($relative in $sourceFiles) {
        $sourceHash = (Get-FileHash -LiteralPath (Join-Path $Source $relative) -Algorithm SHA256).Hash
        $targetHash = (Get-FileHash -LiteralPath (Join-Path $Destination $relative) -Algorithm SHA256).Hash
        if ($sourceHash -cne $targetHash) {
            throw "$Label file changed while copying: $relative"
        }
    }
}

function Assert-RequiredFile([string] $Path) {
    if (-not (Test-Path -LiteralPath $Path -PathType Leaf)) {
        throw "Required release file is missing: $Path"
    }
}

# Validate the build and all user-visible local assets before creating output.
foreach ($path in @(
    'artisan', 'composer.json', 'composer.lock', 'bootstrap\app.php', 'bootstrap\providers.php',
    'public\index.php', 'public\.htaccess', 'public\build\manifest.json',
    'public\brand\hafez-community-mark.png', 'public\brand\hafez-community-mark-256.png', 'public\brand\hafez-system-approved-lockup.jpg',
    'public\brand\certificate-pattern.png', 'public\fonts\cairo\Cairo-Regular.ttf',
    'public\fonts\cairo\Cairo-Bold.ttf', 'public\fonts\cairo\OFL.txt', 'database\seeders\AdminUserSeeder.php',
    'database\seeders\ImportApprovedKnowledgeArticlesSeeder.php', 'database\seeders\data\knowledge_articles.json',
    'config\platform_admin.php', '.env.example',
    'docs\HOSTINGER_DEPLOYMENT_GUIDE.md', 'docs\PRODUCTION_BOOTSTRAP_AND_CONTENT_IMPORT.md'
)) {
    Assert-RequiredFile (Join-Path $repoRoot $path)
}
Assert-RequiredFile $RootHtaccessSource
$rootHtaccess = Get-Content -LiteralPath $RootHtaccessSource -Raw
if ($rootHtaccess -notmatch '(?m)^\s*RewriteRule\s+\^public\(\?:/\|\$\)\s+-\s+\[L\]') {
    throw 'Root Apache rules must stop rewriting the internal public/ path to prevent a rewrite loop.'
}

$viteManifestPath = Join-Path $repoRoot 'public\build\manifest.json'
$viteManifest = Get-Content -LiteralPath $viteManifestPath -Raw | ConvertFrom-Json
$manifestPaths = foreach ($entry in $viteManifest.PSObject.Properties.Value) {
    @($entry.file) + @($entry.css) + @($entry.assets) | Where-Object { $_ }
}
foreach ($asset in $manifestPaths | Sort-Object -Unique) {
    Assert-RequiredFile (Join-Path (Join-Path $repoRoot 'public\build') ($asset -replace '/', '\'))
}
if (-not ($viteManifest.PSObject.Properties.Name -contains 'resources/js/app.js') -or
    -not ($viteManifest.PSObject.Properties.Name -contains 'resources/css/app.css') -or
    -not ($viteManifest.PSObject.Properties.Name -match 'html2canvas') -or
    -not ($viteManifest.PSObject.Properties.Name -match 'jspdf')) {
    throw 'Vite manifest is missing the application, stylesheet, or locally built certificate export chunks.'
}

New-Item -ItemType Directory -Path $target | Out-Null

# Runtime application source. QA commands and seeders are intentionally excluded.
Copy-TreeContents (Join-Path $repoRoot 'app') (Join-Path $target 'app')
# Keep the real legacy migration command, but do not ship destructive or
# development-only QA commands in the production runtime payload.
foreach ($command in @('CleanupQaDemo.php', 'SeedQaDemo.php', 'VerifyCompetitionLevelSync.php')) {
    $excludedCommand = Join-Path $target "app\Console\Commands\$command"
    if (Test-Path -LiteralPath $excludedCommand -PathType Leaf) {
        Remove-Item -LiteralPath $excludedCommand -Force
    }
}
foreach ($directory in @('config', 'lang', 'routes')) {
    Copy-TreeContents (Join-Path $repoRoot $directory) (Join-Path $target $directory)
}
New-Item -ItemType Directory -Path (Join-Path $target 'bootstrap') -Force | Out-Null
foreach ($file in @('app.php', 'providers.php')) {
    Copy-Item -LiteralPath (Join-Path $repoRoot "bootstrap\$file") -Destination (Join-Path $target 'bootstrap') -Force
}
New-Item -ItemType Directory -Path (Join-Path $target 'bootstrap\cache') -Force | Out-Null
Set-Content -LiteralPath (Join-Path $target 'bootstrap\cache\.gitignore') -Value '*' -Encoding ascii

Copy-TreeContents (Join-Path $repoRoot 'database\migrations') (Join-Path $target 'database\migrations')
# Keep only explicit owner-controlled bootstrap commands. DatabaseSeeder and
# synthetic QA seeders are not part of the runtime package.
$seederDestination = Join-Path $target 'database\seeders'
New-Item -ItemType Directory -Path $seederDestination -Force | Out-Null
foreach ($seeder in @('AdminUserSeeder.php', 'ImportApprovedKnowledgeArticlesSeeder.php')) {
    Copy-Item -LiteralPath (Join-Path $repoRoot "database\seeders\$seeder") -Destination $seederDestination -Force
}
Copy-TreeContents (Join-Path $repoRoot 'database\seeders\data') (Join-Path $seederDestination 'data')
Copy-Item -LiteralPath (Join-Path $repoRoot 'config\platform_admin.php') -Destination (Join-Path $target 'config') -Force
Copy-TreeContents (Join-Path $repoRoot 'resources\views') (Join-Path $target 'resources\views')

New-Item -ItemType Directory -Path (Join-Path $target 'public') -Force | Out-Null
foreach ($file in @('index.php', '.htaccess', 'favicon.ico')) {
    $source = Join-Path $repoRoot "public\$file"
    if (Test-Path -LiteralPath $source -PathType Leaf) {
        Copy-Item -LiteralPath $source -Destination (Join-Path $target 'public') -Force
    } elseif ($file -ne 'favicon.ico') {
        throw "Required public entry file is missing: public\$file"
    }
}
foreach ($directory in @('build', 'brand', 'fonts')) {
    Copy-TreeContents (Join-Path $repoRoot "public\$directory") (Join-Path $target "public\$directory")
    Assert-TreeMatches (Join-Path $repoRoot "public\$directory") (Join-Path $target "public\$directory") "public/$directory"
}

# Knowledge article covers are local runtime assets used by the public cards
# and article pages. Keep their complete set in sync with the source tree.
$knowledgeCoverSource = Join-Path $repoRoot 'public\knowledge-preview\covers'
$knowledgeCovers = @(Get-ChildItem -LiteralPath $knowledgeCoverSource -File -Filter '*.webp')
if ($knowledgeCovers.Count -ne 13) {
    throw "Expected 13 local WebP knowledge covers (12 imported articles and one privacy-draft cover); found $($knowledgeCovers.Count)."
}

foreach ($file in @('artisan', 'composer.json', 'composer.lock', '.env.example')) {
    Copy-Item -LiteralPath (Join-Path $repoRoot $file) -Destination $target -Force
}
Copy-Item -LiteralPath (Join-Path $repoRoot 'docs\HOSTINGER_DEPLOYMENT_GUIDE.md') -Destination (Join-Path $target 'HOSTINGER-DEPLOYMENT-GUIDE.md') -Force
Copy-Item -LiteralPath (Join-Path $repoRoot 'docs\PRODUCTION_BOOTSTRAP_AND_CONTENT_IMPORT.md') -Destination (Join-Path $target 'PRODUCTION-BOOTSTRAP-AND-CONTENT-IMPORT.md') -Force
Copy-Item -LiteralPath $RootHtaccessSource -Destination (Join-Path $target '.htaccess') -Force

# Writable runtime locations start empty; local uploads, logs, caches, and PDFs
# are never copied from the working tree.
foreach ($relative in @(
    'storage\app\private', 'storage\app\public', 'storage\framework\cache\data',
    'storage\framework\sessions', 'storage\framework\views', 'storage\logs'
)) {
    $path = Join-Path $target $relative
    New-Item -ItemType Directory -Path $path -Force | Out-Null
    Set-Content -LiteralPath (Join-Path $path '.gitignore') -Value '*' -Encoding ascii
}

# Article records store cover paths on Laravel's public disk, which resolves
# them under /storage/... after `php artisan storage:link` is created on-host.
$knowledgeCoverDestination = Join-Path $target 'storage\app\public\knowledge-preview\covers'
Copy-TreeContents $knowledgeCoverSource $knowledgeCoverDestination
Assert-TreeMatches $knowledgeCoverSource $knowledgeCoverDestination 'storage/app/public/knowledge-preview/covers'

# Install runtime-only PHP packages into the candidate. Node.js and node_modules
# are build-time only and are never copied.
& composer install --working-dir=$target --no-dev --prefer-dist --no-interaction --no-progress
if ($LASTEXITCODE -ne 0) { throw 'Composer production install failed.' }
& composer check-platform-reqs --working-dir=$target --no-dev
if ($LASTEXITCODE -ne 0) { throw 'Candidate Composer platform requirements failed locally.' }
& composer audit --working-dir=$target --no-dev --no-interaction
if ($LASTEXITCODE -ne 0) { throw 'Candidate contains production Composer security advisories.' }

# Explicitly reject local data, secrets, personal certificates, tests and tools.
$forbiddenTopLevel = @('.git', 'node_modules', 'tests', 'output', 'docs', '.playwright-cli', 'database\factories') | Where-Object {
    Test-Path -LiteralPath (Join-Path $target $_)
}
$forbiddenFiles = Get-ChildItem -LiteralPath $target -Force -Recurse -File | Where-Object {
    ($_.Name -match '^\.env(?:\.|$)' -and $_.Name -cne '.env.example') -or $_.Name -in @('auth.json', 'DatabaseSeeder.php', 'HafezQaSeeder.php', 'CleanupQaDemo.php', 'SeedQaDemo.php', 'VerifyCompetitionLevelSync.php') -or
        $_.Extension.ToLowerInvariant() -in @('.sqlite', '.db', '.sql', '.dump', '.pdf', '.log', '.key', '.pem', '.p12', '.pfx')
}
$seedersDirectory = Join-Path $target 'database\seeders'
$allowedSeeders = @('AdminUserSeeder.php', 'ImportApprovedKnowledgeArticlesSeeder.php')
$allowedSeederPaths = @('AdminUserSeeder.php', 'ImportApprovedKnowledgeArticlesSeeder.php', 'data\knowledge_articles.json')
$unexpectedSeeders = @(Get-ChildItem -LiteralPath $seedersDirectory -File -Recurse | Where-Object {
    $relativePath = $_.FullName.Substring($seedersDirectory.Length + 1)
    $relativePath -notin $allowedSeederPaths
})
$seeders = @(Get-ChildItem -LiteralPath $seedersDirectory -File)
$bootstrapData = Join-Path $seedersDirectory 'data\knowledge_articles.json'
if ($unexpectedSeeders.Count -gt 0 -or $seeders.Count -ne 2 -or -not (Test-Path -LiteralPath $bootstrapData -PathType Leaf)) {
    throw 'Candidate must include only the explicit Platform Admin provisioner and approved draft-article importer/data.'
}
$articleBootstrap = Get-Content -LiteralPath $bootstrapData -Raw | ConvertFrom-Json
$articleSlugs = @($articleBootstrap.articles | ForEach-Object { $_.slug })
if ($articleSlugs.Count -ne 12 -or @($articleSlugs | Sort-Object -Unique).Count -ne 12) {
    throw "Candidate must include twelve unique approved knowledge article records; found $($articleSlugs.Count)."
}
if ($forbiddenTopLevel -or $forbiddenFiles) {
    $badPaths = @($forbiddenTopLevel) + @($forbiddenFiles | ForEach-Object { $_.FullName })
    throw "Candidate contains excluded data or tools: $($badPaths -join ', ')"
}

$secretPattern = '(?im)-----BEGIN (?:RSA |EC |OPENSSH )?PRIVATE KEY-----|\bAKIA[0-9A-Z]{16}\b|\b(?:ghp_|github_pat_|xox[baprs]-)[A-Za-z0-9_-]{20,}\b|^\s*(?:APP_KEY|DB_PASSWORD|MAIL_PASSWORD|SMTP_PASSWORD|AWS_SECRET_ACCESS_KEY|GOOGLE_API_KEY|GITHUB_TOKEN)\s*=\s*(?!\$|<|your[_-]|change[_-]?me|placeholder)[^\r\n#]{8,}'
$scanRoots = @('app', 'bootstrap', 'config', 'database\migrations', 'database\seeders', 'lang', 'resources\views', 'routes', 'public\build')
$textExtensions = @('.php', '.js', '.mjs', '.css', '.html', '.json', '.xml', '.txt', '.htaccess', '.conf', '.yml', '.yaml')
foreach ($relativeRoot in $scanRoots) {
    Get-ChildItem -LiteralPath (Join-Path $target $relativeRoot) -File -Recurse | Where-Object { $_.Extension.ToLowerInvariant() -in $textExtensions } | ForEach-Object {
        $content = Get-Content -LiteralPath $_.FullName -Raw -ErrorAction Stop
        if ($content -match $secretPattern) {
            throw "Candidate secret-pattern scan failed: $($_.FullName)"
        }
    }
}

# Preserve the exact source revision and indicate whether the package came from
# an uncommitted working tree; payload hashes remain the authoritative identity.
$revision = (& git -C $repoRoot rev-parse HEAD).Trim()
$dirty = [bool](& git -C $repoRoot status --porcelain)
$sourceNote = @(
    'Hafez System shared PHP candidate source record',
    "Git revision: $revision",
    "Working tree dirty at build: $dirty",
    "Built from local tree at: $(Get-Date -Format 'yyyy-MM-dd HH:mm:ss K')"
)
Set-Content -LiteralPath (Join-Path $target 'SOURCE-REVISION.txt') -Value $sourceNote -Encoding utf8

$releaseManifest = @'
Hafez System — Generic PHP shared-hosting release candidate

This is a locally verified payload, not approval for any provider or production upload.
The host, plan, document root, PHP/extensions, database engine, permissions, rewrite rules,
private storage, email egress, backup/restore and legacy certificate protection are unverified.
Keep the current production .env, database, uploaded files, historical certificates, storage
contents, and existing frontend assets backed up and preserved. Never overwrite them blindly.

The package includes a placeholder-only .env.example and Hostinger deployment/bootstrap instructions, all Laravel application source and migrations, the explicit, non-overwriting AdminUserSeeder,
and the conflict-safe article importer with twelve approved article records that are always inserted as drafts,
Composer production dependencies, Vite build assets, public/brand, public/fonts and thirteen local
knowledge covers (twelve article covers plus the non-published privacy-draft cover) at storage/app/public/knowledge-preview/covers (served through the Laravel public
storage link), plus otherwise empty writable runtime directories. It excludes secrets, real environment files, databases, SQL dumps,
uploads, PDFs/certificates, logs, tests, QA fixtures, docs, Git metadata, node_modules and dev tools.

Verify SHA256SUMS.txt after every copy. Do not use this candidate until the real hosting layout
and migration/rollback procedure have been reviewed and approved by the owner.
'@
Set-Content -LiteralPath (Join-Path $target 'RELEASE-MANIFEST.txt') -Value $releaseManifest -Encoding utf8

# Manifest every candidate payload file, then independently verify every entry.
$filesToHash = Get-ChildItem -LiteralPath $target -Force -File -Recurse | Where-Object { $_.Name -ne 'SHA256SUMS.txt' } | Sort-Object FullName
$checksumLines = foreach ($file in $filesToHash) {
    $relative = $file.FullName.Substring($target.Length + 1).Replace('\', '/')
    "$(Get-FileHash -LiteralPath $file.FullName -Algorithm SHA256 | Select-Object -ExpandProperty Hash)  $relative"
}
Set-Content -LiteralPath (Join-Path $target 'SHA256SUMS.txt') -Value $checksumLines -Encoding ascii

$verified = 0
foreach ($line in Get-Content -LiteralPath (Join-Path $target 'SHA256SUMS.txt')) {
    if ($line -notmatch '^([A-F0-9]{64})  (.+)$') { throw 'SHA-256 manifest has a malformed entry.' }
    $expected = $Matches[1]
    $relativePath = $Matches[2].Replace('/', '\')
    $filePath = Join-Path $target $relativePath
    if (-not (Test-Path -LiteralPath $filePath -PathType Leaf)) { throw "Manifest file is missing: $relativePath" }
    if ((Get-FileHash -LiteralPath $filePath -Algorithm SHA256).Hash -cne $expected) { throw "Manifest hash mismatch: $relativePath" }
    $verified++
}
if ($verified -ne $filesToHash.Count) { throw 'Manifest entry count does not match candidate payload.' }

Write-Output "Candidate prepared and verified: $target"
Write-Output "Payload files (excluding SHA256SUMS.txt): $verified"
Write-Output "Payload bytes: $((Get-ChildItem -LiteralPath $target -File -Recurse | Measure-Object -Property Length -Sum).Sum)"
Write-Output "Included runtime assets: public/brand, public/fonts, public/build, storage/app/public/knowledge-preview/covers (13 WebP files)"
Write-Output "Included bootstrap: safe Platform Admin provisioner and twelve-article draft importer (no user data)"
Write-Output "No production host was contacted; no deployment was performed."
