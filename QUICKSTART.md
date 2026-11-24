# AI-SDLC: быстрый старт

Подробности в [USER-GUIDE.md](USER-GUIDE.md). Блоки `powershell` — PowerShell, блоки `bash` — Git Bash (shell Claude Code), **Промпт** — текст для агента. Команды без префиксов, копируются как есть.

## 1. Один раз на ПК

> ⚠ Без этой правки Porch не работает: `python3` попадает на заглушку Microsoft Store (`Python was not found`).

```powershell
[Environment]::SetEnvironmentVariable('Path', "$env:LOCALAPPDATA\Python\bin;" + [Environment]::GetEnvironmentVariable('Path','User'), 'User')
```
Перезапусти терминалы, Claude Code и Codex. Проверка: `& "C:\Program Files\Git\bin\bash.exe" -lc "python3 --version"`. В `openspec config list` должны быть `profile: custom` и `verify`.

## 2. Инициализация проекта

```powershell
git -C "C:\abs\path\project" status    # существующий: закоммить изменения; новый: git init
cd "C:\Workspace\01_Projects\.assets-and-templates\ai-sdlc"
.\init.ps1 -ProjectPath "C:\abs\path\project" -Profile wordpress   # woocommerce | frontend | nextjs | fullstack | laravel | без -Profile
.\init.ps1 -ProjectPath "C:\abs\path\project" -Profile woocommerce -Turnkey   # сайт под ключ: + brief, design-sources, acceptance, deployment, handover
```
- Профили собираются из частей: `woocommerce` = wordpress + woocommerce, `nextjs` = frontend + nextjs, `fullstack` = frontend + fullstack, `laravel` = frontend + laravel.
- `[warn] skills not found` — на ПК нет скиллов, на которые опирается профиль. Работа идёт и без них; что поставить — в [SKILLS.md](SKILLS.md).
- Путь только абсолютный, повторный запуск безопасен. Если интеграции OpenSpec не хватает, `openspec init` может удалить или заменить устаревшие файлы интеграции (старые команды и скиллы). Поэтому сначала коммит, потом `git status`.
- В существующие `AGENTS.md`/`CLAUDE.md` дописывается блок (`[warn]`), проверь через `git diff`.
- Смена профиля: удали `.ai-sdlc\profile.md` и запусти скрипт с новым `-Profile`.

Затем в папке проекта запусти `claude` или `codex`. **Промпт:**
```text
Run the setup in .ai-sdlc/profile.md and fill .ai-sdlc/project-context.md. Verified facts only.
```
Проверь `project-context.md` и закоммить. MCP-серверы агент только рекомендует, подключаешь их ты, и только в проектные конфиги (не глобально). Сайт WordPress в LocalWP:
```powershell
.\tools\add-wp-mcp.ps1 -SitePath "C:\Users\Ivan\Local Sites\<сайт>" -Clients claude,codex,opencode
```
Проект под ключ: **Промпт:** `Fill .ai-sdlc/brief.md with me: ask the questions one block at a time.` Дальше фазы из `brief.md`, каждая заканчивается твоим «да».

## 3. Ежедневная работа

| Шаг | Claude Code | Codex |
|---|---|---|
| Продолжить сессию | `claude -c` | `codex resume --last` |
| План фичи | `/opsx:propose "идея"` | `$openspec-propose "идея"` |
| Реализация | `/opsx:apply` | `$openspec-apply-change` |
| Проверка | `/opsx:verify` | `$openspec-verify-change` |
| Архив | `/opsx:archive` | `$openspec-archive-change` |

Порядок: чистый `git status` → propose → **прочитай proposal.md и tasks.md** → apply или делегирование → verify + тесты → commit → archive.
Мелкий баг: без OpenSpec, просто опиши задачу агенту (production-баг: `Use bug-fix-protocol for this bug: ...`). Что в работе: `openspec list`, `openspec status --change <имя>`.

## 4. Делегирование через Porch

