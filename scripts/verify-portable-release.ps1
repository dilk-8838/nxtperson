<#
.SYNOPSIS
  Clean Portable Installation Rehearsal (Windows PowerShell 5.1 compatible).
  Copies the exact manifest-defined public source candidate into a disposable %TEMP% directory,
  validates all required files/dirs and forbidden-file absences BEFORE dependency installation,
  installs locked dependencies (composer install + npm ci), migrates a fresh disposable SQLite DB,
  runs Vite build, Blade cache, route registration, integrity check, and full PHPUnit.
  Original workspace and live DB remain completely untouched.
#>
param(
    [string]$ManifestPath = 'scripts\publication-manifest.json',
    [string]$KeepTemp = ''
)

$ErrorActionPreference = 'Stop'
if (-not (Test-Path -LiteralPath $ManifestPath)) { throw "Manifest not found: $ManifestPath" }
$manifest = Get-Content -LiteralPath $ManifestPath -Raw | ConvertFrom-Json

$cand = Join-Path $env:TEMP ('nxt_portable_cand_' + [guid]::NewGuid().ToString('N').Substring(0, 8))
New-Item -ItemType Directory -Path $cand -Force | Out-Null

$verdict = 'PASS'
$stepFail = ''

function Assert-Exit {
    param([string]$Step)
    if ($LASTEXITCODE -ne 0) {
        $script:verdict = 'FAILED'
        $script:stepFail = "$Step exited with $LASTEXITCODE"
        throw $script:stepFail
    }
}

function Test-Forbidden {
    param([string]$RelPath)
    $norm = ($RelPath -replace '\\', '/').Trim()
    foreach ($pat in $manifest.forbidden_patterns) {
        if ($norm -match $pat) { return $pat }
    }
    return $null
}

