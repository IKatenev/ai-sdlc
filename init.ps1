<#
.SYNOPSIS
  Lightweight AI-SDLC initializer: OpenSpec + shared agent instructions + optional profile.

.EXAMPLE
  .\init.ps1 -ProjectPath "C:\path\to\project"
  .\init.ps1 -ProjectPath "C:\path\to\project" -Profile wordpress
  .\init.ps1 -ProjectPath "C:\path\to\project" -Profile woocommerce -Turnkey

  Profiles: wordpress, woocommerce (= wordpress + woocommerce), frontend,
  nextjs (= frontend + nextjs), fullstack (= frontend + fullstack), laravel (= frontend + laravel).
  -Turnkey adds brief/design-sources/acceptance/deployment/handover files for a full project.

.NOTES
  Safe to rerun. This script never overwrites or deletes existing files; it only
  creates missing files or appends one marked block to an existing AGENTS.md/CLAUDE.md.
  It runs `openspec init` only when an integration is missing; OpenSpec itself may
  clean up legacy OpenSpec integration files then. Commit first and review git status.
#>
[CmdletBinding()]
param(
    [Parameter(Mandatory = $true)][string]$ProjectPath,
    [ValidateSet('wordpress', 'woocommerce', 'frontend', 'nextjs', 'fullstack', 'laravel')][string]$Profile,
    [switch]$Turnkey
)

Set-StrictMode -Version 2
$ErrorActionPreference = 'Stop'

$Begin = '<!-- ai-sdlc:begin -->'
$Utf8 = New-Object System.Text.UTF8Encoding($false)
$Tools = 'claude,codex,opencode'   # one string: unquoted a,b,c is an array in PowerShell
$TemplateRoot = $PSScriptRoot
$script:Warnings = 0

# A profile is composed from parts in profiles\; the first part is the base checklist.
$ProfileParts = @{
    wordpress   = @('wordpress')
    woocommerce = @('wordpress', 'woocommerce')
    frontend    = @('frontend')
    nextjs      = @('frontend', 'nextjs')
    fullstack   = @('frontend', 'fullstack')
    laravel     = @('frontend', 'laravel')
}
# Skills each part relies on; missing ones only produce a warning (see SKILLS.md).
$SkillHints = @{
    base        = @('pragmatic-orchestration', 'bug-fix-protocol')
    wordpress   = @('wordpress-router', 'wp-wpcli-and-ops', 'wp-plugin-development')
    woocommerce = @('woocommerce-plugin-dev', 'woo-checkout-qa')
    frontend    = @('playwright-cli', 'web-quality-audit')
    nextjs      = @('shadcn')
    fullstack   = @()
    laravel     = @()
}
$TurnkeyFiles = @('brief.md', 'design-sources.md', 'acceptance.md', 'deployment.md', 'handover.md')

function Say([string]$Tag, [string]$Msg) { Write-Host ('  [{0}] {1}' -f $Tag, $Msg) }
function Warn([string]$Msg) { Write-Host "  [warn] $Msg" -ForegroundColor Yellow; $script:Warnings++ }
function Fail([string]$Msg) { Write-Host "FAILED: $Msg" -ForegroundColor Red; exit 1 }

function Invoke-Native([string]$Exe, [string[]]$Arguments) {
    # PS 5.1 turns native stderr into terminating errors under 'Stop'.
    $prev = $ErrorActionPreference; $ErrorActionPreference = 'Continue'
    try { $out = & $Exe @Arguments 2>&1 | ForEach-Object { "$_" } }
    finally { $ErrorActionPreference = $prev }
    [pscustomobject]@{ Code = $LASTEXITCODE; Output = ($out -join "`n") }
}

function Get-Template([string]$RelPath) {
    $p = Join-Path $TemplateRoot $RelPath
    if (-not (Test-Path -LiteralPath $p -PathType Leaf)) { Fail "template file missing: $p" }
    [IO.File]::ReadAllText($p)
}

function Get-Block([string]$Text) {
    # The marked AI-SDLC block (begin..end) from a template.
    $m = [regex]::Match($Text, '(?s)<!-- ai-sdlc:begin -->.*?<!-- ai-sdlc:end -->')
    if (-not $m.Success) { Fail 'template has no ai-sdlc block' }
    $m.Value
}

function New-FileIfMissing([string]$RelPath, [string]$Text) {
    $path = Join-Path $ProjectRoot $RelPath
    if (Test-Path -LiteralPath $path) { Say 'skip' "$RelPath exists"; return }
    [void][IO.Directory]::CreateDirectory((Split-Path -Parent $path))
    $fs = [IO.File]::Open($path, [IO.FileMode]::CreateNew)   # CreateNew never overwrites
    try { $b = $Utf8.GetBytes($Text); $fs.Write($b, 0, $b.Length) } finally { $fs.Dispose() }
    Say 'created' $RelPath
}

