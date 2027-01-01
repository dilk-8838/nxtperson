<#
.SYNOPSIS
  Owner-executed K37 Multi-Engine Browser Matrix Runner (Windows PowerShell 5.1 compatible).
  Builds an isolated disposable candidate outside the checkout, validates resolved Laravel DB/config
  isolation before migrating, checks port availability, polls a unique per-run readiness probe,
  runs scripts\run-k37-browser-matrix.py, preserves redacted outputs outside the checkout,
  cleans up only owned processes/directories in finally, and propagates exact exit codes.
#>
param(
    [int]$Port = 8012,
    [string]$Engines = 'chromium,firefox,webkit',
    [ValidateSet('full', 'smoke', 'targeted', 'interactions')]
    [string]$Mode = 'full',
    [int]$BootTimeoutSeconds = 30,
    [switch]$DiagnosticOnly,
    [string]$PythonExe = "$env:USERPROFILE\AI-Tools\runtimes\python-skills\Scripts\python.exe",
    [string]$OutputDir = "$env:TEMP\nxt_k37_browser_reports"
)

$ErrorActionPreference = 'Stop'

function Redact-Diagnostic {
    param([string]$Text)
    if ([string]::IsNullOrEmpty($Text)) { return '' }
    $r = $Text -replace 'base64:[A-Za-z0-9+/=]{16,}', 'base64:<REDACTED>'
    $r = $r -replace '(https?://)[^/@\s]+@', '$1<REDACTED>@'
    $r = $r -replace '(?i)(APP_KEY|PREVIEW_ADMIN_KEY|API_KEY|AWS_ACCESS_KEY_ID|PASSWORD|SECRET|TOKEN|COOKIE|laravel_session)=([^\s&;]+)', '$1=<REDACTED>'
    $r = $r -replace '[A-Za-z]:[\\/]Users[\\/][^\\/\r\n"''<>|:*?]+', '<USER_PATH>'
    return $r.Trim()
}

function Write-Stage {
    param([string]$Stage, [string]$Status, [string]$Detail = '')
    $clean = Redact-Diagnostic $Detail
    if ($clean -ne '') {
        Write-Host "[$Status] $Stage - $clean"
    } else {
        Write-Host "[$Status] $Stage"
    }
}

# Resolve repo root from PSScriptRoot (works regardless of caller cwd)
$scriptDir = $PSScriptRoot
$repoRoot = Split-Path -Parent $scriptDir
$pyScript = Join-Path $scriptDir 'run-k37-browser-matrix.py'
$manifestPath = Join-Path $scriptDir 'publication-manifest.json'

if ($Port -lt 1024 -or $Port -gt 65535) {
    Write-Error "Invalid port $Port (must be 1024-65535)."
    exit 1
}
if (-not $DiagnosticOnly) {
    if (-not (Test-Path -LiteralPath $pyScript)) {
        Write-Error "Python runner not found: $pyScript"
        exit 1
    }
    if (-not (Test-Path -LiteralPath $PythonExe)) {
        Write-Error "Isolated Playwright Python runtime not found at: $PythonExe"
        exit 2
    }
}
if (-not (Test-Path -LiteralPath (Join-Path $repoRoot 'public\build\manifest.json'))) {
    Write-Error "Built Vite manifest missing at public\build\manifest.json; run npm run build first."
    exit 1
}

# Validate engine list before creating candidate or touching ports
$allowedEngines = @('chromium', 'firefox', 'webkit')
$parsedEngines = @($Engines.Split(',') | ForEach-Object { $_.Trim().ToLowerInvariant() })
if ($parsedEngines.Count -eq 0 -or ($parsedEngines -contains '')) {
    Write-Error "Malformed or empty -Engines value: $Engines"
    exit 1
}
$seenEng = @{}
foreach ($e in $parsedEngines) {
    if ($allowedEngines -notcontains $e) {
        Write-Error "Unknown engine '$e' (allowed: chromium, firefox, webkit)."
        exit 1
    }
    if ($seenEng.ContainsKey($e)) {
        Write-Error "Duplicate engine '$e' in -Engines."
        exit 1
    }
    $seenEng[$e] = $true
}