$origDir = Get-Location
$liveDbPath = Join-Path $origDir.Path 'database\database.sqlite'
$liveDbBefore = $null
if (Test-Path -LiteralPath $liveDbPath) {
    $li = Get-Item -LiteralPath $liveDbPath
    $liveDbBefore = @{ Hash = (Get-FileHash -LiteralPath $liveDbPath -Algorithm SHA256).Hash; Size = $li.Length; Mtime = $li.LastWriteTime.ToString('o') }
}
$activeServers = @(Get-Process -Name 'php', 'node' -ErrorAction SilentlyContinue | Select-Object -Property Name, Id, StartTime)
$origDbConn = $env:DB_CONNECTION
$origDbDatabase = $env:DB_DATABASE
$origDbUrl = $env:DB_URL
$origConfigCache = $env:APP_CONFIG_CACHE
$origSessionDriver = $env:SESSION_DRIVER
$origCacheStore = $env:CACHE_STORE
$origQueueConn = $env:QUEUE_CONNECTION
try {
    Write-Host "=== PORTABLE RELEASE VERIFICATION ==="
    if ($activeServers.Count -gt 0) {
        Write-Host "NOTE: Active php/node processes detected ($($activeServers.Count)) — not stopped. Concurrent browser writes may change live DB hash independently of this isolated run." -ForegroundColor Yellow
    }
    if ($liveDbBefore) {
        Write-Host "Live DB baseline (read-only): size=$($liveDbBefore.Size) mtime=$($liveDbBefore.Mtime) sha256=$($liveDbBefore.Hash)"
    }
    Write-Host "Building isolated candidate at: $cand"

    # 1. Copy Git-tracked files (excluding forbidden patterns & missing deleted files)
    $tracked = git ls-files
    if ($LASTEXITCODE -ne 0) { throw 'git ls-files failed' }
    $copiedCount = 0
    foreach ($f in $tracked) {
        $norm = ($f -replace '\\', '/').Trim()
        if ($null -ne (Test-Forbidden $norm)) { continue }
        if (-not (Test-Path -LiteralPath $norm -PathType Leaf)) { continue }
        $dest = Join-Path $cand ($norm -replace '/', '\')
        $ddir = Split-Path -Parent $dest
        if (-not (Test-Path -LiteralPath $ddir)) { New-Item -ItemType Directory -Path $ddir -Force | Out-Null }
        Copy-Item -LiteralPath $norm -Destination $dest -Force
        $copiedCount++
    }

    # 2. Overlay explicit manifest include_paths (approved modified/untracked files)
    $overlayCount = 0
    foreach ($f in $manifest.include_paths) {
        $norm = ($f -replace '\\', '/').Trim()
        $hit = Test-Forbidden $norm
        if ($null -ne $hit) {
            throw "FORBIDDEN path in manifest include_paths matched '$hit': $norm"
        }
        if (-not (Test-Path -LiteralPath $norm -PathType Leaf)) { continue }
        $dest = Join-Path $cand ($norm -replace '/', '\')
        $ddir = Split-Path -Parent $dest
        if (-not (Test-Path -LiteralPath $ddir)) { New-Item -ItemType Directory -Path $ddir -Force | Out-Null }
        Copy-Item -LiteralPath $norm -Destination $dest -Force
        $overlayCount++
    }

    # 3. Create required Laravel writable directories
    $writableDirs = @(
        'bootstrap\cache',
        'storage\app\private',
        'storage\app\public',
        'storage\framework\cache\data',
        'storage\framework\cache\locks',
        'storage\framework\sessions',
        'storage\framework\testing',
        'storage\framework\views',
        'storage\logs'
    )
    foreach ($d in $writableDirs) {
        New-Item -ItemType Directory -Path (Join-Path $cand $d) -Force | Out-Null
    }

    Write-Host "Candidate populated: $copiedCount tracked + $overlayCount manifest overlays"

    # 4. Pre-install required-file & directory validation (collects ALL missing items before failing)
    $requiredFiles = @(
        '.env.example',
        'artisan',
        'composer.json',
        'composer.lock',
        'package.json',
        'package-lock.json',
        'vite.config.js',
        'phpunit.xml',
        'bootstrap\app.php',
        'public\index.php'
    )
    $requiredDirs = @(
        'app',
        'config',
        'routes',
        'resources',
        'database\migrations',
        'tests',
        'public\images'
    ) + $writableDirs

    $missingItems = New-Object System.Collections.Generic.List[string]
    foreach ($rf in $requiredFiles) {
        if (-not (Test-Path -LiteralPath (Join-Path $cand $rf) -PathType Leaf)) {
            $missingItems.Add("FILE: $rf")
        }
    }
    foreach ($rd in $requiredDirs) {
        if (-not (Test-Path -LiteralPath (Join-Path $cand $rd) -PathType Container)) {
            $missingItems.Add("DIR: $rd")
        }
    }
    if ($missingItems.Count -gt 0) {
        Write-Host "Missing required candidate items ($($missingItems.Count)):" -ForegroundColor Red
        foreach ($m in $missingItems) { Write-Host "  - $m" -ForegroundColor Red }
        throw "Candidate missing $($missingItems.Count) required item(s): $($missingItems -join ', ')"
    }

    # 5. Forbidden-file absence check BEFORE copying .env.example -> .env
    $forbiddenHits = New-Object System.Collections.Generic.List[string]
    foreach ($bad in @('.env', '.env.local', '.env.production', '.env.backup', 'bootstrap\cache\config.php', 'database\database.sqlite')) {
        if (Test-Path -LiteralPath (Join-Path $cand $bad)) {
            $forbiddenHits.Add($bad)
        }
    }
    $candSqlite = Get-ChildItem -LiteralPath $cand -Recurse -File -Filter '*.sqlite*' -ErrorAction SilentlyContinue
    foreach ($sf in $candSqlite) {
        $forbiddenHits.Add($sf.FullName.Substring($cand.Length).TrimStart('\'))
    }
    if ($forbiddenHits.Count -gt 0) {
        throw "Aborting: forbidden file(s) leaked into candidate: $($forbiddenHits -join ', ')"
    }

    Write-Host "Pre-install checks passed: all required files/dirs present, zero forbidden files."

    # 6. Install locked dependencies and verify build, migrations, integrity, and full PHPUnit
    Set-Location -LiteralPath $cand
    Copy-Item -LiteralPath '.env.example' -Destination '.env' -Force
    $freshDb = Join-Path $cand 'database\disposable_rehearsal.sqlite'
    if ($liveDbBefore -and ([System.IO.Path]::GetFullPath($freshDb) -ieq [System.IO.Path]::GetFullPath($liveDbPath))) {
        throw 'CRITICAL: Disposable DB resolved to live workspace database.'
    }
    New-Item -ItemType File -Path $freshDb -Force | Out-Null

    $env:DB_CONNECTION = 'sqlite'
    $env:DB_DATABASE = $freshDb
    $env:DB_URL = ''
    $env:APP_CONFIG_CACHE = ''
    $env:SESSION_DRIVER = 'array'
    $env:CACHE_STORE = 'array'
    $env:QUEUE_CONNECTION = 'sync'

    composer install --no-interaction --prefer-dist; Assert-Exit 'composer install'
    npm ci --ignore-scripts; Assert-Exit 'npm ci'
    php artisan key:generate --force; Assert-Exit 'key:generate'

    php artisan migrate --force --no-interaction; Assert-Exit 'migrate'
    php artisan route:list --except-vendor | Out-Null; Assert-Exit 'route:list'
    npm run build; Assert-Exit 'npm run build'
    if (-not (Test-Path -LiteralPath 'public\build\manifest.json' -PathType Leaf)) { throw 'Vite manifest missing' }
    php artisan view:cache; Assert-Exit 'view:cache'
    php -r "`$p=new PDO('sqlite:' . getenv('DB_DATABASE')); `$ic=`$p->query('PRAGMA integrity_check')->fetchAll(PDO::FETCH_COLUMN); if (count(`$ic)!==1 || `$ic[0]!=='ok') exit(2); if (count(`$p->query('PRAGMA foreign_key_check')->fetchAll())!==0) exit(3);"
    Assert-Exit 'SQLite integrity & FK check'

    php -d memory_limit=512M vendor\bin\phpunit --do-not-cache-result; Assert-Exit 'Full PHPUnit'
    Write-Host "PORTABLE RELEASE VERDICT: $verdict" -ForegroundColor Green
    exit 0
}
catch {
    Write-Host "PORTABLE RELEASE VERDICT: FAILED ($($_.Exception.Message))" -ForegroundColor Red
    exit 1
}
finally {
    $env:DB_CONNECTION = $origDbConn
    $env:DB_DATABASE = $origDbDatabase
    $env:DB_URL = $origDbUrl
    $env:APP_CONFIG_CACHE = $origConfigCache
    $env:SESSION_DRIVER = $origSessionDriver
    $env:CACHE_STORE = $origCacheStore
    $env:QUEUE_CONNECTION = $origQueueConn
    Set-Location -LiteralPath $origDir
    if ($liveDbBefore -and (Test-Path -LiteralPath $liveDbPath)) {
        $la = Get-Item -LiteralPath $liveDbPath
        $liveHashAfter = (Get-FileHash -LiteralPath $liveDbPath -Algorithm SHA256).Hash
        if ($liveHashAfter -ne $liveDbBefore.Hash) {
            Write-Host "WARNING: Live DB hash changed externally during run (before=$($liveDbBefore.Hash) after=$liveHashAfter size=$($la.Length) mtime=$($la.LastWriteTime.ToString('o')). Active php/node processes=$($activeServers.Count)). Portable run remained isolated." -ForegroundColor Yellow
        } else {
            Write-Host "Live DB unchanged: $liveHashAfter"
        }
    }
    if (-not $KeepTemp -and (Test-Path -LiteralPath $cand)) {
        Remove-Item -LiteralPath $cand -Recurse -Force -ErrorAction SilentlyContinue
    }
}
