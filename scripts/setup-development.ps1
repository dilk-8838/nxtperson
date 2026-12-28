<#
.SYNOPSIS
  Safe local development setup script for NxtPerson Private Limited.
.DESCRIPTION
  Installs locked dependencies (composer install, npm ci), creates .env only if
  missing, and optionally initializes a brand-new disposable SQLite database
  when -InitFreshDatabase is explicitly passed. NEVER resets, wipes, or
  migrates an existing database.
#>
[CmdletBinding()]
param(
    [switch]$CheckOnly,
    [switch]$InitFreshDatabase,
    [switch]$SkipBuild
)

$ErrorActionPreference = 'Stop'
$scriptDir = Split-Path -Parent $MyInvocation.MyCommand.Path
$repoRoot = Resolve-Path (Join-Path $scriptDir '..')
Set-Location -LiteralPath $repoRoot

Write-Host "=== NxtPerson Safe Development Setup ===" -ForegroundColor Cyan
Write-Host "Repo root: $repoRoot"

& (Join-Path $scriptDir 'verify-environment.ps1')
if ($LASTEXITCODE -ne 0) {
    Write-Host "Prerequisite check failed. Aborting setup." -ForegroundColor Red
    exit 1
}

if ($CheckOnly) {
    Write-Host "CheckOnly mode complete. No files or databases were modified." -ForegroundColor Green
    exit 0
}

Write-Host "`n[1/5] Installing locked PHP dependencies (composer.lock)..." -ForegroundColor Cyan
composer install --no-interaction --prefer-dist
if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }

Write-Host "`n[2/5] Installing locked Node dependencies (package-lock.json)..." -ForegroundColor Cyan
npm ci --ignore-scripts
if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }

Write-Host "`n[3/5] Preparing local .env..." -ForegroundColor Cyan
$envPath = Join-Path $repoRoot '.env'
$envExample = Join-Path $repoRoot '.env.example'
if (Test-Path -LiteralPath $envPath) {
    Write-Host "[SKIP] Existing .env preserved." -ForegroundColor Yellow
} else {
    Copy-Item -LiteralPath $envExample -Destination $envPath
    Write-Host "[OK]   Created .env from .env.example." -ForegroundColor Green
    php artisan key:generate --no-interaction
    if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }
}

Write-Host "`n[4/5] Database initialization check..." -ForegroundColor Cyan
$dbPath = Join-Path (Join-Path $repoRoot 'database') 'database.sqlite'
if ($InitFreshDatabase) {
    if (Test-Path -LiteralPath $dbPath) {
        Write-Host "[REFUSED] database/database.sqlite already exists. Setup will NEVER overwrite or migrate an existing database." -ForegroundColor Yellow
    } else {
        New-Item -ItemType File -Path $dbPath | Out-Null
        php artisan migrate --no-interaction
        if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }
        Write-Host "[OK] Created and migrated brand-new disposable database/database.sqlite." -ForegroundColor Green
    }
} else {
    Write-Host "[SKIP] Pass -InitFreshDatabase on a brand-new checkout to create an empty SQLite database." -ForegroundColor Yellow
}

if (-not $SkipBuild) {
    Write-Host "`n[5/5] Building frontend assets (npm run build)..." -ForegroundColor Cyan
    npm run build
    if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }
} else {
    Write-Host "`n[5/5] Skipped Vite build (-SkipBuild)." -ForegroundColor Yellow
}

Write-Host "`nSetup complete. Run .\scripts\verify-project.ps1 to verify tests and build integrity." -ForegroundColor Green
exit 0