# Refuse occupied port before boot (no fallback to another port)
function Test-PortInUse {
    param([int]$CheckPort)
    $listener = $null
    try {
        $listener = New-Object System.Net.Sockets.TcpListener([System.Net.IPAddress]::Loopback, $CheckPort)
        $listener.Start()
        return $false
    } catch {
        return $true
    } finally {
        if ($null -ne $listener) {
            try { $listener.Stop() } catch {}
        }
    }
}

if (Test-PortInUse -CheckPort $Port) {
    Write-Error "Port 127.0.0.1:$Port is already in use. Refusing to start or fall back to another port."
    exit 1
}

$runId = 'k37-' + [guid]::NewGuid().ToString('N').Substring(0, 10)
$runRoot = Join-Path $env:TEMP ('nxt_k37_run_' + $runId)
$candDir = Join-Path $runRoot 'app'
$dbDir = Join-Path $runRoot 'db'
$cacheDir = Join-Path $runRoot 'cache'
$tmpDb = Join-Path $dbDir 'k37-browser.sqlite'
$outDirRun = Join-Path $OutputDir $runId
$outJson = Join-Path $outDirRun 'k37-browser-matrix.json'
$outMd = Join-Path $outDirRun 'k37-browser-matrix.md'

New-Item -ItemType Directory -Path $candDir, $dbDir, $cacheDir, $outDirRun -Force | Out-Null

# Save caller environment and working directory for guaranteed restoration
$origLoc = Get-Location
$envKeys = @(
    'APP_ENV', 'APP_DEBUG', 'APP_URL', 'APP_KEY',
    'APP_CONFIG_CACHE', 'APP_ROUTES_CACHE', 'APP_EVENTS_CACHE', 'APP_PACKAGES_CACHE', 'APP_SERVICES_CACHE',
    'VIEW_COMPILED_PATH',
    'DB_CONNECTION', 'DB_DATABASE', 'DB_URL',
    'SESSION_DRIVER', 'SESSION_LIFETIME', 'SESSION_ENCRYPT', 'SESSION_SECURE_COOKIE',
    'CACHE_STORE', 'QUEUE_CONNECTION', 'MAIL_MAILER',
    'APP_DEMO_MODE', 'DEMO_ADMIN_ENABLED', 'VITE_HOT_FILE',
    'PREVIEW_ADMIN_KEY', 'ADMIN_PREVIEW_PASSWORD',
    'SESSION_CONNECTION', 'DB_CACHE_CONNECTION', 'DB_CACHE_LOCK_CONNECTION',
    'DB_QUEUE_CONNECTION', 'QUEUE_FAILED_DRIVER', 'DB_FOREIGN_KEYS',
    'FILESYSTEM_DISK', 'APP_MAINTENANCE_DRIVER', 'APP_MAINTENANCE_STORE'
)
$savedEnv = @{}
foreach ($k in $envKeys) {
    $savedEnv[$k] = [Environment]::GetEnvironmentVariable($k, 'Process')
}

