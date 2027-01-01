<#
.SYNOPSIS
  Owner-executed K38-B2 Staged Verification Workflow (Windows PowerShell 5.1 compatible).
  Supports separately selectable stages without unnecessarily re-running the 516-case public
  matrix before focused stages, and NEVER auto-launches exhaustive 4,001-width sweeps.
#>
param(
    [ValidateSet('normal','diag','auth-smoke','auth-targeted','auth-full','responsive-smoke','responsive-standard','responsive-breakpoints','responsive-dynamic','responsive-exhaustive','responsive-resume','public-516')]
    [string]$Stage = 'normal',
    [int]$Port = 8027,
    [string]$Engines = 'chromium,firefox,webkit',
    [string]$Routes = '/,/about,/services/it-technology,/services/agriculture,/services/food-packaging,/products,/partner-network,/contact,/careers,/distributors,/login',
    [string]$Locales = 'en,hi,gu',
    [string]$Checkpoint = '',
    [string]$PythonExe = "$env:USERPROFILE\AI-Tools\runtimes\python-skills\Scripts\python.exe",
    [string]$AxeJs = "$env:USERPROFILE\AI-Tools\accessibility\axe-core\node_modules\axe-core\axe.min.js",
    [string]$OutputDir = "$env:TEMP\nxt_k38b2_reports"
)

$ErrorActionPreference = 'Stop'
if ($Port -lt 1024 -or $Port -gt 65535) { throw "Invalid port $Port (must be 1024-65535)." }

$scriptDir = $PSScriptRoot
$repoRoot = Split-Path -Parent $scriptDir
$stamp = Get-Date -Format 'yyyyMMdd_HHmmss_fff'
$runDir = Join-Path $OutputDir ('stage_' + $Stage + '_' + $stamp)
New-Item -ItemType Directory -Force -Path $runDir | Out-Null

function Get-SqliteSidecarSignature {
    param([string]$DbPath)
    $parts = @()
    foreach ($sfx in @('', '-wal', '-shm', '-journal')) {
        $p = $DbPath + $sfx
        if (Test-Path -LiteralPath $p) {
            $parts += "${sfx}:$((Get-FileHash -LiteralPath $p -Algorithm SHA256).Hash)"
        } else {
            $parts += "${sfx}:MISSING"
        }
    }
    return ($parts -join '|')
}

function Test-PortInUse {
    param([int]$CheckPort)
    $listener = $null
    try {
        $listener = New-Object System.Net.Sockets.TcpListener([System.Net.IPAddress]::Loopback, $CheckPort)
        $listener.Start()
        return $false
    } catch { return $true }
    finally { if ($null -ne $listener) { try { $listener.Stop() } catch {} } }
}

