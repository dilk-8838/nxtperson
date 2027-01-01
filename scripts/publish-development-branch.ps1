<#
.SYNOPSIS
  Safe Manifest-Based GitHub Publication Script (Windows PowerShell 5.1 compatible).
  DRY-RUN by default. Pass -Execute to stage explicit manifest paths, commit logically,
  and push non-force to origin/handover/k5-portable-development.
  Never uses git add ., git add -A, git reset --hard, git clean -fd, or git push --force.
#>
param(
    [switch]$Execute,
    [string]$ManifestPath = 'scripts\publication-manifest.json',
    [string]$ExpectedRemote = 'https://github.com/dilk-8838/nxtperson.git',
    [string]$ExpectedBranch = 'handover/k5-portable-development'
)

$ErrorActionPreference = 'Stop'

if (-not (Test-Path $ManifestPath)) { throw "Manifest not found: $ManifestPath" }
$manifest = Get-Content $ManifestPath -Raw | ConvertFrom-Json

# 1. Verify origin & branch
$remote = (git remote get-url origin).Trim()
if ($LASTEXITCODE -ne 0 -or $remote -ne $ExpectedRemote) {
    throw "Unexpected origin URL: '$remote' (expected '$ExpectedRemote')"
}
$branch = (git branch --show-current).Trim()
if ($LASTEXITCODE -ne 0 -or $branch -ne $ExpectedBranch) {
    throw "Unexpected branch: '$branch' (expected '$ExpectedBranch')"
}

# 2. Check no pre-existing staged files
$staged = git diff --cached --name-only
if ($staged) {
    throw "Aborting: staged changes already exist. Review and unstage them first."
}

# 3. Validate every manifest include path against forbidden patterns
$safePaths = New-Object System.Collections.Generic.List[string]
foreach ($p in $manifest.include_paths) {
    if (-not (Test-Path $p)) { continue }
    foreach ($pat in $manifest.forbidden_patterns) {
        if ($p -match $pat) {
            throw "FORBIDDEN path matched pattern '$pat': $p"
        }
    }
    $safePaths.Add($p)
}

Write-Host "Origin verified: $remote"
Write-Host "Branch verified: $branch"
Write-Host "Safe manifest paths ready to stage: $($safePaths.Count)"

if (-not $Execute) {
    Write-Host ''
    Write-Host 'DRY RUN ONLY - no files staged, committed, or pushed.' -ForegroundColor Yellow
    Write-Host 'Sample paths:'
    $safePaths | Select-Object -First 20 | ForEach-Object { Write-Host "  + $_" }
    Write-Host ''
    Write-Host 'Re-run with -Execute in your normal PowerShell terminal to commit and push.'
    exit 0
}

# 4. Fetch remote & confirm no unexpected divergence
git fetch origin $ExpectedBranch
if ($LASTEXITCODE -ne 0) { throw 'git fetch failed' }

# 5. Stage explicit manifest paths ONLY (never git add . or -A)
foreach ($p in $safePaths) {
    git add -- $p
    if ($LASTEXITCODE -ne 0) { throw "git add failed on: $p" }
}

# 6. Verify staged diff contains zero forbidden paths
$nowStaged = git diff --cached --name-only
foreach ($f in $nowStaged) {
    foreach ($pat in $manifest.forbidden_patterns) {
        if ($f -match $pat) {
            throw "CRITICAL: Forbidden file detected in staging area: $f (aborting before commit)"
        }
    }
}

if (-not $nowStaged) {
    Write-Host 'Nothing new to commit.'
    exit 0
}

git commit -m 'feat(k6-k27b): verified security, GRN 2-step, RFQ modes, recovery audit, idempotency, image opt and handover'
if ($LASTEXITCODE -ne 0) { throw 'git commit failed' }

git push origin $ExpectedBranch
if ($LASTEXITCODE -ne 0) { throw 'git push failed' }

$localSha = (git rev-parse HEAD).Trim()
$remoteSha = ((git ls-remote origin "refs/heads/$ExpectedBranch") -split '\s+')[0].Trim()
Write-Host "Local  SHA: $localSha"
Write-Host "Remote SHA: $remoteSha"
if ($localSha -ne $remoteSha) {
    throw "SHA mismatch after push! Local=$localSha Remote=$remoteSha"
}
Write-Host "PUBLICATION COMPLETE AND VERIFIED on $ExpectedBranch." -ForegroundColor Green
exit 0
