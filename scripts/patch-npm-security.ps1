<#
.SYNOPSIS
  Owner-executed K29 npm dependency security remediation & verification script (Windows PowerShell 5.1).
  Backs up package.json and package-lock.json, updates vite (>=8.3.7), ws (>=8.23.0), and
  es-toolkit (>=1.53.1 if installed/locked) within existing semver ranges (NO --force, NO major upgrades),
  runs npm ci, npm audit, npm audit --omit=dev, npm ls, and npm run build.
  Never stops running servers automatically; reminds owner to restart Vite afterward.
#>
param(
    [string]$BackupDir = (Join-Path $env:TEMP ('nxt_k29_lock_backup_' + (Get-Date -Format 'yyyyMMdd_HHmmss')))
)

$ErrorActionPreference = 'Stop'
if (-not (Test-Path -LiteralPath 'package.json') -or -not (Test-Path -LiteralPath 'package-lock.json')) {
    throw 'Run from NxtPerson repository root.'
}

New-Item -ItemType Directory -Path $BackupDir -Force | Out-Null
Copy-Item -LiteralPath 'package.json' -Destination (Join-Path $BackupDir 'package.json') -Force
Copy-Item -LiteralPath 'package-lock.json' -Destination (Join-Path $BackupDir 'package-lock.json') -Force
Write-Host "Backed up lockfiles to: $BackupDir"

Write-Host '=== BEFORE: Installed versions ==='
npm ls vite es-toolkit ws

Write-Host '=== Applying compatible in-range patches (no --force) ==='
npm update vite ws es-toolkit
if ($LASTEXITCODE -ne 0) {
    Write-Host 'npm update failed; restore lockfiles from backup if needed:' -ForegroundColor Red
    Write-Host "  $BackupDir"
    exit $LASTEXITCODE
}

Write-Host '=== Verifying clean install from updated lockfile ==='
npm ci --ignore-scripts
if ($LASTEXITCODE -ne 0) { throw "npm ci failed (exit $LASTEXITCODE)" }

Write-Host '=== AFTER: Installed versions ==='
npm ls vite es-toolkit ws

Write-Host '=== Running npm audit (full) ==='
npm audit
$auditFull = $LASTEXITCODE

Write-Host '=== Running npm audit --omit=dev (production) ==='
npm audit --omit=dev
$auditProd = $LASTEXITCODE

Write-Host '=== Running Vite production build ==='
npm run build
if ($LASTEXITCODE -ne 0) { throw "npm run build failed (exit $LASTEXITCODE)" }

Write-Host ''
Write-Host "SUMMARY: audit_full_exit=$auditFull audit_prod_exit=$auditProd backup=$BackupDir"
Write-Host 'IMPORTANT: If Vite dev server (npm run dev) is running, restart it to load patched dependencies.' -ForegroundColor Yellow
if ($auditFull -ne 0 -or $auditProd -ne 0) {
    Write-Host 'Remaining audit findings detected above. Review before publishing.' -ForegroundColor Yellow
    exit 1
}
Write-Host 'K29 PATCH AND VERIFICATION PASSED (0 known vulnerabilities).' -ForegroundColor Green
exit 0