function Start-IsolatedApp {
    param([string]$RunId, [string]$OutRoot)
    $candApp = Join-Path $OutRoot 'app'
    $tmpDb = Join-Path $OutRoot 'k38b2.sqlite'
    $credFile = Join-Path $OutRoot 'creds.json'
    New-Item -ItemType Directory -Force -Path $candApp | Out-Null

    foreach ($f in @('artisan', 'composer.json', 'composer.lock')) {
        Copy-Item -LiteralPath (Join-Path $repoRoot $f) -Destination (Join-Path $candApp $f) -Force
    }
    foreach ($d in @('app', 'bootstrap', 'config', 'database\migrations', 'database\seeders', 'database\factories', 'lang', 'resources', 'routes', 'public')) {
        if ($d -eq 'bootstrap') {
            robocopy (Join-Path $repoRoot $d) (Join-Path $candApp $d) /E /XJ /XD cache /XF hot *.sqlite *.sqlite-* /NFL /NDL /NJH /NJS /NC /NS | Out-Null
        } else {
            robocopy (Join-Path $repoRoot $d) (Join-Path $candApp $d) /E /XJ /XF hot *.sqlite *.sqlite-* /NFL /NDL /NJH /NJS /NC /NS | Out-Null
        }
        if ($LASTEXITCODE -ge 8) { throw "robocopy failed for $d (exit $LASTEXITCODE)" }
    }
    foreach ($wd in @('bootstrap\cache', 'storage\app\private', 'storage\app\public', 'storage\framework\cache\data', 'storage\framework\sessions', 'storage\framework\views', 'storage\logs')) {
        New-Item -ItemType Directory -Force -Path (Join-Path $candApp $wd) | Out-Null
    }
    cmd /c mklink /J "$candApp\vendor" "$repoRoot\vendor" 2>$null | Out-Null
    if ($LASTEXITCODE -ne 0) { throw 'Failed to link vendor directory.' }
    New-Item -ItemType File -Path $tmpDb -Force | Out-Null

    $keyBytes = New-Object byte[] 32
    $rng = [System.Security.Cryptography.RandomNumberGenerator]::Create()
    try { $rng.GetBytes($keyBytes) } finally { $rng.Dispose() }
    $env:APP_ENV = 'testing'
    $env:APP_DEBUG = 'false'
    $env:APP_URL = "http://127.0.0.1:$Port"
    $env:APP_KEY = 'base64:' + [Convert]::ToBase64String($keyBytes)
    $env:APP_CONFIG_CACHE = 'bootstrap/cache/config.php'
    $env:APP_ROUTES_CACHE = 'bootstrap/cache/routes-v7.php'
    $env:APP_EVENTS_CACHE = 'bootstrap/cache/events.php'
    $env:APP_PACKAGES_CACHE = 'bootstrap/cache/packages.php'
    $env:APP_SERVICES_CACHE = 'bootstrap/cache/services.php'
    $env:VIEW_COMPILED_PATH = (Join-Path $candApp 'storage\framework\views')
    $env:VITE_HOT_FILE = (Join-Path $candApp 'nonexistent-vite-hot')
    $env:DB_CONNECTION = 'sqlite'
    $env:DB_DATABASE = $tmpDb
    $env:DB_URL = ''
    $env:DB_FOREIGN_KEYS = 'true'
    $env:APP_MAINTENANCE_DRIVER = 'file'
    $env:APP_MAINTENANCE_STORE = 'file'
    $env:SESSION_DRIVER = 'file'
    $env:SESSION_CONNECTION = ''
    $env:CACHE_STORE = 'file'
    $env:DB_CACHE_CONNECTION = ''
    $env:DB_CACHE_LOCK_CONNECTION = ''
    $env:QUEUE_CONNECTION = 'sync'
    $env:DB_QUEUE_CONNECTION = ''
    $env:QUEUE_FAILED_DRIVER = 'null'
    $env:MAIL_MAILER = 'array'
    $env:APP_DEMO_MODE = 'false'
    $env:DEMO_ADMIN_ENABLED = 'false'
    $env:PREVIEW_ADMIN_KEY = ''
    $env:ADMIN_PREVIEW_PASSWORD = ''
    $env:K38_CREDENTIAL_FILE = $credFile

    Set-Location -LiteralPath $candApp
    # Pre-migration isolation guard (runs before php artisan migrate)
    $guardCode = "require 'vendor/autoload.php'; `$app = require 'bootstrap/app.php'; `$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); `$expected = realpath(getenv('DB_DATABASE')); `$rows = Illuminate\Support\Facades\DB::connection('sqlite')->select('PRAGMA database_list'); if (config('database.default') !== 'sqlite' || config('database.connections.sqlite.driver') !== 'sqlite' || (string)config('database.connections.sqlite.url') !== '' || !config('database.connections.sqlite.foreign_key_constraints') || empty(`$rows) || `$expected === false || strcasecmp((string)realpath(`$rows[0]->file), `$expected) !== 0) { exit(11); } echo 'PRE_MIGRATE_GUARD_OK';"
    $guardOut = (php -r $guardCode 2>&1 | Out-String).Trim()
    if ($LASTEXITCODE -ne 0 -or $guardOut -ne 'PRE_MIGRATE_GUARD_OK') { throw "Pre-migration DB isolation guard failed (exit $LASTEXITCODE): $guardOut" }

    $proc = $null
    try {
        php artisan migrate --force --no-interaction | Out-Null
        if ($LASTEXITCODE -ne 0) { throw 'Disposable migrate failed' }
        php artisan db:seed --class=Database\Seeders\K38SyntheticAuthQaSeeder --force --no-interaction | Out-Null
        if ($LASTEXITCODE -ne 0) { throw 'Synthetic auth QA seed failed' }
        $env:K38_CREDENTIAL_FILE = ''

        $probeName = "__nxt_k38b2_probe_$RunId.txt"
        [System.IO.File]::WriteAllText((Join-Path $candApp "public\$probeName"), $RunId, (New-Object System.Text.UTF8Encoding($false)))
        $pubDir = Join-Path $candApp 'public'
        $router = Join-Path $candApp 'vendor\laravel\framework\src\Illuminate\Foundation\resources\server.php'
        $proc = Start-Process -FilePath 'php' -ArgumentList "-S 127.0.0.1:$Port -t `"$pubDir`" `"$router`"" -WorkingDirectory $pubDir -PassThru -WindowStyle Hidden
        $ready = $false
        $deadline = (Get-Date).AddSeconds(20)
        while ((Get-Date) -lt $deadline) {
            if ($proc.HasExited) { throw "Owned PHP server exited early (code $($proc.ExitCode))" }
            try {
                $resp = Invoke-WebRequest -Uri "http://127.0.0.1:$Port/$probeName" -UseBasicParsing -TimeoutSec 2 -MaximumRedirection 0
                if ($resp.StatusCode -eq 200 -and $resp.Content.Trim() -eq $RunId) { $ready = $true; break }
            } catch { Start-Sleep -Milliseconds 300 }
        }
        if (-not $ready) { throw 'Timed out waiting for owned server readiness probe.' }
        return @{ Proc = $proc; CredFile = $credFile; CandApp = $candApp }
    } catch {
        if ($null -ne $proc -and -not $proc.HasExited) {
            try { & taskkill /PID $proc.Id /T /F 2>$null | Out-Null; [void]$proc.WaitForExit(5000) } catch {}
        }
        if (Test-Path -LiteralPath $credFile) { Remove-Item -LiteralPath $credFile -Force -ErrorAction SilentlyContinue }
        $env:K38_CREDENTIAL_FILE = ''
        throw
    }
}