function Add-BlockIfMissing([string]$RelPath, [string]$Block, [string]$SkipIfContains) {
    $path = Join-Path $ProjectRoot $RelPath
    $item = Get-Item -LiteralPath $path -Force
    if ($item.Attributes -band [IO.FileAttributes]::ReparsePoint) {
        Warn "$RelPath is a link; left unchanged. Add the AI-SDLC reference manually if needed."; return
    }
    $bytes = [IO.File]::ReadAllBytes($path)
    if ($bytes.Length -ge 2 -and (($bytes[0] -eq 0xFF -and $bytes[1] -eq 0xFE) -or ($bytes[0] -eq 0xFE -and $bytes[1] -eq 0xFF))) {
        Warn "$RelPath is UTF-16; left unchanged. Add the AI-SDLC block manually."; return
    }
    $text = [IO.File]::ReadAllText($path)
    if ($text.Contains($Begin)) { Say 'skip' "$RelPath already has the AI-SDLC block"; return }
    if ($SkipIfContains -and $text.Contains($SkipIfContains)) { Say 'skip' "$RelPath already contains $SkipIfContains"; return }
    $nl = if ($text.Contains("`r`n")) { "`r`n" } else { "`n" }
    $add = ($Block -replace "`r?`n", $nl)
    $sep = if ($text.Length -eq 0) { '' } elseif ($text.EndsWith("`n")) { $nl } else { $nl + $nl }
    [IO.File]::AppendAllText($path, $sep + $add + $nl, $Utf8)
    Warn "$RelPath existed: appended the AI-SDLC block at the end, original content untouched. Review it for conflicting rules."
}

# ---- 1. Validate everything before writing anything -------------------------