$server = $null
$probeFile = $null
$exitCode = 1
try {
    # Build isolated candidate inside $candDir (never copy .env, storage, public/hot, bootstrap/cache/*.php, or *.sqlite*)
    $copyDirs = @('app', 'bootstrap', 'config', 'database\migrations', 'database\seeders', 'database\factories', 'lang', 'resources', 'routes', 'public')
    $copyFiles = @('artisan', 'composer.json', 'composer.lock', 'package.json', 'package-lock.json')
    foreach ($f in $copyFiles) {
        $src = Join-Path $repoRoot $f
        if (Test-Path -LiteralPath $src -PathType Leaf) {
            Copy-Item -LiteralPath $src -Destination (Join-Path $candDir $f) -Force
        }
    }
    foreach ($d in $copyDirs) {
        $srcDir = Join-Path $repoRoot $d
        if (-not (Test-Path -LiteralPath $srcDir)) { continue }
        $dstDir = Join-Path $candDir $d
        New-Item -ItemType Directory -Path $dstDir -Force | Out-Null
        Get-ChildItem -LiteralPath $srcDir -Recurse -File | ForEach-Object {
            $rel = $_.FullName.Substring($srcDir.Length).TrimStart('\', '/')
            if ($d -eq 'public' -and ($rel -eq 'hot' -or $rel -match '^hot$')) { return }
            if ($d -eq 'bootstrap' -and $rel -match '^cache\\.*\.php$') { return }
            if ($_.Extension -eq '.sqlite' -or $_.Name -like '*.sqlite-*') { return }
            $target = Join-Path $dstDir $rel
            $tParent = Split-Path -Parent $target
            if (-not (Test-Path -LiteralPath $tParent)) { New-Item -ItemType Directory -Path $tParent -Force | Out-Null }
            Copy-Item -LiteralPath $_.FullName -Destination $target -Force
        }
    }

    # Create fresh writable directories inside candidate only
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
    foreach ($wd in $writableDirs) {
        New-Item -ItemType Directory -Path (Join-Path $candDir $wd) -Force | Out-Null
    }

    # Share trusted local vendor via junction; fall back to local copy with /XJ if junction is denied
    $srcVendor = Join-Path $repoRoot 'vendor'
    $dstVendor = Join-Path $candDir 'vendor'
    if (-not (Test-Path -LiteralPath $srcVendor)) {
        throw "vendor/ missing in repo root: $srcVendor"
    }
    $junctionOk = $false
    $prevEap = $ErrorActionPreference
    $ErrorActionPreference = 'Continue'
    try {
        cmd /c mklink /J "$dstVendor" "$srcVendor" 2>$null | Out-Null
        $junctionOk = ($LASTEXITCODE -eq 0)
    } catch {
        $junctionOk = $false
    } finally {
        $ErrorActionPreference = $prevEap
    }
    if (-not $junctionOk) {
        robocopy "$srcVendor" "$dstVendor" /E /XJ /NFL /NDL /NJH /NJS /NC /NS | Out-Null
        if ($LASTEXITCODE -ge 8) {
            throw "Failed to copy vendor directory into isolated candidate (robocopy exit $LASTEXITCODE)"
        }
    }

    # Generate fresh cryptographically secure temporary APP_KEY (32 random bytes for AES-256-CBC)
    $keyBytes = New-Object byte[] 32
    $rng = [System.Security.Cryptography.RandomNumberGenerator]::Create()
    try { $rng.GetBytes($keyBytes) } finally { $rng.Dispose() }
    $tempAppKey = 'base64:' + [Convert]::ToBase64String($keyBytes)

    # Write minimal test-only .env inside disposable candidate (never copy source .env)
    $envLines = @(
        'APP_NAME=NxTPerson',
        'APP_ENV=testing',
        'APP_DEBUG=false',
        "APP_URL=http://127.0.0.1:$Port",
        "APP_KEY=$tempAppKey",
        'APP_CIPHER=AES-256-CBC',
        'DB_CONNECTION=sqlite',
        "DB_DATABASE=`"$($tmpDb -replace '\\', '/')`"",
        'DB_URL=',
        'SESSION_DRIVER=file',
        'SESSION_SECURE_COOKIE=false',
        'CACHE_STORE=file',
        'QUEUE_CONNECTION=sync',
        'MAIL_MAILER=array',
        'APP_DEMO_MODE=false',
        'DEMO_ADMIN_ENABLED=false'
    )
    [System.IO.File]::WriteAllLines((Join-Path $candDir '.env'), $envLines, (New-Object System.Text.UTF8Encoding($false)))
    New-Item -ItemType File -Path $tmpDb -Force | Out-Null

    Set-Location -LiteralPath $candDir
    Write-Stage 'candidate' 'PASS' "isolated candidate created with disposable .env and temp APP_KEY"

    $env:APP_ENV = 'testing'
    $env:APP_DEBUG = 'false'
    $env:APP_URL = "http://127.0.0.1:$Port"
    $env:APP_KEY = $tempAppKey
    $env:DB_CONNECTION = 'sqlite'
    $env:DB_DATABASE = $tmpDb
    $env:DB_URL = ''
    $env:SESSION_DRIVER = 'file'
    $env:SESSION_SECURE_COOKIE = 'false'
    $env:CACHE_STORE = 'file'
    $env:QUEUE_CONNECTION = 'sync'
    $env:MAIL_MAILER = 'array'
    $env:APP_DEMO_MODE = 'false'
    $env:DEMO_ADMIN_ENABLED = 'false'
    $env:PREVIEW_ADMIN_KEY = ''
    $env:ADMIN_PREVIEW_PASSWORD = ''
    $env:SESSION_CONNECTION = ''
    $env:DB_CACHE_CONNECTION = ''
    $env:DB_CACHE_LOCK_CONNECTION = ''
    $env:DB_QUEUE_CONNECTION = ''
    $env:QUEUE_FAILED_DRIVER = 'null'
    $env:DB_FOREIGN_KEYS = 'true'
    $env:FILESYSTEM_DISK = 'local'
    $env:APP_MAINTENANCE_DRIVER = 'file'
    $env:APP_MAINTENANCE_STORE = 'file'
    # IMPORTANT: Must use RELATIVE paths — Laravel 13 prepends $basePath on Windows drive-letter paths (causes doubled path error in PackageManifest.php)
    $env:APP_CONFIG_CACHE = 'bootstrap/cache/config.php'
    $env:APP_ROUTES_CACHE = 'bootstrap/cache/routes-v7.php'
    $env:APP_EVENTS_CACHE = 'bootstrap/cache/events.php'
    $env:APP_PACKAGES_CACHE = 'bootstrap/cache/packages.php'
    $env:APP_SERVICES_CACHE = 'bootstrap/cache/services.php'
    $env:VIEW_COMPILED_PATH = (Join-Path $candDir 'storage\framework\views')
    $env:VITE_HOT_FILE = (Join-Path $candDir 'nonexistent-vite-hot')

    # Verify ACTUAL resolved Laravel config, APP_KEY cipher length, & exact SQLite file identity before migrating
    $guardCode = @'
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();
$appKey = (string) config('app.key');
$cipher = (string) config('app.cipher');
if (!str_starts_with($appKey, 'base64:') || strlen((string) base64_decode(substr($appKey, 7), true)) !== 32) {
    fwrite(STDERR, 'KEY_GUARD: invalid temporary APP_KEY for cipher ' . $cipher . PHP_EOL); exit(10);
}
$conn = config('database.default');
$cfgUrl = config('database.connections.sqlite.url');
$cfgDriver = config('database.connections.sqlite.driver');
$cfgDb = (string) (config('database.connections.sqlite.database') ?? '');
$expectedEnv = (string) getenv('DB_DATABASE');
if ($conn !== 'sqlite' || $cfgDriver !== 'sqlite') { fwrite(STDERR, 'DB_GUARD: non-sqlite connection/driver' . PHP_EOL); exit(11); }
if ($cfgUrl !== null && $cfgUrl !== '') { fwrite(STDERR, 'DB_GUARD: unexpected sqlite.url override' . PHP_EOL); exit(12); }
if ($cfgDb === '' || $expectedEnv === '' || !is_file($cfgDb) || !is_file($expectedEnv)) { fwrite(STDERR, 'DB_GUARD: empty or missing db file' . PHP_EOL); exit(13); }
$actualReal = realpath($cfgDb);
$expectedReal = realpath($expectedEnv);
if ($actualReal === false || $expectedReal === false || strcasecmp($actualReal, $expectedReal) !== 0) {
    fwrite(STDERR, 'DB_GUARD: resolved DB mismatch' . PHP_EOL); exit(14);
}
if (!config('database.connections.sqlite.foreign_key_constraints')) { fwrite(STDERR, 'DB_GUARD: foreign_key_constraints != true' . PHP_EOL); exit(15); }
$pragmaRows = Illuminate\Support\Facades\DB::connection('sqlite')->select('PRAGMA database_list');
if (empty($pragmaRows) || strcasecmp((string) realpath($pragmaRows[0]->file), $expectedReal) !== 0) {
    fwrite(STDERR, 'DB_GUARD: PRAGMA database_list mismatch' . PHP_EOL); exit(16);
}
if (config('mail.default') !== 'array') { fwrite(STDERR, 'MAIL_GUARD: mail.default != array' . PHP_EOL); exit(17); }
if (config('queue.default') !== 'sync') { fwrite(STDERR, 'QUEUE_GUARD: queue.default != sync' . PHP_EOL); exit(18); }
if (config('app.debug') !== false) { fwrite(STDERR, 'APP_GUARD: debug != false' . PHP_EOL); exit(19); }
if (config('app.demo_mode') || config('app.demo_admin_enabled')) { fwrite(STDERR, 'DEMO_GUARD: demo enabled' . PHP_EOL); exit(20); }
if (!empty(config('app.preview_admin_key')) || !empty(config('app.admin_preview_password'))) { fwrite(STDERR, 'DEMO_GUARD: preview admin key present' . PHP_EOL); exit(21); }
echo 'ISOLATION_OK|' . config('app.url') . '|cipher=' . $cipher . '|env=' . config('app.env') . PHP_EOL;
'@
    $guardOut = (php -r $guardCode 2>&1 | Out-String).Trim()
    if ($LASTEXITCODE -ne 0 -or $guardOut -notmatch '^ISOLATION_OK\|') {
        $safeGuard = Redact-Diagnostic $guardOut
        Write-Stage 'bootstrap-guard' 'FAIL' "exit=$LASTEXITCODE $safeGuard"
        throw "Pre-migration isolation guard failed (exit $LASTEXITCODE): $safeGuard"
    }
    Write-Stage 'bootstrap-guard' 'PASS' $guardOut

    $migOut = (php artisan migrate --force --no-interaction 2>&1 | Out-String).Trim()
    if ($LASTEXITCODE -ne 0) {
        $safeMig = Redact-Diagnostic $migOut
        Write-Stage 'migrate' 'FAIL' "exit=$LASTEXITCODE $safeMig"
        throw "Disposable migration failed (exit $LASTEXITCODE): $safeMig"
    }
    Write-Stage 'migrate' 'PASS' 'disposable sqlite migrations succeeded'

    # Place unique per-run readiness probe file (no permanent app route added)
    $probeName = "__nxt_k37_probe_$runId.txt"
    $probeFile = Join-Path $candDir "public\$probeName"
    [System.IO.File]::WriteAllText($probeFile, $runId, (New-Object System.Text.UTF8Encoding($false)))

    # Start single loopback-only PHP server using Laravel's router (serves static/probe files properly)
    $pubDir = Join-Path $candDir 'public'
    $laravelRouter = Join-Path $candDir 'vendor\laravel\framework\src\Illuminate\Foundation\resources\server.php'
    if (-not (Test-Path -LiteralPath $laravelRouter)) {
        throw "Laravel server router not found at: $laravelRouter"
    }
    $serverArgs = "-S 127.0.0.1:$Port -t `"$pubDir`" `"$laravelRouter`""
    $server = Start-Process -FilePath 'php' -ArgumentList $serverArgs -WorkingDirectory $pubDir -PassThru -WindowStyle Hidden

    # Bounded readiness polling verifying owned process liveness AND exact per-run identity
    $ready = $false
    $probeMismatch = $null
    $deadline = (Get-Date).AddSeconds(20)
    $probeUrl = "http://127.0.0.1:$Port/$probeName"
    while ((Get-Date) -lt $deadline) {
        if ($server.HasExited) {
            throw "Owned PHP server exited early with code $($server.ExitCode)"
        }
        try {
            $resp = Invoke-WebRequest -Uri $probeUrl -UseBasicParsing -TimeoutSec 2 -MaximumRedirection 0
            if ($resp.StatusCode -eq 200 -and $resp.Content.Trim() -eq $runId) {
                $ready = $true
                break
            }
            $probeMismatch = "Readiness probe returned unexpected identity or status ($($resp.StatusCode))"
            break
        } catch {
            Start-Sleep -Milliseconds 300
        }
    }
    if ($null -ne $probeMismatch) { throw $probeMismatch }
    if (-not $ready) {
        throw "Timed out waiting for owned loopback server identity probe at $probeUrl"
    }

    # Also verify Laravel application actually boots on / with bounded retries before launching browser matrix
    $bootOk = $false
    $bootStart = Get-Date
    $bootDeadline = $bootStart.AddSeconds($BootTimeoutSeconds)
    $bootLastErr = ''
    $bootAttempt = 0
    while ((Get-Date) -lt $bootDeadline) {
        if ($server.HasExited) {
            Write-Stage 'app-boot' 'FAIL' "owned PHP server exited early (code $($server.ExitCode))"
            throw "Owned PHP server exited early during boot check (code $($server.ExitCode))"
        }
        $bootAttempt++
        try {
            $bootResp = Invoke-WebRequest -Uri "http://127.0.0.1:$Port/" -UseBasicParsing -TimeoutSec 10 -MaximumRedirection 0
            if ($bootResp.StatusCode -ge 500) {
                Write-Stage 'app-boot' 'FAIL' "persistent HTTP $($bootResp.StatusCode) on /"
                throw "Application boot check on / returned HTTP $($bootResp.StatusCode)"
            }
            if ($bootResp.StatusCode -eq 200 -and $bootResp.Content -match 'NxTPerson') {
                $bootOk = $true
                break
            }
            $bootLastErr = "status=$($bootResp.StatusCode)"
        } catch {
            if ($_.Exception.Message -match 'returned HTTP 5\d\d') { throw }
            $respObj = $null
            if ($_.Exception.PSObject.Properties['Response']) { $respObj = $_.Exception.Response }
            if ($null -ne $respObj -and $respObj.PSObject.Properties['StatusCode']) {
                $sc = [int]$respObj.StatusCode
                if ($sc -ge 500) {
                    Write-Stage 'app-boot' 'FAIL' "HTTP $sc error response on /"
                    throw "Application boot check on / returned HTTP $sc"
                }
            }
            $bootLastErr = $_.Exception.Message
        }
        Start-Sleep -Milliseconds 500
    }
    $bootMs = [int]((Get-Date) - $bootStart).TotalMilliseconds
    if (-not $bootOk) {
        Write-Stage 'app-boot' 'FAIL' "timed out after ${bootMs}ms (${bootAttempt} attempts): $bootLastErr"
        throw "Application boot check on / failed after ${bootMs}ms: $bootLastErr"
    }
    Write-Stage 'server-probe' 'PASS' "owned loopback probe and GET / boot succeeded on 127.0.0.1:$Port (${bootMs}ms, attempts=$bootAttempt)"

    if ($DiagnosticOnly) {
        Write-Stage 'diagnostic-only' 'PASS' 'all launcher stages passed without invoking Playwright'
        $exitCode = 0
    } else {
        & $PythonExe $pyScript --base-url "http://127.0.0.1:$Port" --engines $Engines --mode $Mode --run-id $runId --out $outJson --md-out $outMd
        $exitCode = $LASTEXITCODE

        if ((Test-Path -LiteralPath $outJson) -and (Test-Path -LiteralPath $outMd)) {
            # Validate generated JSON contents and run identity before announcing success
            $valCode = "import runpy, pathlib, sys; r = runpy.run_path(sys.argv[1]); ok, msg = r['validate_written_report'](pathlib.Path(sys.argv[2]), sys.argv[3]); print(msg); sys.exit(0 if ok else 1)"
            $valOut = (& $PythonExe -c $valCode $pyScript $outJson $runId 2>&1 | Out-String).Trim()
            if ($LASTEXITCODE -ne 0) {
                Write-Error "Generated JSON report failed validation: $valOut"
                $exitCode = 1
            } else {
                Write-Host "K37 browser matrix report verified at: $outJson (exit=$exitCode)"
                Write-Host "Markdown summary: $outMd"
            }
        } else {
            Write-Error "Expected report files were not produced at $outJson (verifier exit=$exitCode)"
            if ($exitCode -eq 0) { $exitCode = 1 }
        }
    }
}
catch {
    Write-Error "K37 launcher error: $(Redact-Diagnostic $_.Exception.Message)"
    if ($exitCode -eq 0) { $exitCode = 1 }
}
finally {
    Set-Location -LiteralPath $origLoc.Path
    $serverConfirmedStopped = $true
    if ($null -ne $server -and -not $server.HasExited) {
        $serverConfirmedStopped = $false
        try {
            & taskkill /PID $server.Id /T /F 2>$null | Out-Null
            $exited = $server.WaitForExit(5000)
            if ($exited -and $server.HasExited) {
                $serverConfirmedStopped = $true
            } else {
                Write-Warning "Owned server PID $($server.Id) did not confirm exit within 5000ms; preserving disposable run directory ${runRoot}"
            }
        } catch {
            Write-Warning "Failed to terminate owned server PID $($server.Id): $($_.Exception.Message); preserving ${runRoot}"
        }
    }
    foreach ($k in $envKeys) {
        [Environment]::SetEnvironmentVariable($k, $savedEnv[$k], 'Process')
    }
    if (-not $serverConfirmedStopped) {
        Write-Warning "Cleanup incomplete (server exit unconfirmed). Diagnostic evidence preserved at: ${runRoot}"
        if ($exitCode -eq 0) { $exitCode = 1 }
    } else {
        # Remove vendor junction safely before removing candidate directory (NEVER recurse into repo vendor!)
        $dstVendorFinal = Join-Path $candDir 'vendor'
        $safeToRemoveRunRoot = $true
        if (Test-Path -LiteralPath $dstVendorFinal) {
            $vItem = Get-Item -LiteralPath $dstVendorFinal -Force
            if (($vItem.Attributes -band [System.IO.FileAttributes]::ReparsePoint) -ne 0) {
                try {
                    [System.IO.Directory]::Delete($dstVendorFinal, $false)
                } catch {
                    Write-Warning "Failed to unlink vendor junction ${dstVendorFinal}: $($_.Exception.Message)"
                }
                if (Test-Path -LiteralPath $dstVendorFinal) {
                    $stillReparse = ((Get-Item -LiteralPath $dstVendorFinal -Force).Attributes -band [System.IO.FileAttributes]::ReparsePoint) -ne 0
                    if ($stillReparse) {
                        Write-Warning "Skipping Remove-Item on ${runRoot} because vendor junction could not be removed safely."
                        $safeToRemoveRunRoot = $false
                        if ($exitCode -eq 0) { $exitCode = 1 }
                    }
                }
            }
        }
        if ($safeToRemoveRunRoot -and (Test-Path -LiteralPath $runRoot)) {
            try {
                Remove-Item -LiteralPath $runRoot -Recurse -Force
            } catch {
                Write-Warning "Cleanup warning removing disposable folder ${runRoot}: $($_.Exception.Message)"
                if ($exitCode -eq 0) { $exitCode = 1 }
            }
        }
    }
}

exit $exitCode