$liveDb = Join-Path $repoRoot 'database\database.sqlite'
$liveEnv = Join-Path $repoRoot '.env'
$dbSigBefore = Get-SqliteSidecarSignature $liveDb
$envBefore = (Get-FileHash $liveEnv -Algorithm SHA256).Hash
$envKeys = @('APP_ENV','APP_DEBUG','APP_URL','APP_KEY','APP_CONFIG_CACHE','APP_ROUTES_CACHE','APP_EVENTS_CACHE','APP_PACKAGES_CACHE','APP_SERVICES_CACHE','APP_MAINTENANCE_DRIVER','APP_MAINTENANCE_STORE','VIEW_COMPILED_PATH','DB_CONNECTION','DB_DATABASE','DB_URL','DB_FOREIGN_KEYS','SESSION_DRIVER','SESSION_CONNECTION','CACHE_STORE','DB_CACHE_CONNECTION','DB_CACHE_LOCK_CONNECTION','QUEUE_CONNECTION','DB_QUEUE_CONNECTION','QUEUE_FAILED_DRIVER','MAIL_MAILER','APP_DEMO_MODE','DEMO_ADMIN_ENABLED','PREVIEW_ADMIN_KEY','ADMIN_PREVIEW_PASSWORD','VITE_HOT_FILE','K38_CREDENTIAL_FILE')
$savedEnv = @{}
foreach ($k in $envKeys) { $savedEnv[$k] = [Environment]::GetEnvironmentVariable($k, 'Process') }

$candRoot = $null
$server = $null
$credFile = $null
$exitCode = 1

