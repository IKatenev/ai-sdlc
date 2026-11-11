# AI-SDLC template

Connects existing tools to a project: OpenSpec (specs), Claude Code or Codex (orchestrator), Porch / `pragmatic-orchestration` (delegation and review), OpenCode (workers). Nothing here reimplements them.

```text
init.ps1                     initializer (Windows PowerShell 5.1+)
templates/AGENTS.md          shared agent instructions (marked block)
templates/CLAUDE.md          imports AGENTS.md for Claude Code
templates/project-context.md empty fact sheet the agent fills in
profiles/*.md                wordpress | frontend | fullstack setup checklists
```

## Prerequisites

- Git, Claude Code and/or Codex, OpenCode 2.2.6+ (authenticated with the providers you use)
- OpenSpec CLI with the global **custom** profile including `verify` (`openspec config list`; change with `openspec config profile`)
- For Porch delegation on Windows: Git for Windows (Git Bash) and a real `python3` on PATH. With the Python install manager, add `%LOCALAPPDATA%\Python\bin` to your user PATH (otherwise `python3` hits the Microsoft Store alias):

  ```powershell
  [Environment]::SetEnvironmentVariable('Path', "$env:LOCALAPPDATA\Python\bin;" + [Environment]::GetEnvironmentVariable('Path','User'), 'User')
  ```

## Generic initialization

```powershell
.\init.ps1 -ProjectPath "C:\path\to\project"
```

Runs `openspec init --tools claude,codex,opencode --profile custom` (skipped when already done), creates `AGENTS.md`, `CLAUDE.md` and `.ai-sdlc/project-context.md` if missing. An existing `AGENTS.md`/`CLAUDE.md` is never rewritten: one marked block is appended (or nothing, if `CLAUDE.md` already imports `@AGENTS.md`) and the script tells you to review it. Safe to rerun. The script itself deletes nothing, but when it runs `openspec init`, OpenSpec may remove or replace legacy OpenSpec integration files (old commands, skills); `config.yaml`, specs and changes were preserved in our tests. Commit first and check `git status` afterwards. No MCP servers, packages or credentials are touched.

## Specialized initialization

```powershell
.\init.ps1 -ProjectPath "C:\path\to\project" -Profile wordpress   # or frontend, fullstack
```

Adds `.ai-sdlc/profile.md`. Then ask the agent: *"Run the setup in .ai-sdlc/profile.md and fill .ai-sdlc/project-context.md."* It inspects the project, records only what exists, and recommends (does not enable) relevant MCP servers. To switch profile, delete `.ai-sdlc/profile.md` and rerun.

## Start an orchestrator

```powershell
cd "C:\path\to\project"
claude   # Claude Code: reads CLAUDE.md -> @AGENTS.md
codex    # Codex: reads AGENTS.md
```

## Use OpenSpec

| | Claude Code | Codex | OpenCode |
|---|---|---|---|
| Propose | `/opsx:propose "idea"` | `$openspec-propose "idea"` | `/opsx-propose "idea"` |
| Implement | `/opsx:apply` | `$openspec-apply-change` | `/opsx-apply` |
| Verify | `/opsx:verify` | `$openspec-verify-change` | `/opsx-verify` |
| Archive | `/opsx:archive` | `$openspec-archive-change` | `/opsx-archive` |

CLI: `openspec list`, `openspec show <change>`, `openspec validate <change>`.

## Delegate through Porch

Ask the orchestrator to use the `pragmatic-orchestration` skill; it runs the commands itself. On Windows, `porch.cmd` is **not** usable for `review`/`delegate` (it resolves to WSL `bash.exe` and repeats the subcommand), so call the bash entrypoint:

```bash
# Git Bash (Claude Code's shell)
PORCH="$HOME/.agents/skills/pragmatic-orchestration/scripts/porch"
"$PORCH" --list-agents
"$PORCH" review code -a opencode-go-kimi-k3 --progress compact path/to/file
"$PORCH" delegate -a opencode-go-deepseek-v4-pro --name fix-login --prompt-file brief.md
```

```powershell
# PowerShell (Codex's shell)
& "C:\Program Files\Git\bin\bash.exe" "$env:USERPROFILE/.agents/skills/pragmatic-orchestration/scripts/porch" --list-agents
```

`review` is read-only; `delegate` has full write access to the repo. Always review the diff and run checks before accepting.

Before a write-capable `delegate`, check `opencode mcp list`: workers inherit global MCP servers, so disable any that are unrelated to this project (especially ones that can write to other sites).

To reject a worker's result, revert only its files (see `git status --short`): `git stash push -u -m worker-reject -- <paths>` (recoverable), or `git restore --staged --worktree -- <files>` plus `git clean -n -- <paths>` then `git clean -f -- <paths>` for new files. Avoid repository-wide `git restore .` / `git clean -fd`.

## Change the OpenCode worker model

Pick any OpenCode-backed profile with `-a` and override its model per run with `OPENCODE_MODEL` (effort: `OPENCODE_EFFORT`). List models with `opencode models`.

```bash
# OpenCode Go subscription
"$PORCH" delegate -a opencode-go-deepseek-v4-pro ...
# Official DeepSeek API (OpenCode's deepseek provider)
OPENCODE_MODEL=deepseek/deepseek-v4-pro "$PORCH" delegate -a opencode-go-deepseek-v4-pro ...
```

Permanent profile changes belong in Porch's own config (`PORCH_CONFIG` / skill `config.json`); provider credentials stay in OpenCode (`opencode auth login`).

## Update the template

Edit files here. `init.ps1` never overwrites existing project files: to adopt a newer block, delete the `<!-- ai-sdlc:begin -->...<!-- ai-sdlc:end -->` block (or the generated file) in the project and rerun `init.ps1`. Refresh OpenSpec's generated skills with `openspec update` in the project.