Write-Host 'AI-SDLC init'
if (-not ($ProjectPath -match '^[A-Za-z]:\\' -or $ProjectPath -match '^\\\\')) { Fail "ProjectPath must be absolute: $ProjectPath" }
if (-not (Test-Path -LiteralPath $ProjectPath -PathType Container)) { Fail "directory not found: $ProjectPath" }
$ProjectRoot = (Get-Item -LiteralPath $ProjectPath -Force).FullName.TrimEnd('\')
$tplRoot = (Get-Item -LiteralPath $TemplateRoot -Force).FullName.TrimEnd('\')
# Reject the template directory and its subdirectories, but not siblings such as ai-sdlc-demo.
if ($ProjectRoot.Equals($tplRoot, [StringComparison]::OrdinalIgnoreCase) -or
    $ProjectRoot.StartsWith($tplRoot + '\', [StringComparison]::OrdinalIgnoreCase)) { Fail 'ProjectPath points into the template directory' }

$agentsTpl = Get-Template 'templates\AGENTS.md'
$claudeTpl = Get-Template 'templates\CLAUDE.md'
$contextTpl = Get-Template 'templates\project-context.md'
$profileTpl = $null
if ($Profile) {
    $parts = foreach ($part in $ProfileParts[$Profile]) {
        (Get-Template "profiles\$part.md") -replace '(?m)^<!-- ai-sdlc:profile=[\w-]+ -->\r?\n', ''
    }
    $composed = ("<!-- ai-sdlc:profile=$Profile -->`n<!-- composed from: {0} -->`n" -f ($ProfileParts[$Profile] -join ' + ')) + ($parts -join "`n")
    $profileTpl = $composed.Replace('{{AI_SDLC_ROOT}}', $tplRoot)
}
$turnkeyTpl = @{}
if ($Turnkey) { foreach ($f in $TurnkeyFiles) { $turnkeyTpl[$f] = Get-Template "templates\turnkey\$f" } }

$profilePath = Join-Path $ProjectRoot '.ai-sdlc\profile.md'
if ($Profile -and (Test-Path -LiteralPath $profilePath)) {
    $m = [regex]::Match([IO.File]::ReadAllText($profilePath), 'ai-sdlc:profile=([\w-]+)')
    $active = if ($m.Success) { $m.Groups[1].Value } else { 'unknown' }
    if ($active -ne $Profile) { Fail "profile '$active' is already active in .ai-sdlc\profile.md; not replaced. Delete that file to switch profiles." }
}

$openspec = Get-Command openspec -CommandType Application -ErrorAction SilentlyContinue | Select-Object -First 1
if (-not $openspec) { Fail 'openspec CLI not found on PATH (npm install -g @fission-ai/openspec)' }
$openspec = $openspec.Source
$r = Invoke-Native $openspec @('config', 'get', 'profile')
if ($r.Output.Trim() -ne 'custom') { Fail "global OpenSpec profile is '$($r.Output.Trim())', expected 'custom'. Run: openspec config profile" }
$r = Invoke-Native $openspec @('config', 'get', 'workflows')
if ($r.Output -notmatch '"verify"') { Fail "custom OpenSpec profile has no 'verify' workflow. Run: openspec config profile" }
Say 'ok' "project: $ProjectRoot"
Say 'ok' 'OpenSpec custom profile with verify workflow'
if (-not (Test-Path -LiteralPath (Join-Path $ProjectRoot '.git'))) { Warn 'not a Git repository; run git init before relying on reviews and diffs' }

# ---- 2. Generic initialization -----------------------------------------------

Push-Location -LiteralPath $ProjectRoot
try {
    $integration = @('openspec\config.yaml', '.claude\skills\openspec-verify-change\SKILL.md',
        '.agents\skills\openspec-verify-change\SKILL.md', '.opencode\skills\openspec-verify-change\SKILL.md')
    $missing = @($integration | Where-Object { -not (Test-Path -LiteralPath (Join-Path $ProjectRoot $_)) })
    if ($missing.Count -eq 0) {
        Say 'skip' 'OpenSpec already initialized for Claude Code, Codex and OpenCode (refresh with: openspec update)'
    } else {
        # Path is passed as '.' so batch shims never see special characters.
        $r = Invoke-Native $openspec @('init', '--tools', $Tools, '--profile', 'custom', '--no-animation', '.')
        if ($r.Code -ne 0) { Write-Host $r.Output; Fail "openspec init exited with $($r.Code); check git status in the project" }
        $still = @($integration | Where-Object { -not (Test-Path -LiteralPath (Join-Path $ProjectRoot $_)) })
        if ($still.Count -gt 0) { Fail "openspec init finished but these are missing: $($still -join ', ')" }
        Say 'created' 'OpenSpec (openspec/, .claude/, .agents/skills/, .opencode/)'
    }
} finally { Pop-Location }

if (Test-Path -LiteralPath (Join-Path $ProjectRoot 'AGENTS.md')) { Add-BlockIfMissing 'AGENTS.md' (Get-Block $agentsTpl) $null }
else { New-FileIfMissing 'AGENTS.md' $agentsTpl }

if (Test-Path -LiteralPath (Join-Path $ProjectRoot 'CLAUDE.md')) { Add-BlockIfMissing 'CLAUDE.md' (Get-Block $claudeTpl) '@AGENTS.md' }
else { New-FileIfMissing 'CLAUDE.md' $claudeTpl }

New-FileIfMissing '.ai-sdlc\project-context.md' $contextTpl

# ---- 3. Specialized initialization -------------------------------------------

if ($Profile) {
    if (Test-Path -LiteralPath $profilePath) { Say 'skip' "profile '$Profile' already active" }
    else { New-FileIfMissing '.ai-sdlc\profile.md' $profileTpl }
}

if ($Turnkey) {
    foreach ($f in $TurnkeyFiles) { New-FileIfMissing ".ai-sdlc\$f" $turnkeyTpl[$f] }
}

# ---- 4. Skills check (warning only) ------------------------------------------

$wanted = @($SkillHints['base'])
if ($Profile) { foreach ($part in $ProfileParts[$Profile]) { $wanted += $SkillHints[$part] } }
$skillRoots = @((Join-Path $env:USERPROFILE '.claude\skills'), (Join-Path $env:USERPROFILE '.agents\skills'))
$missingSkills = @($wanted | Select-Object -Unique | Where-Object {
        $name = $_
        -not @($skillRoots | Where-Object { Test-Path -LiteralPath (Join-Path $_ "$name\SKILL.md") }).Count
    })
if ($missingSkills.Count -gt 0) { Warn ("skills not found on this PC: {0}. Work continues without them; see SKILLS.md." -f ($missingSkills -join ', ')) }
else { Say 'ok' 'skills used by this profile are installed' }

# ---- Done --------------------------------------------------------------------

Write-Host ''
Write-Host ("Done ({0} warning(s)). Start an orchestrator:" -f $script:Warnings) -ForegroundColor Green
Write-Host "  cd `"$ProjectRoot`""
Write-Host '  claude    # Claude Code'
Write-Host '  codex     # Codex'
if ($Profile) { Write-Host "Then ask it: Run the setup in .ai-sdlc/profile.md and fill .ai-sdlc/project-context.md." }
else { Write-Host "Optional: .\init.ps1 -ProjectPath `"$ProjectRoot`" -Profile wordpress|woocommerce|frontend|nextjs|fullstack|laravel [-Turnkey]" }
if ($Turnkey) { Write-Host "Turnkey: fill .ai-sdlc/brief.md with the user first, then design-sources.md; acceptance.md and deployment.md before launch." }
Write-Host "Site/project MCP servers go into project configs only (see README, section MCP)."
exit 0
