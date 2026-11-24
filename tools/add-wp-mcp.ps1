<#
.SYNOPSIS
  Connect an MCP Adapter server of a LocalWP site (default: Elementor MCP) to Claude Code,
  Codex and/or OpenCode in PROJECT scope only, through WP-CLI over stdio (no passwords).

.EXAMPLE
  .\add-wp-mcp.ps1 -SitePath "C:\Users\Ivan\Local Sites\audio-atelier"
  .\add-wp-mcp.ps1 -SitePath "C:\Users\Ivan\Local Sites\audio-atelier" -Clients claude,codex,opencode
  .\add-wp-mcp.ps1 -SitePath "..." -Server mcp-adapter-default-server -WhatIf

.NOTES
  The site must be running in LocalWP (WP-CLI needs its database). Writes only:
  a WP-CLI launcher (.bat) in -LauncherDir, Claude Code local scope for the site folder,
  <site>\.codex\config.toml and <site>\opencode.json. Existing entries are left unchanged.
  Never touches global MCP configs.
#>
[CmdletBinding(SupportsShouldProcess = $true)]
param(
    [Parameter(Mandatory = $true)][string]$SitePath,
    [string]$Server = 'elementor-mcp-server',
    [string]$Name,
    [string]$User = 'admin',
    [string[]]$Clients = @('claude'),   # claude, codex, opencode; "a,b" also works with powershell -File
    [string]$LauncherDir = (Join-Path $env:USERPROFILE '.claude\local-wp'),
    [switch]$SkipServerCheck
)

Set-StrictMode -Version 2
$ErrorActionPreference = 'Stop'
function Say([string]$Tag, [string]$Msg) { Write-Host ('  [{0}] {1}' -f $Tag, $Msg) }
function Warn([string]$Msg) { Write-Host "  [warn] $Msg" -ForegroundColor Yellow }
function Fail([string]$Msg) { Write-Host "FAILED: $Msg" -ForegroundColor Red; exit 1 }

# powershell -File passes "claude,codex" as one string; split and validate it.
$Clients = @($Clients | ForEach-Object { $_ -split ',' } | ForEach-Object { $_.Trim().ToLowerInvariant() } | Where-Object { $_ })
$badClients = @($Clients | Where-Object { @('claude', 'codex', 'opencode') -notcontains $_ })
if ($badClients.Count -gt 0) { Fail ("unknown client(s): {0}. Use claude, codex, opencode." -f ($badClients -join ', ')) }

