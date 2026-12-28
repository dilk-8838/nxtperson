<#
.SYNOPSIS
  Non-mutating prerequisite verification script for NxtPerson Private Limited.
.DESCRIPTION
  Checks PHP, required PHP extensions, Composer, Node.js, npm, Git, SQLite3,
  and repository lockfiles without modifying any files or databases.
#>
[CmdletBinding()]
param()

$ErrorActionPreference = 'Stop'
$scriptDir = Split-Path -Parent $MyInvocation.MyCommand.Path
$repoRoot = Resolve-Path (Join-Path $scriptDir '..')
Set-Location -LiteralPath $repoRoot

$failures = 0

function Check-Command([string]$Name, [string]$VersionArg, [string]$Label) {
    $cmd = Get-Command $Name -ErrorAction SilentlyContinue
    if (-not $cmd) {
        Write-Host "[MISSING] $Label ($Name not found in PATH)" -ForegroundColor Red
        $script:failures++
        return
    }
    try {
        $ver = & $Name $VersionArg 2>&1 | Select-Object -First 1
        Write-Host "[OK]      $Label -> $ver" -ForegroundColor Green
    } catch {
        Write-Host "[WARN]    $Label found at $($cmd.Source) but version probe failed." -ForegroundColor Yellow
    }
}

Write-Host "=== NxtPerson Environment Verification ===" -ForegroundColor Cyan
Write-Host "Repo root: $repoRoot"

Check-Command 'php' '-v' 'PHP (require >= 8.3)'
Check-Command 'composer' '--version' 'Composer'
Check-Command 'node' '-v' 'Node.js'
Check-Command 'npm' '-v' 'npm'
Check-Command 'git' '--version' 'Git'

if (Get-Command php -ErrorAction SilentlyContinue) {
    $phpVersion = php -r "echo PHP_VERSION;"
    $phpOk = php -r "exit(version_compare(PHP_VERSION, '8.3.0', '>=') ? 0 : 1);"
    if ($LASTEXITCODE -ne 0) {
        Write-Host "[FAIL]    PHP $phpVersion is below required 8.3.0" -ForegroundColor Red
        $failures++
    }

    $requiredExts = @('pdo_sqlite', 'sqlite3', 'mbstring', 'openssl', 'tokenizer', 'xml', 'ctype', 'json', 'bcmath', 'fileinfo', 'curl', 'zip')
    $loaded = php -r "echo implode(',', array_map('strtolower', get_loaded_extensions()));"
    $extList = $loaded -split ','
    foreach ($ext in $requiredExts) {
        if ($extList -contains $ext) {
            Write-Host "[OK]      PHP extension: $ext" -ForegroundColor Green
        } else {
            Write-Host "[MISSING] PHP extension: $ext" -ForegroundColor Red
            $failures++
        }
    }
}

$expectedFiles = @('composer.json', 'composer.lock', 'package.json', 'package-lock.json', '.env.example', 'artisan', 'phpunit.xml')
foreach ($f in $expectedFiles) {
    $p = Join-Path $repoRoot $f
    if (Test-Path -LiteralPath $p) {
        Write-Host "[OK]      File present: $f" -ForegroundColor Green
    } else {
        Write-Host "[MISSING] File missing: $f" -ForegroundColor Red
        $failures++
    }
}

if ($failures -gt 0) {
    Write-Host "`nEnvironment check finished with $failures issue(s)." -ForegroundColor Red
    exit 1
}

Write-Host "`nEnvironment check passed." -ForegroundColor Green
exit 0
