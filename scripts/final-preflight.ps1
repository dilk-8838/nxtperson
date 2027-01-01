<#
.SYNOPSIS
  NxtPerson Final Preflight Verification (Windows PowerShell 5.1 compatible).
  Checks tools, git status, DB hash, PHP lint, Vite build, Blade compilation,
  disposable 50-migration rehearsal, full PHPUnit suite, and optional Playwright browser suite.
  Never mutates database/database.sqlite or existing review DBs.
#>
param(
    [switch]$RunBrowser,
    [string]$ReportPath = 'storage\logs\k27b-final-preflight.md'
)

$ErrorActionPreference = 'Stop'
$failures = New-Object System.Collections.Generic.List[string]
$results = New-Object System.Collections.Generic.List[string]

function Record-Step {
    param([string]$Name, [bool]$Ok, [string]$Detail)
    $tag = if ($Ok) { 'PASS' } else { 'FAIL' }
    $results.Add("| $Name | **$tag** | $Detail |")
    if (-not $Ok) { $failures.Add("$Name`: $Detail") }
    Write-Host "[$tag] $Name - $Detail"
}

if (-not (Test-Path 'artisan') -or -not (Test-Path 'composer.json')) {
    throw 'Run this script from the NxtPerson repository root.'
}

# 1. Required executables
foreach ($exe in @('php', 'composer', 'node', 'npm', 'git')) {
    $found = Get-Command $exe -ErrorAction SilentlyContinue
    Record-Step "Tool: $exe" ($null -ne $found) $(if ($found) { $found.Source } else { 'Missing from PATH' })
}

# 2. Git status, active servers & DB SHA-256 baseline
$dbPath = 'database\database.sqlite'
$dbHashBefore = if (Test-Path -LiteralPath $dbPath) { (Get-FileHash -LiteralPath $dbPath -Algorithm SHA256).Hash } else { 'ABSENT' }
$dbMetaBefore = if (Test-Path -LiteralPath $dbPath) { $li = Get-Item -LiteralPath $dbPath; "size=$($li.Length) mtime=$($li.LastWriteTime.ToString('o'))" } else { 'absent' }
$activeServers = @(Get-Process -Name 'php', 'node' -ErrorAction SilentlyContinue)
$gitCount = (git status --short | Measure-Object -Line).Lines
Record-Step 'Git status captured' ($LASTEXITCODE -eq 0) "$gitCount entries"
Record-Step 'Active dev processes' $true "$($activeServers.Count) php/node process(es) running (not stopped)"
Record-Step 'Live DB hash (before)' $true "$dbHashBefore ($dbMetaBefore)"

# 3. Validate phpunit.xml isolation
$phpunitXml = Get-Content 'phpunit.xml' -Raw
$isolated = ($phpunitXml -match 'DB_DATABASE"\s+value=":memory:"')
Record-Step 'PHPUnit :memory: isolation' $isolated 'phpunit.xml DB_DATABASE=:memory:'

# 4. PHP syntax check on modified/new PHP files in app, routes, database/migrations
$phpLintOk = $true
$phpLintCount = 0
foreach ($dir in @('app', 'routes', 'database\migrations')) {
    Get-ChildItem -Path $dir -Recurse -Filter '*.php' | ForEach-Object {
        $phpLintCount++
        php -l $_.FullName | Out-Null
        if ($LASTEXITCODE -ne 0) {
            $phpLintOk = $false
            Write-Host "  SYNTAX FAIL: $($_.FullName)" -ForegroundColor Red
        }
    }
}
Record-Step 'PHP syntax lint' $phpLintOk "$phpLintCount PHP files checked"

# 5. Blade compilation
php artisan view:cache | Out-Null
Record-Step 'Blade view:cache' ($LASTEXITCODE -eq 0) "exit=$LASTEXITCODE"

# 6. Vite production build
npm run build | Out-Null
$manifestOk = Test-Path 'public\build\manifest.json'
Record-Step 'Vite production build' (($LASTEXITCODE -eq 0) -and $manifestOk) "manifest=$manifestOk exit=$LASTEXITCODE"

