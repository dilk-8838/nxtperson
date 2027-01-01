<#
.SYNOPSIS
  Single PowerShell 5.1 command for owner-run isolated K21 browser verification (loopback-only).
  Creates a fresh disposable SQLite DB in %TEMP%, runs all migrations, starts a temporary loopback
  Laravel server, executes scripts/run-k18-browser-verify.py across 360-1440px, and stops the server.
  Never touches database/database.sqlite or existing review DBs.
#>
param(
    [int]$Port = 8011,
    [string]$PythonExe = "$env:USERPROFILE\AI-Tools\runtimes\python-skills\Scripts\python.exe"
)

$ErrorActionPreference = 'Stop'
if (-not (Test-Path $PythonExe)) {
    throw "Isolated Playwright Python runtime not found at: $PythonExe"
}

$tmpDb = Join-Path $env:TEMP ('nxt_k21_browser_' + [guid]::NewGuid().ToString('N').Substring(0, 8) + '.sqlite')
New-Item -ItemType File -Path $tmpDb -Force | Out-Null

$prevConn = $env:DB_CONNECTION
$prevDb = $env:DB_DATABASE
$prevUrl = $env:DB_URL
$prevDemo = $env:APP_DEMO_MODE
$prevAdmin = $env:DEMO_ADMIN_ENABLED

$server = $null
try {
    $env:DB_CONNECTION = 'sqlite'
    $env:DB_DATABASE = $tmpDb
    $env:DB_URL = ''
    $env:APP_DEMO_MODE = 'false'
    $env:DEMO_ADMIN_ENABLED = 'false'

    if (Test-Path 'bootstrap\cache\config.php') {
        throw "Refusing to run while bootstrap\cache\config.php exists (could override disposable DB env). Run php artisan config:clear first."
    }

    Write-Host "Migrating disposable SQLite DB: $tmpDb"
    php artisan migrate --force --no-interaction
    if ($LASTEXITCODE -ne 0) { throw "Migration failed with exit code $LASTEXITCODE" }

    $server = Start-Process -FilePath 'php' -ArgumentList @('artisan', 'serve', '--host=127.0.0.1', "--port=$Port") -PassThru -WindowStyle Hidden
    Start-Sleep -Seconds 3

    $outJson = "storage\logs\k21-browser-report.json"
    Write-Host "Running Playwright responsive suite on http://127.0.0.1:$Port ..."
    & $PythonExe 'scripts\run-k18-browser-verify.py' --base-url "http://127.0.0.1:$Port" --out $outJson
    $exitCode = $LASTEXITCODE
    Write-Host "Browser report saved to $outJson (exit code: $exitCode)"
    exit $exitCode
}
finally {
    if ($server -and -not $server.HasExited) {
        taskkill /PID $server.Id /T /F | Out-Null
    }
    $env:DB_CONNECTION = $prevConn
    $env:DB_DATABASE = $prevDb
    $env:DB_URL = $prevUrl
    $env:APP_DEMO_MODE = $prevDemo
    $env:DEMO_ADMIN_ENABLED = $prevAdmin
    Remove-Item -Path $tmpDb, "$tmpDb-wal", "$tmpDb-shm", "$tmpDb-journal" -ErrorAction SilentlyContinue
}