> ⚠ Worker пишет прямо в репозиторий без подтверждений. Перед запуском `git status` должен быть чистым.
> ⚠ Worker получает глобальный конфиг OpenCode и `opencode.json` проекта. MCP сайтов держи только в проектных конфигах; итоговый набор проверяй командой `opencode debug config` (`opencode mcp list` в v2.2.7 показывает «No MCP servers configured» даже при настроенных серверах).
```text
Use pragmatic-orchestration to delegate OpenSpec change "<имя>" to opencode-go-glm-5.3-flash
with --detach. Write a self-contained brief. Then review the diff, run checks and /opsx:verify before accepting.
```
Ручной контроль (обычно команды запускает оркестратор):
```bash
PORCH="$HOME/.agents/skills/pragmatic-orchestration/scripts/porch"
"$PORCH" delegate list --all          # найти RUN_ID
"$PORCH" delegate wait <RUN_ID>       # забрать результат (status / events — состояние)
"$PORCH" delegate steer <RUN_ID> "только валидатор, src/legacy не трогать"
```
> ⚠ В PowerShell не используй `porch.cmd` или `bash` (это WSL). Только Git Bash по полному пути:
```powershell
& "C:\Program Files\Git\bin\bash.exe" "$env:USERPROFILE/.agents/skills/pragmatic-orchestration/scripts/porch" delegate list --all
```

## 5. Выбор моделей

| Что | Как |
|---|---|
| Оркестратор | `/model` в чате; `claude --model sonnet`; `codex -m gpt-6-luna` |
| Worker, OpenCode Go | `-a opencode-go-glm-5.3-flash` (дёшево), `opencode-go-kimi-k3`, `opencode-go-deepseek-v4-pro` (сильнее) |
| Официальный DeepSeek API ⚠ не проверено | `OPENCODE_MODEL=deepseek/deepseek-v4-pro "$PORCH" delegate -a opencode-go-deepseek-v4-pro ...` |
| Списки | `"$PORCH" --list-agents`, `opencode models`; в промпте: `Use opencode-go-deepseek-v4.1-flash instead.` |

## 6. Проверка и исправления

Отчёт worker'а «готово» ничего не доказывает. **Промпт:**
```text
Before accepting: show git diff --stat, run the checks from project-context.md, run /opsx:verify,
and get a read-only Porch review of the diff from opencode-go-kimi-k3.
```
Ещё работает и ошибается: `steer`. Закончил с ошибкой: `Send a targeted correction to a new worker run: <что не так>; change nothing else.` Всё плохо: `git status --short`, затем откати только файлы worker'а: `git stash push -u -m worker-reject -- <пути>` (можно вернуть) или `git restore --staged --worktree -- <файлы>` и для новых `git clean -n -- <пути>` → `git clean -f -- <пути>`. Потом смени модель. Не перезапускай вслепую.

## 7. Смена оркестратора и новый диалог

Всё состояние хранится в файлах: `AGENTS.md`, `.ai-sdlc/`, `openspec/changes/`, Git. Закрой один агент, открой другой в той же папке. **Промпт:**
```text
Continue OpenSpec change "<имя>". Read proposal and tasks, check git status/diff and
`porch delegate list --all`, tell me what is done and what remains, then wait.
```
Скиллы видят оба оркестратора: Claude Code (`~\.claude\skills`) и Codex (`~\.agents\skills`). Если что-то поставлено только в `~\.agents\skills`, запусти `tools\sync-agent-skills.ps1` (см. [SKILLS.md](SKILLS.md)).

## 8. Если что-то сломалось

| Симптом | Решение |
|---|---|
| `Python was not found` | раздел 1, потом перезапусти агентов |
| Porch повторяет подкоманду или лезет в WSL | Git Bash по полному пути, не `porch.cmd` |
| Нет `/opsx:*` или `$openspec-*` / OpenSpec обновился | снова запусти `init.ps1` / `openspec update` в проекте |
| `init.ps1`: профиль не `custom` | `openspec config profile` |
| Модель недоступна или кончился лимит | другой `-a opencode-go-...` или `OPENCODE_MODEL=...`; ключи: `opencode auth list` |
| MCP не работает | `claude mcp list` / `codex mcp list` / `opencode debug config` в папке проекта; `/mcp` для авторизации; запусти локальный сервис или сайт в LocalWP |
| MCP проекта не виден в Codex | проект должен быть доверенным: открой `codex` в папке проекта и подтверди trust |
| Скилла нет в Claude Code | `tools\sync-agent-skills.ps1`; если он есть и в проекте, и в `~\.claude\skills`, побеждает личный |
| Обновил шаблоны в `ai-sdlc` | удали в проекте блок `ai-sdlc:begin…end` и снова запусти `init.ps1` |