# ---- Resolve the LocalWP site ------------------------------------------------
if (-not (Test-Path -LiteralPath $SitePath -PathType Container)) { Fail "folder not found: $SitePath" }
$site = (Get-Item -LiteralPath $SitePath -Force).FullName.TrimEnd('\')
$slug = Split-Path $site -Leaf
if (-not $Name) { $Name = '{0}-{1}' -f $slug, ($Server -replace '-mcp-server$', '' -replace '-server$', '') }
$public = Join-Path $site 'app\public'
if (-not (Test-Path -LiteralPath (Join-Path $public 'wp-config.php'))) { Fail "not a LocalWP site (no app\public\wp-config.php): $site" }

$sitesJson = Join-Path $env:APPDATA 'Local\sites.json'
if (-not (Test-Path -LiteralPath $sitesJson)) { Fail "LocalWP sites.json not found: $sitesJson" }
$entry = $null
foreach ($p in (Get-Content -LiteralPath $sitesJson -Raw | ConvertFrom-Json).PSObject.Properties) {
    $raw = ($p.Value.path -replace '^~', $env:USERPROFILE) -replace '/', '\'
    if ([IO.Path]::GetFullPath($raw).TrimEnd('\') -ieq $site) { $entry = $p.Value; break }
}
if (-not $entry) { Fail "site not registered in LocalWP: $site" }

$phpVer = $entry.services.php.version
$phpRoot = Join-Path $env:APPDATA 'Local\lightning-services'
$phpDir = Get-ChildItem -LiteralPath $phpRoot -Directory -Filter "php-$phpVer+*" -ErrorAction SilentlyContinue | Select-Object -First 1
if (-not $phpDir) { Fail "PHP $phpVer not found in $phpRoot" }
$php = @('bin\win64\php.exe', 'bin\win32\php.exe') | ForEach-Object { Join-Path $phpDir.FullName $_ } |
    Where-Object { Test-Path -LiteralPath $_ } | Select-Object -First 1
if (-not $php) { Fail "php.exe not found under $($phpDir.FullName)" }
$ini = Join-Path $env:APPDATA "Local\run\$($entry.id)\conf\php\php.ini"
if (-not (Test-Path -LiteralPath $ini)) { Fail "site php.ini not found ($ini). Start the site in LocalWP once." }
$wpcli = Join-Path $env:LOCALAPPDATA 'Programs\Local\resources\extraResources\bin\wp-cli\wp-cli.phar'
if (-not (Test-Path -LiteralPath $wpcli)) { Fail "LocalWP WP-CLI not found: $wpcli" }

# ---- WP-CLI launcher -----------------------------------------------------------
$bat = Join-Path $LauncherDir "wp-$slug.bat"
if (Test-Path -LiteralPath $bat) { Say 'skip' "launcher exists: $bat" }
elseif ($PSCmdlet.ShouldProcess($bat, 'create WP-CLI launcher')) {
    New-Item -ItemType Directory -Force -Path $LauncherDir | Out-Null
    $text = "@echo off`r`nREM WP-CLI for Local site $slug (PHP $phpVer)`r`n`"$php`" -c `"$ini`" -d display_startup_errors=0 -d display_errors=0 `"$wpcli`" %*`r`n"
    [IO.File]::WriteAllText($bat, $text, (New-Object Text.UTF8Encoding($false)))
    Say 'created' $bat
}
$batFwd = $bat -replace '\\', '/'
$wpPath = $public -replace '\\', '/'
$serveArgs = @('mcp-adapter', 'serve', "--server=$Server", "--user=$User", "--path=$wpPath")

# ---- Check the site offers the server ---------------------------------------------
if (-not $SkipServerCheck -and (Test-Path -LiteralPath $bat)) {
    $prev = $ErrorActionPreference; $ErrorActionPreference = 'Continue'
    $out = (& cmd /c "`"$bat`" mcp-adapter list --path=`"$wpPath`" 2>&1" | ForEach-Object { "$_" }) -join "`n"
    $code = $LASTEXITCODE; $ErrorActionPreference = $prev
    if ($code -ne 0) { Fail "WP-CLI failed. Is the site running in LocalWP? $($out.Split("`n")[0])" }
    if ($out -notmatch "(?m)\b$([regex]::Escape($Server))\b") { Fail "this site does not offer '$Server'. Run: `"$bat`" mcp-adapter list --path=`"$wpPath`"" }
    Say 'ok' "site offers $Server"
}

# ---- Claude Code: local scope of the site folder -----------------------------------
if ($Clients -contains 'claude') {
    Push-Location -LiteralPath $site
    try {
        $prev = $ErrorActionPreference; $ErrorActionPreference = 'Continue'
        $null = & cmd /c "claude mcp get $Name 2>&1"; $exists = ($LASTEXITCODE -eq 0)
        $ErrorActionPreference = $prev
        if ($exists) { Say 'skip' "claude: $Name already configured for this folder" }
        elseif ($PSCmdlet.ShouldProcess("Claude Code local scope of $site", "add $Name")) {
            $cmdLine = "claude mcp add --scope local $Name -- `"$batFwd`" " + (($serveArgs | ForEach-Object { if ($_ -match ' ') { "`"$_`"" } else { $_ } }) -join ' ')
            & cmd /c "$cmdLine 2>&1" | ForEach-Object { "    $_" }
            if ($LASTEXITCODE -ne 0) { Fail 'claude mcp add failed' }
            Say 'added' "claude (local scope): $Name"
        }
    } finally { Pop-Location }
}

# ---- Codex: <site>\.codex\config.toml (trusted projects only) -----------------------
if ($Clients -contains 'codex') {
    $codexCfg = Join-Path $site '.codex\config.toml'
    $current = if (Test-Path -LiteralPath $codexCfg) { [IO.File]::ReadAllText($codexCfg) } else { '' }
    if ($current -match "(?m)^\s*\[mcp_servers\.$([regex]::Escape($Name))\]") { Say 'skip' "codex: $Name already in $codexCfg" }
    elseif ($PSCmdlet.ShouldProcess($codexCfg, "add [mcp_servers.$Name]")) {
        New-Item -ItemType Directory -Force -Path (Split-Path $codexCfg) | Out-Null
        $toml = ($serveArgs | ForEach-Object { '"' + ($_ -replace '\\', '\\' -replace '"', '\"') + '"' }) -join ', '
        $block = "# Site MCP via WP-CLI, project scope only. The site must be running in LocalWP.`n[mcp_servers.$Name]`ncommand = `"$batFwd`"`nargs = [$toml]`n"
        $sep = if ($current.Length -gt 0 -and -not $current.EndsWith("`n")) { "`n`n" } elseif ($current.Length -gt 0) { "`n" } else { '' }
        [IO.File]::WriteAllText($codexCfg, $current + $sep + $block, (New-Object Text.UTF8Encoding($false)))
        Say 'added' "codex: $codexCfg"
    }
    $globalCodex = Join-Path $env:USERPROFILE '.codex\config.toml'
    $trusted = $false
    if (Test-Path -LiteralPath $globalCodex) {
        $lines = [IO.File]::ReadAllLines($globalCodex)
        for ($i = 0; $i -lt $lines.Count; $i++) {
            $m = [regex]::Match($lines[$i], '^\[projects\.(?:"(?<d>[^"]+)"|''(?<s>[^'']+)'')\]')
            if (-not $m.Success) { continue }
            $path = if ($m.Groups['d'].Success) { $m.Groups['d'].Value -replace '\\\\', '\' } else { $m.Groups['s'].Value }
            if ($path.TrimEnd('\') -ine $site) { continue }
            for ($j = $i + 1; $j -lt $lines.Count -and $lines[$j] -notmatch '^\['; $j++) {
                if ($lines[$j] -match '^\s*trust_level\s*=\s*"trusted"') { $trusted = $true }
            }
        }
    }
    if (-not $trusted) { Warn "Codex loads .codex\config.toml only for trusted projects: open 'codex' in $site once and trust the folder." }
}

# ---- OpenCode: <site>\opencode.json -------------------------------------------------
if ($Clients -contains 'opencode') {
    $ocJsonc = Join-Path $site 'opencode.jsonc'
    $ocJson = Join-Path $site 'opencode.json'
    $ocHas = $false
    if (Test-Path -LiteralPath $ocJson) {
        $ocCfg = Get-Content -LiteralPath $ocJson -Raw | ConvertFrom-Json
        $ocHas = [bool]($ocCfg.PSObject.Properties['mcp'] -and $ocCfg.mcp.PSObject.Properties[$Name])
    }
    if (Test-Path -LiteralPath $ocJsonc) { Warn "opencode.jsonc exists in $site; add the server there manually." }
    elseif ($ocHas) { Say 'skip' "opencode: $Name already in $ocJson" }
    elseif ($PSCmdlet.ShouldProcess($ocJson, "add mcp.$Name")) {
        $js = Join-Path $env:TEMP ("ai-sdlc-oc-{0}.js" -f [guid]::NewGuid().ToString('N'))
        @'
const fs = require('fs');
const [file, name, ...command] = process.argv.slice(2);
const cfg = fs.existsSync(file) ? JSON.parse(fs.readFileSync(file, 'utf8')) : { $schema: 'https://opencode.ai/config.json' };
cfg.mcp = cfg.mcp || {};
if (cfg.mcp[name]) { console.log('exists'); process.exit(0); }
cfg.mcp[name] = { type: 'local', command, enabled: true };
fs.writeFileSync(file, JSON.stringify(cfg, null, 2) + '\n');
console.log('added');
'@ | Set-Content -LiteralPath $js -Encoding ASCII
        try { $res = & node $js $ocJson $Name $batFwd @serveArgs } finally { Remove-Item -LiteralPath $js -ErrorAction SilentlyContinue }
        if ($res -eq 'exists') { Say 'skip' "opencode: $Name already in $ocJson" } else { Say 'added' "opencode: $ocJson" }
    }
}

Write-Host ''
Write-Host "Done. Restart the agent in $site; the site must be running in LocalWP for the MCP server to connect." -ForegroundColor Green
