# Sync shared agent skills (~/.agents/skills) into Claude Code (~/.claude/skills).
# Claude Code reads only ~/.claude/skills; npx skills, wp-sdlc setup.ps1 and other
# installers put global skills into ~/.agents/skills. This script mirrors them as
# junctions. It never deletes real folders or skill contents: it only creates
# missing links and removes broken or excluded links (links only).
#
# Usage:  powershell -ExecutionPolicy Bypass -File "$env:USERPROFILE\.claude\scripts\sync-agent-skills.ps1" [-WhatIf]
# Exclude: put one skill name per line in ~/.claude/skills-sync-exclude.txt to keep it
#          out of Claude Code (an existing link with that name is removed).

[CmdletBinding(SupportsShouldProcess = $true)]
param()

$ErrorActionPreference = 'Stop'
$src = Join-Path $env:USERPROFILE '.agents\skills'
$dst = Join-Path $env:USERPROFILE '.claude\skills'
$excludeFile = Join-Path $env:USERPROFILE '.claude\skills-sync-exclude.txt'
$exclude = @()
if (Test-Path -LiteralPath $excludeFile) {
    $exclude = @(Get-Content -LiteralPath $excludeFile | ForEach-Object { $_.Trim() } | Where-Object { $_ -and -not $_.StartsWith('#') })
}
if (-not (Test-Path -LiteralPath $dst)) { New-Item -ItemType Directory -Path $dst | Out-Null }

$created = 0; $removed = 0; $skipped = 0

# 1. Remove broken links and excluded links in ~/.claude/skills (links only, never real folders).
Get-ChildItem -LiteralPath $dst -Force -Directory | Where-Object { $_.LinkType } | ForEach-Object {
    $t = $_.Target | Select-Object -First 1
    $broken = -not $t -or -not (Test-Path -LiteralPath (Join-Path $t 'SKILL.md'))
    if ($broken -or ($exclude -contains $_.Name)) {
        if ($PSCmdlet.ShouldProcess($_.FullName, 'remove link')) {
            cmd /c rmdir "`"$($_.FullName)`"" | Out-Null
            $removed++
            Write-Host ("removed link: {0} ({1})" -f $_.Name, $(if ($broken) { 'broken' } else { 'excluded' }))
        }
    }
}

# 2. Link every valid skill from ~/.agents/skills that Claude Code does not have yet.
if (Test-Path -LiteralPath $src) {
    Get-ChildItem -LiteralPath $src -Force -Directory | ForEach-Object {
        $name = $_.Name
        if ($exclude -contains $name) { $skipped++; return }
        $target = if ($_.LinkType) { $_.Target | Select-Object -First 1 } else { $_.FullName }
        if (-not $target -or -not (Test-Path -LiteralPath (Join-Path $target 'SKILL.md'))) { return }
        $link = Join-Path $dst $name
        if (Test-Path -LiteralPath $link) { return }   # keep whatever already exists
        if ($PSCmdlet.ShouldProcess($link, "link -> $target")) {
            New-Item -ItemType Junction -Path $link -Target $target | Out-Null
            $created++
            Write-Host "linked: $name"
        }
    }
}

Write-Host "done: linked $created, removed $removed, excluded $skipped"
