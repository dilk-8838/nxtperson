<#
.SYNOPSIS
  Owner-run K37-FINAL self-hosted WOFF2 font acquisition script (Windows PowerShell 5.1 compatible).
  Downloads official Fontsource variable WOFF2 fonts + OFL-1.1 licenses for:
    - Plus Jakarta Sans (weights 400..800, variable WOFF2, latin)
    - Caveat (weights 400..700 variable WOFF2, covers 600 & 700, latin)
  Validates WOFF2 magic header ("wOF2"), prints byte sizes and SHA-256 hashes,
  never touches .env, databases, or existing servers.
#>
param(
    [switch]$Force,
    [string]$TargetDir = ''
)

$ErrorActionPreference = 'Stop'
[Net.ServicePointManager]::SecurityProtocol = [Net.SecurityProtocolType]::Tls12

$scriptDir = $PSScriptRoot
$repoRoot = Split-Path -Parent $scriptDir
if ([string]::IsNullOrWhiteSpace($TargetDir)) {
    $TargetDir = Join-Path $repoRoot 'public\fonts'
}
New-Item -ItemType Directory -Path $TargetDir -Force | Out-Null

$assets = @(
    @{
        Name    = 'plus-jakarta-sans-latin-wght-normal.woff2'
        Url     = 'https://cdn.jsdelivr.net/npm/@fontsource-variable/plus-jakarta-sans@5.2.5/files/plus-jakarta-sans-latin-wght-normal.woff2'
        IsWoff2 = $true
        MinSize = 10000
    },
    @{
        Name    = 'caveat-latin-wght-normal.woff2'
        Url     = 'https://cdn.jsdelivr.net/npm/@fontsource-variable/caveat@5.2.5/files/caveat-latin-wght-normal.woff2'
        IsWoff2 = $true
        MinSize = 10000
    },
    @{
        Name    = 'LICENSE-plus-jakarta-sans-OFL.txt'
        Url     = 'https://cdn.jsdelivr.net/npm/@fontsource-variable/plus-jakarta-sans@5.2.5/LICENSE'
        IsWoff2 = $false
        MinSize = 500
    },
    @{
        Name    = 'LICENSE-caveat-OFL.txt'
        Url     = 'https://cdn.jsdelivr.net/npm/@fontsource-variable/caveat@5.2.5/LICENSE'
        IsWoff2 = $false
        MinSize = 500
    }
)

Write-Host "=== K37-FINAL Self-Hosted Font Acquisition ==="
Write-Host "Target directory: $TargetDir"

foreach ($a in $assets) {
    $dest = Join-Path $TargetDir $a.Name
    if ((Test-Path -LiteralPath $dest) -and (-not $Force)) {
        Write-Host "[SKIP] $($a.Name) already exists (use -Force to re-download)"
        continue
    }
    $tmp = "$dest.tmp"
    try {
        Invoke-WebRequest -Uri $a.Url -OutFile $tmp -UseBasicParsing -TimeoutSec 30
        $bytes = [System.IO.File]::ReadAllBytes($tmp)
        if ($bytes.Length -lt $a.MinSize) {
            throw "Downloaded file too small ($($bytes.Length) bytes < $($a.MinSize)): $($a.Name)"
        }
        if ($a.IsWoff2) {
            # Verify WOFF2 magic header: 0x77 0x4F 0x46 0x32 ('wOF2')
            if ($bytes[0] -ne 0x77 -or $bytes[1] -ne 0x4F -or $bytes[2] -ne 0x46 -or $bytes[3] -ne 0x32) {
                throw "Invalid WOFF2 magic header for $($a.Name)"
            }
        }
        Move-Item -LiteralPath $tmp -Destination $dest -Force
        $hash = (Get-FileHash -LiteralPath $dest -Algorithm SHA256).Hash
        Write-Host "[PASS] $($a.Name) | bytes=$($bytes.Length) | sha256=$hash"
    } catch {
        if (Test-Path -LiteralPath $tmp) {
            Remove-Item -LiteralPath $tmp -Force -ErrorAction SilentlyContinue
        }
        throw "Failed acquiring $($a.Name): $($_.Exception.Message)"
    }
}

Write-Host "Next step: after confirming all 4 files above, add @font-face rules in resources/css/app.css (font-display: swap), remove the Google Fonts <link> lines in resources/views/layouts/app.blade.php, run npm run build, and re-run Chromium smoke."
exit 0