try {
    Push-Location $repoRoot
    if (-not (Test-Path -LiteralPath $PythonExe)) { throw "Playwright Python runtime not found: $PythonExe" }
    node tests\js\elastic-pull.test.mjs
    if ($LASTEXITCODE -ne 0) { throw "JS regression failed (exit $LASTEXITCODE)" }

    if ($Stage -eq 'diag' -or $Stage -eq 'normal') {
        powershell -NoProfile -ExecutionPolicy Bypass -File scripts\run-k37-browser-matrix.ps1 -DiagnosticOnly -Port $Port -PythonExe $PythonExe -OutputDir (Join-Path $runDir 'diag')
        if ($LASTEXITCODE -ne 0) { throw "DiagnosticOnly failed (exit $LASTEXITCODE)" }
    }
    if ($Stage -eq 'public-516') {
        powershell -NoProfile -ExecutionPolicy Bypass -File scripts\run-k37-browser-matrix.ps1 -Mode full -Engines $Engines -Port $Port -PythonExe $PythonExe -OutputDir (Join-Path $runDir 'public_516')
        if ($LASTEXITCODE -ne 0) { throw "Public 516-case matrix failed (exit $LASTEXITCODE)" }
    }

    $needsIsolated = @('normal','auth-smoke','auth-targeted','auth-full','responsive-smoke','responsive-standard','responsive-breakpoints','responsive-dynamic','responsive-exhaustive','responsive-resume') -contains $Stage
    if ($needsIsolated) {
        if (Test-PortInUse -CheckPort $Port) { throw "Port 127.0.0.1:$Port is already in use." }
        $runId = 'k38b2-' + [guid]::NewGuid().ToString('N').Substring(0, 10)
        $candRoot = Join-Path $env:TEMP ('nxt_k38b2_cand_' + $runId)
        $ctx = Start-IsolatedApp -RunId $runId -OutRoot $candRoot
        $server = $ctx.Proc
        $credFile = $ctx.CredFile

        if ($Stage -in @('normal','auth-smoke','auth-targeted','auth-full')) {
            $aMode = if ($Stage -eq 'normal') { 'auth-smoke' } else { $Stage }
            & $PythonExe (Join-Path $repoRoot 'scripts\run-k38b-auth-matrix.py') --base-url "http://127.0.0.1:$Port" --credentials-file $credFile --engines $Engines --mode $aMode --axe-js $AxeJs --run-id ($runId + '-auth') --out (Join-Path $runDir 'auth_matrix.json')
            if ($LASTEXITCODE -ne 0) { throw "Auth stage $aMode failed (exit $LASTEXITCODE)" }
        }
        if ($Stage -in @('normal','responsive-smoke','responsive-standard','responsive-breakpoints','responsive-dynamic','responsive-exhaustive','responsive-resume')) {
            $rMode = if ($Stage -eq 'normal') { 'responsive-standard' } else { $Stage }
            $cpArg = @()
            if ($Checkpoint -ne '') { $cpArg = @('--checkpoint', $Checkpoint) }
            elseif ($rMode -in @('responsive-exhaustive','responsive-resume')) { $cpArg = @('--checkpoint', (Join-Path $runDir 'responsive_checkpoint.jsonl')) }
            & $PythonExe (Join-Path $repoRoot 'scripts\run-k38b-responsive-matrix.py') --base-url "http://127.0.0.1:$Port" --engines $Engines --mode $rMode --routes $Routes --locales $Locales --run-id ($runId + '-resp') --out (Join-Path $runDir 'responsive_matrix.json') @cpArg
            if ($LASTEXITCODE -ne 0) { throw "Responsive stage $rMode failed (exit $LASTEXITCODE)" }
        }
    }

    $exitCode = 0
}
catch {
    Write-Error "K38-B2 stage $Stage error: $($_.Exception.Message)"
    $exitCode = 1
}
finally {
    Pop-Location
    $serverStopped = $true
    if ($null -ne $server -and -not $server.HasExited) {
        $serverStopped = $false
        try {
            & taskkill /PID $server.Id /T /F 2>$null | Out-Null
            if ($server.WaitForExit(5000) -and $server.HasExited) { $serverStopped = $true }
        } catch { if ($server.HasExited) { $serverStopped = $true } }
    }
    if ($credFile -and (Test-Path -LiteralPath $credFile)) {
        Remove-Item -LiteralPath $credFile -Force -ErrorAction SilentlyContinue
        if (Test-Path -LiteralPath $credFile) { Write-Warning "Failed to remove $credFile"; $exitCode = 1 }
    }
    if ($serverStopped -and $candRoot -and (Test-Path -LiteralPath $candRoot)) {
        $vLink = Join-Path $candRoot 'app\vendor'
        $safeRemove = $true
        if (Test-Path -LiteralPath $vLink) {
            try { [System.IO.Directory]::Delete($vLink, $false) } catch {}
            if (Test-Path -LiteralPath $vLink) {
                $stillReparse = ((Get-Item -LiteralPath $vLink -Force).Attributes -band [System.IO.FileAttributes]::ReparsePoint) -ne 0
                if ($stillReparse) { Write-Warning "REFUSING recursive delete: vendor junction intact."; $safeRemove = $false; $exitCode = 1 }
            }
        }
        if ($safeRemove) { Remove-Item -LiteralPath $candRoot -Recurse -Force -ErrorAction SilentlyContinue }
    }
    foreach ($k in $envKeys) { [Environment]::SetEnvironmentVariable($k, $savedEnv[$k], 'Process') }
    $dbSigAfter = Get-SqliteSidecarSignature $liveDb
    $envAfter = (Get-FileHash $liveEnv -Algorithm SHA256).Hash
    if ($dbSigBefore -ne $dbSigAfter -or $envBefore -ne $envAfter) { $exitCode = 1 }
    Write-Output ('RunDir: ' + $runDir)
    Write-Output ('Stage: ' + $Stage)
    Write-Output ('ExitCode: ' + $exitCode)
    Write-Output ('DatabaseUnchanged: ' + ($dbSigBefore -eq $dbSigAfter))
    Write-Output ('EnvUnchanged: ' + ($envBefore -eq $envAfter))
    Get-ChildItem -Path $runDir -Filter '*.json' -ErrorAction SilentlyContinue | ForEach-Object {
        Write-Output ($_.FullName + ' | SHA256=' + (Get-FileHash -LiteralPath $_.FullName -Algorithm SHA256).Hash)
    }
}

exit $exitCode
