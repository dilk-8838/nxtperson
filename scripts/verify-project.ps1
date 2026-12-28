<#
.SYNOPSIS
  Non-destructive project verification script for NxtPerson Private Limited.
.DESCRIPTION
  Runs Blade/route sanity checks, Vite manifest verification, and PHPUnit
  using phpunit.xml's isolated in-memory SQLite configuration. Never writes to
  database/database.sqlite.
#>
[CmdletBinding()]
param(
    [switch]$FullSuite,
    [switch]$SkipBuild
)

$ErrorActionPreference = 'Stop'
$scriptDir = Split-Path -Parent $MyInvocation.MyCommand.Path
$repoRoot = Resolve-Path (Join-Path $scriptDir '..')
Set-Location -LiteralPath $repoRoot

Write-Host "=== NxtPerson Project Verification ===" -ForegroundColor Cyan

if (-not $SkipBuild) {
    Write-Host "[1/3] Checking Vite production build..." -ForegroundColor Cyan
    npm run build
    if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }

    $manifest = Join-Path (Join-Path (Join-Path $repoRoot 'public') 'build') 'manifest.json'
    if (-not (Test-Path -LiteralPath $manifest)) {
        Write-Host "[FAIL] Missing public/build/manifest.json" -ForegroundColor Red
        exit 1
    }
    $hot = Join-Path (Join-Path $repoRoot 'public') 'hot'
    if (Test-Path -LiteralPath $hot) {
        Write-Host "[WARN] public/hot exists (dev server marker). Remove before production builds." -ForegroundColor Yellow
    }
}

Write-Host "[2/3] Checking PHPUnit isolation in phpunit.xml..." -ForegroundColor Cyan
$phpunitXml = Get-Content -LiteralPath (Join-Path $repoRoot 'phpunit.xml') -Raw
if ($phpunitXml -notmatch 'value=":memory:"') {
    Write-Host "[FAIL] phpunit.xml does not specify DB_DATABASE=:memory:. Aborting tests for DB safety." -ForegroundColor Red
    exit 1
}
Write-Host "[OK] phpunit.xml uses isolated :memory: SQLite." -ForegroundColor Green

Write-Host "[3/3] Running PHPUnit..." -ForegroundColor Cyan
if ($FullSuite) {
    php -d memory_limit=512M vendor/bin/phpunit --do-not-cache-result
} else {
    php vendor/bin/phpunit --do-not-cache-result tests/Feature/TaskK4ClientFeedbackTest.php tests/Feature/PlatformUpgradeFeaturesTest.php tests/Feature/FrontendBatchDCarouselAndImageryTest.php
}
exit $LASTEXITCODE