# 7. Disposable SQLite migration & rollback rehearsal
$tmpDb = Join-Path $env:TEMP ('nxt_preflight_' + [guid]::NewGuid().ToString('N').Substring(0, 8) + '.sqlite')
New-Item -ItemType File -Path $tmpDb -Force | Out-Null
$prevConn = $env:DB_CONNECTION; $prevDb = $env:DB_DATABASE; $prevUrl = $env:DB_URL
$prevSession = $env:SESSION_DRIVER; $prevCache = $env:CACHE_STORE; $prevQueue = $env:QUEUE_CONNECTION
$configCached = Test-Path -LiteralPath 'bootstrap\cache\config.php'
try {
    if ($configCached) {
        Record-Step 'Migration rehearsal' $false 'bootstrap\cache\config.php exists; run php artisan config:clear'
    } else {
        $env:DB_CONNECTION = 'sqlite'
        $env:DB_DATABASE = $tmpDb
        $env:DB_URL = ''
        $env:SESSION_DRIVER = 'array'
        $env:CACHE_STORE = 'array'
        $env:QUEUE_CONNECTION = 'sync'
        php artisan migrate --force --no-interaction | Out-Null
        $upCode = $LASTEXITCODE
        php -r "`$p=new PDO('sqlite:' . getenv('DB_DATABASE')); `$ic=`$p->query('PRAGMA integrity_check')->fetchAll(PDO::FETCH_COLUMN); if (count(`$ic)!==1 || `$ic[0]!=='ok') exit(2); if (count(`$p->query('PRAGMA foreign_key_check')->fetchAll())!==0) exit(3);"
        $upPragma = $LASTEXITCODE
        php artisan migrate:rollback --step=5 --force --no-interaction | Out-Null
        $rbCode = $LASTEXITCODE
        php -r "`$p=new PDO('sqlite:' . getenv('DB_DATABASE')); `$ic=`$p->query('PRAGMA integrity_check')->fetchAll(PDO::FETCH_COLUMN); if (count(`$ic)!==1 || `$ic[0]!=='ok') exit(2); if (count(`$p->query('PRAGMA foreign_key_check')->fetchAll())!==0) exit(3);"
        $rbPragma = $LASTEXITCODE
        php artisan migrate --force --no-interaction | Out-Null
        $reUpCode = $LASTEXITCODE
        php -r "`$p=new PDO('sqlite:' . getenv('DB_DATABASE')); `$ic=`$p->query('PRAGMA integrity_check')->fetchAll(PDO::FETCH_COLUMN); if (count(`$ic)!==1 || `$ic[0]!=='ok') exit(2); if (count(`$p->query('PRAGMA foreign_key_check')->fetchAll())!==0) exit(3);"
        $reUpPragma = $LASTEXITCODE
        $migOk = ($upCode -eq 0) -and ($upPragma -eq 0) -and ($rbCode -eq 0) -and ($rbPragma -eq 0) -and ($reUpCode -eq 0) -and ($reUpPragma -eq 0)
        Record-Step 'Disposable 50-migration rehearsal' $migOk "up=$upCode(p=$upPragma) rollback=$rbCode(p=$rbPragma) reup=$reUpCode(p=$reUpPragma)"
    }
} finally {
    $env:DB_CONNECTION = $prevConn; $env:DB_DATABASE = $prevDb; $env:DB_URL = $prevUrl
    $env:SESSION_DRIVER = $prevSession; $env:CACHE_STORE = $prevCache; $env:QUEUE_CONNECTION = $prevQueue
    Remove-Item -LiteralPath $tmpDb, "$tmpDb-wal", "$tmpDb-shm", "$tmpDb-journal" -ErrorAction SilentlyContinue
}

# 8. Full PHPUnit regression suite (blocked if config cache or isolation guard failed)
if ($configCached -or -not $isolated) {
    Record-Step 'Full PHPUnit suite' $false 'Skipped: isolation guard failed (config.php cached or phpunit.xml not :memory:)'
} else {
    php -d memory_limit=512M vendor\bin\phpunit --do-not-cache-result
    Record-Step 'Full PHPUnit suite' ($LASTEXITCODE -eq 0) "exit=$LASTEXITCODE"
}

# 9. Optional Playwright browser suite (runs in normal PowerShell terminal)
if ($RunBrowser) {
    & 'scripts\run-k21-browser-suite.ps1'
    Record-Step 'Playwright browser suite' ($LASTEXITCODE -eq 0) "exit=$LASTEXITCODE"
} else {
    $results.Add('| Playwright browser suite | **SKIPPED** | Pass -RunBrowser to execute |')
}

# 10. Confirm live DB SHA-256 unchanged (distinguish concurrent dev-server writes)
$dbHashAfter = if (Test-Path -LiteralPath $dbPath) { (Get-FileHash -LiteralPath $dbPath -Algorithm SHA256).Hash } else { 'ABSENT' }
if ($dbHashBefore -ne $dbHashAfter) {
    $la = Get-Item -LiteralPath $dbPath
    Record-Step 'Live DB hash unchanged' $false "Changed during run (after=$dbHashAfter size=$($la.Length) mtime=$($la.LastWriteTime.ToString('o')); active php/node=$($activeServers.Count))"
} else {
    Record-Step 'Live DB hash unchanged' $true $dbHashAfter
}

# 11. Write report
$reportDir = Split-Path -Parent $ReportPath
if ($reportDir -and -not (Test-Path $reportDir)) { New-Item -ItemType Directory -Path $reportDir -Force | Out-Null }
@(
    '# NxtPerson Final Preflight Report',
    '',
    "- **Generated:** $(Get-Date -Format 'o')",
    "- **Failures:** $($failures.Count)",
    '',
    '| Check | Verdict | Detail |',
    '|---|---|---|'
) + $results | Set-Content -Path $ReportPath -Encoding UTF8

Write-Host "Report written to $ReportPath"
if ($failures.Count -gt 0) {
    Write-Host "PREFLIGHT FAILED ($($failures.Count) failures)." -ForegroundColor Red
    exit 1
}
Write-Host 'PREFLIGHT PASSED.' -ForegroundColor Green
exit 0
