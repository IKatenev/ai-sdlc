# AI-SDLC: руководство пользователя

Шпаргалка по твоей инфраструктуре. Здесь описано только то, что реально установлено и проверено на этом ПК (11.11.2026). Непроверенное помечено **⚠ не проверено**.

Как читать примеры:

| Метка | Что это | Где вводить |
|---|---|---|
| блок `powershell` | команда PowerShell | обычный терминал Windows |
| блок `bash` | команда Git Bash | Git Bash или shell внутри Claude Code |
| **Промпт:** | текст для AI-агента, это не команда | чат Claude Code / Codex / OpenCode |
| `/opsx:...`, `$openspec-...` | slash-команды и скиллы агента | чат агента, не терминал |

> **На новом ПК сначала п. 0.1.** На этом ПК исправлено и проверено 24.11.2026: `python3` указывает на `%LOCALAPPDATA%\Python\bin`, Porch запускается.

---

## Содержание

0. [Первичная настройка ПК](#0-первичная-настройка-пк-один-раз)
1. [Что делает инфраструктура](#1-что-делает-инфраструктура)
2. [Инициализация проекта](#2-инициализация-проекта)
3. [Справочник команд](#3-справочник-команд)
4. [Ежедневная работа](#4-ежедневная-работа)
5. [Особенности типов проектов](#5-особенности-типов-проектов)
6. [Практические примеры](#6-практические-примеры)
7. [Проблемы и обслуживание](#7-проблемы-и-обслуживание)
8. [Шпаргалка](#8-шпаргалка)

---

## 0. Первичная настройка ПК (один раз)

### 0.1. Исправить `python3` в PATH (обязательно для Porch)

**Зачем:** Porch — это bash-скрипт, который вызывает `python3`. В пользовательском PATH папка `WindowsApps` (там лежит заглушка Store) стоит **раньше** `%LOCALAPPDATA%\Python\bin`, поэтому вызывается заглушка, и Porch молча падает с сообщением `Python was not found`.

```powershell
[Environment]::SetEnvironmentVariable('Path', "$env:LOCALAPPDATA\Python\bin;" + [Environment]::GetEnvironmentVariable('Path','User'), 'User')
```

После этого **закрой все терминалы, Claude Code и Codex** и открой заново: новый PATH видят только новые процессы.

Альтернатива: *Параметры → Приложения → Дополнительные параметры → Псевдонимы выполнения приложений* → выключи `python.exe` и `python3.exe`.

Проверка (должна вывести `Python 3.14...`, а не текст про Microsoft Store):

```powershell
& "C:\Program Files\Git\bin\bash.exe" -lc "python3 --version"
```

**Временный обход** (только для текущего окна, если не хочешь трогать PATH):

```powershell
$env:Path = "$env:LOCALAPPDATA\Python\bin;$env:Path"
```
```bash
export PATH="$LOCALAPPDATA/Python/bin:$PATH"
```

### 0.2. Проверить остальное

```powershell
openspec --version            # сейчас 1.17.0
openspec config list          # profile: custom, в workflows есть verify
opencode --version            # сейчас v2.2.7
opencode auth list            # провайдеры с ключами
codex --version
claude --version
```

Если `openspec config list` показывает не `custom` или в списке нет `verify`: `openspec config profile` (интерактивно). Без этого `init.ps1` откажется работать.

---

## 1. Что делает инфраструктура

### Компоненты

| Компонент | Роль | Простыми словами |
|---|---|---|
| **OpenSpec** | спецификации | Перед работой записывает в `openspec/changes/<имя>/`, что и зачем меняем (proposal, design, specs, tasks). После завершения переносит в `openspec/specs/`. |
| **Claude Code** (`claude`) | оркестратор | Главный агент: планирует, пишет код сам или делегирует, принимает результат. Читает `CLAUDE.md`, который подключает `AGENTS.md`. |
| **Codex** (`codex`) | оркестратор (альтернатива) | Та же роль, что у Claude Code. Читает `AGENTS.md`. Используй любой из двух. |
| **Porch** (скилл `pragmatic-orchestration`) | делегирование и review | CLI, через который оркестратор запускает других агентов: дешёвых исполнителей (`delegate`) или независимое ревью (`review`). |
| **OpenCode** (`opencode`) | дешёвые исполнители | Запускает модели через OpenCode Go, официальный DeepSeek API, OpenRouter и другие. Обычно ты не открываешь его сам, его запускает Porch. |
| **Скиллы** | готовые инструкции | Папки с `SKILL.md`. Агент подгружает нужный скилл, когда задача подходит под его описание. |

### Как они работают вместе

```text
ты ──промпт──▶ Claude Code / Codex (оркестратор)
                 │
                 ├─ OpenSpec: propose → apply → verify → archive
                 │
                 ├─ делает работу сам                 (мелкие задачи)
                 │
                 └─ Porch ─▶ OpenCode ─▶ дешёвая модель (крупная понятная задача)
                              ◀── diff + отчёт
                 оркестратор проверяет diff, запускает тесты, принимает или просит исправить
```

### Что происходит автоматически, а что делаешь ты

| Автоматически | Вручную (ты) |
|---|---|
| `init.ps1` ставит OpenSpec и создаёт `AGENTS.md`, `CLAUDE.md`, `.ai-sdlc/` | запускаешь `init.ps1` один раз на проект |
| агент читает `AGENTS.md` при старте | открываешь `claude` или `codex` в папке проекта |
| агент сам вызывает `openspec ...` внутри `/opsx:*` | даёшь команду: `/opsx:propose`, `/opsx:apply` и т. д. |
| агент сам запускает Porch, если ты попросил делегировать | говоришь, **кому** делегировать (модель) и **просишь** делегировать |
| агент проверяет diff и тесты (так велит `AGENTS.md`) | читаешь итог и решаешь: принять, исправить, архивировать |
| — | один раз заполняешь `project-context.md` (через агента) |
| — | делаешь коммиты (агент коммитит только по твоей просьбе) |
| — | подключаешь MCP-серверы (агент только **рекомендует**) |

### Скиллы, установленные на ПК

| Где | Что | Кто видит |
|---|---|---|
| `<проект>\.claude\skills\openspec-*` | OpenSpec (ставит `init.ps1`) | Claude Code |
| `<проект>\.agents\skills\openspec-*` | OpenSpec | Codex |
| `<проект>\.opencode\skills\openspec-*` | OpenSpec | OpenCode |
| `~\.claude\skills\` | процесс, дизайн, качество/SEO, WordPress/WooCommerce, `shadcn`, `playwright-cli` (полный список в [SKILLS.md](SKILLS.md)) | Claude Code |
| `~\.agents\skills\` | то же, плюс источники ссылок для Claude Code | Codex |
| плагины Claude Code | `frontend-design`, `chrome-devtools-mcp`, `php-lsp` | Claude Code |

> Скиллы из `~\.agents\skills` попадают в Claude Code через ссылки, их создаёт `tools\sync-agent-skills.ps1`. Скиллы `openspec-*` глобально не держим: личный скилл в Claude Code перекрывает проектный с тем же именем, а проектные OpenSpec ставит сам под свою версию.

---

## 2. Инициализация проекта

### Что делает `init.ps1` (проверено на временных папках)

1. Проверяет, что путь абсолютный, папка существует и глобальный профиль OpenSpec — `custom` с `verify`. **До проверки ничего не пишет.**
2. Если интеграция OpenSpec для Claude/Codex/OpenCode ещё не установлена, запускает `openspec init --tools claude,codex,opencode --profile custom`. OpenSpec при этом может удалить или заменить устаревшие файлы своей интеграции.
3. Создаёт `AGENTS.md`, `CLAUDE.md` и `.ai-sdlc\project-context.md`, **если их нет**.
4. Если `AGENTS.md` или `CLAUDE.md` уже есть, **дописывает в конец** один блок `<!-- ai-sdlc:begin --> ... <!-- ai-sdlc:end -->` и выдаёт `[warn]`. Остальное содержимое не трогается.
5. С `-Profile` дополнительно создаёт `.ai-sdlc\profile.md`.
6. Повторный запуск безопасен: всё существующее пропускается (`[skip]`).

Не трогает: MCP-серверы, пакеты, ключи, глобальные настройки.

```text
проект/
├─ AGENTS.md                    общие правила для всех агентов
├─ CLAUDE.md                    подключает @AGENTS.md для Claude Code
├─ .ai-sdlc/
│  ├─ project-context.md        факты о проекте (заполняет агент)
│  └─ profile.md                чек-лист профиля (если указан -Profile)
├─ openspec/                    config.yaml, specs/, changes/
├─ .claude/   commands/opsx/*, skills/openspec-*
├─ .agents/   skills/openspec-*        (Codex)
└─ .opencode/ commands/opsx-*, skills/openspec-*
```

### 2.1. Новый проект

```powershell
$proj = "C:\Workspace\01_Projects\my-new-app"
New-Item -ItemType Directory -Force $proj | Out-Null
git -C $proj init                               # нужен для diff и review
cd "C:\Workspace\01_Projects\.assets-and-templates\ai-sdlc"
.\init.ps1 -ProjectPath $proj -Profile frontend  # или wordpress / fullstack / без -Profile
```

Зачем `git init` **до** `init.ps1`: без Git скрипт предупредит, а Porch и проверки опираются на `git diff`.

Сначала можно создать каркас приложения (например `npm create vite@latest`) и только потом запускать `init.ps1`: так агенту будет что анализировать при заполнении контекста. Можно и наоборот, повторный запуск ничего не сломает.

### 2.2. Существующий проект

```powershell
cd "C:\path\to\project"
git status                      # закоммить или отложи текущие изменения, чтобы потом видеть, что добавил init
cd "C:\Workspace\01_Projects\.assets-and-templates\ai-sdlc"
.\init.ps1 -ProjectPath "C:\path\to\project" -Profile wordpress
git -C "C:\path\to\project" status   # посмотри, что добавилось
git -C "C:\path\to\project" diff -- AGENTS.md CLAUDE.md
```

Если появился `[warn] ... appended the AI-SDLC block`, открой `AGENTS.md`/`CLAUDE.md` и проверь, что старые правила не противоречат блоку AI-SDLC. Решаешь ты, сам скрипт ничего не удаляет.

Особые случаи:
- `CLAUDE.md` уже содержит `@AGENTS.md`: блок не добавляется, это нормально.
- `AGENTS.md`/`CLAUDE.md` в UTF-16 или это симлинк: скрипт **не трогает** их и выдаёт `[warn]`. Добавь блок из `templates\` вручную.

### Новый и существующий проект: в чём разница

| | Новый | Существующий |
|---|---|---|
| Git | сделай `git init` сам | уже есть; закоммить изменения до `init.ps1` |
| `AGENTS.md`/`CLAUDE.md` | создаются из шаблона | дописывается блок, старое содержимое сохраняется |
| OpenSpec | ставится с нуля | см. ниже |
| Заполнение контекста | мало фактов, многое будет `unknown` | агент находит стек, скрипты и тесты в коде |

**Когда инициализировать OpenSpec.** Отдельно не нужно: `init.ps1` делает это сам. Достаточно запустить его до первой фичи.

**Что происходит с существующими данными OpenSpec**: если в проекте уже есть `openspec/` (свой `config.yaml`, `specs/`, `changes/`), но не хватает интеграции хотя бы для одного из трёх агентов, скрипт запускает `openspec init`. Он добавляет недостающие скиллы и команды и может удалить или заменить устаревшие файлы интеграции OpenSpec (старые команды, скиллы, служебные блоки). В наших тестах `config.yaml`, specs и changes сохранялись, но гарантии на будущие версии OpenSpec нет: закоммить до запуска и посмотри `git status` после. Если все интеграции уже на месте, `openspec init` вообще не запускается.

### 2.3. Выбор профиля

| Профиль | Собран из | Когда | Что добавляет в чек-лист |
|---|---|---|---|
| `wordpress` | wordpress | сайт, тема, плагин; Elementor, ACF, Gutenberg | окружение и версии, WP-CLI, PHPCS/PHPStan/PHPCompatibilityWP, безопасность WP, конструкторы без HTML-заглушек, MCP сайта через `tools\add-wp-mcp.ps1` |
| `woocommerce` | wordpress + woocommerce | магазин | HPOS, API WooCommerce, тестовые платежи, обновления через staging, приёмка магазина |
| `frontend` | frontend | статика (HTML/SCSS/JS/Vite), React + Vite | скрипты, стили и токены, дизайн-источники, браузер на 1440/1024/768/390, доступность, CWV, SEO |
| `nextjs` | frontend + nextjs | Next.js | рендеринг по маршрутам, данные и авторизация, секреты, Metadata API, `next-devtools-mcp` |
| `fullstack` | frontend + fullstack | другие приложения с API и БД | миграции, контракты API, авторизация, окружения и деплой, проверки всех слоёв |
| `laravel` | frontend + laravel | Laravel и PHP без фреймворка | версии, Laravel Boost, Form Requests/Policies/миграции, Pest/Pint/Larastan |
| без профиля | — | скрипты, библиотеки, всё остальное | только общие правила |

Профиль — это чек-лист и правила для агента. Он ничего не устанавливает. Флаг `-Turnkey` (с любым профилем или без) добавляет файлы проекта под ключ, см. п. 5.6.

### 2.4. Донастройка после инициализации (обязательно)

```powershell
cd "C:\path\to\project"
claude          # или codex
```

**Промпт:**
```text
Run the setup in .ai-sdlc/profile.md and fill .ai-sdlc/project-context.md.
Record only verified facts; write "unknown" where unsure. Recommend MCP servers, don't enable them.
```

Без профиля:
```text
Inspect this project and fill .ai-sdlc/project-context.md with verified facts only.
```

Затем:
1. Прочитай `.ai-sdlc/project-context.md` и поправь ошибки.
2. Если агент рекомендовал MCP-сервер и он нужен, подключи его сам (см. п. 5.4).
3. Необязательно: впиши в `openspec/config.yaml` в поле `context:` ограничения, которые агент не может вывести из кода (например: «все артефакты пиши на русском», «поддержка IE не нужна»).
4. Закоммить: `git add -A; git commit -m "Add AI-SDLC setup"`.

### 2.5. Обновление контекста при смене стека или требований

| Ситуация | Что делать |
|---|---|
| Поменялся стек, скрипты, тесты | **Промпт:** `Re-check .ai-sdlc/project-context.md against the current code and update outdated facts.` |
| Нужно сменить профиль | удали `.ai-sdlc\profile.md` и запусти `init.ps1 -Profile <новый>`. Без удаления скрипт откажет: `profile 'X' is already active` |
| Обновились шаблоны в центральной папке | см. п. 7.7 |
| Обновился OpenSpec CLI | `openspec update` в папке проекта |
| Изменились бизнес-требования | новые изменения оформляй через `/opsx:propose`; долгосрочные ограничения допиши в `openspec/config.yaml` → `context:` |

---

## 3. Справочник команд

### 3.1. Инициализация и проверка окружения (PowerShell)

| Команда | Что делает | Когда |
|---|---|---|
| `.\init.ps1 -ProjectPath "C:\abs\path"` | общая инициализация | любой проект |
| `.\init.ps1 -ProjectPath "C:\abs\path" -Profile wordpress` | + профиль (`wordpress`/`woocommerce`/`frontend`/`nextjs`/`fullstack`/`laravel`) | при первой настройке или смене профиля |
| `.\init.ps1 -ProjectPath "C:\abs\path" -Profile woocommerce -Turnkey` | + файлы проекта под ключ | сайт или приложение под ключ |
| `.\tools\add-wp-mcp.ps1 -SitePath "C:\...\Local Sites\<сайт>" -Clients claude,codex,opencode` | MCP сайта LocalWP в проектные конфиги, без паролей | нужен Elementor MCP или MCP Adapter |
| `.\tools\sync-agent-skills.ps1` | ссылки на скиллы из `~\.agents\skills` в `~\.claude\skills` | после установщиков, пишущих только в `~\.agents\skills` |
| `openspec config list` | показывает глобальный профиль OpenSpec | если `init.ps1` ругается на профиль |
| `openspec config profile` | меняет профиль (интерактивно) | профиль не `custom` или нет `verify` |
| `openspec update` | обновляет OpenSpec-скиллы и команды в проекте | после обновления OpenSpec CLI |
| `openspec update --dry-run` | показывает, что изменится, без записи | перед `update` |

> `init.ps1` запускается из папки инфраструктуры (`cd` туда) или по полному пути: `& "C:\Workspace\01_Projects\.assets-and-templates\ai-sdlc\init.ps1" -ProjectPath ...`. `-ProjectPath` должен быть **абсолютным**.

### 3.2. Claude Code

| Команда | Что делает | Когда |
|---|---|---|
| `claude` | новая сессия в текущей папке | начало работы |
| `claude -c` | продолжает последнюю сессию в этой папке | вернулся к работе |
| `claude -r` | выбор сессии из списка | нужна не последняя сессия |
| `claude --model sonnet` | старт с указанной моделью (`opus`, `sonnet`, `haiku`, `fable`) | хочешь дешевле или сильнее |
| `/model` (в чате) | сменить модель на ходу | — |
| `claude mcp list` | список MCP-серверов и их статус | проверить MCP |
| `/opsx:propose "идея"` | создаёт change: proposal, design, specs, tasks | начало фичи |
| `/opsx:explore` | обсуждение без записи кода | идея ещё сырая |
| `/opsx:apply` | реализует задачи из `tasks.md` | после одобрения proposal |
| `/opsx:verify` | сверяет реализацию со specs и tasks | перед архивом |
| `/opsx:update`, `/opsx:sync` | обновляет артефакты change / синхронизирует specs | требования поменялись по ходу |
| `/opsx:archive` | архивирует change и переносит specs | фича готова |

### 3.3. Codex

| Команда | Что делает | Когда |
|---|---|---|
| `codex` | новая сессия | начало работы |
| `codex resume --last` | продолжает последнюю сессию | вернулся к работе |
| `codex resume` | выбор сессии из списка | — |
| `codex -m <model>` | старт с моделью (например `gpt-6.1-sol`, `gpt-6-luna`; это модели из профилей Porch) | выбор модели |
| `/model` (в чате) | сменить модель на ходу | — |
| `codex mcp list` | MCP-серверы Codex | проверить MCP |
| `$openspec-propose "идея"` | = `/opsx:propose` | начало фичи |
| `$openspec-explore` | = `/opsx:explore` | — |
| `$openspec-apply-change` | = `/opsx:apply` | реализация |
| `$openspec-verify-change` | = `/opsx:verify` | проверка |
| `$openspec-update-change`, `$openspec-sync-specs` | = `/opsx:update`, `/opsx:sync` | — |
| `$openspec-archive-change` | = `/opsx:archive` | завершение |

### 3.4. OpenCode (напрямую, редко)

| Команда | Что делает | Когда |
|---|---|---|
| `opencode` | интерактивная сессия в папке | хочешь поработать с дешёвой моделью сам |
| `opencode -c` | продолжить последнюю сессию | — |
| `opencode models` | все доступные модели | выбрать модель для `OPENCODE_MODEL` |
| `opencode models \| Select-String deepseek` | фильтр по названию | — |
| `opencode auth list` | провайдеры с ключами | проверить доступ |
| `opencode auth login` | добавить ключ провайдера | новый провайдер |
| `opencode mcp list` | MCP-серверы OpenCode | — |
| `opencode stats` | статистика использования | следить за расходом |
| `/opsx-propose`, `/opsx-apply`, `/opsx-verify`, `/opsx-archive` | OpenSpec внутри OpenCode | если OpenCode — твой основной агент |

### 3.5. OpenSpec CLI

| Команда | Что делает | Когда |
|---|---|---|
| `openspec list` | активные changes | «что сейчас в работе?» |
| `openspec list --specs` | действующие спецификации | — |
| `openspec list --all` | активные и архивные | — |
| `openspec status --change <имя>` | статус артефактов change | продолжение после перерыва |
| `openspec show <имя>` | показывает change или spec | быстро прочитать |
| `openspec validate <имя>` | проверяет структуру | перед apply и archive |
| `openspec view` | интерактивная панель | обзор |
| `openspec archive <имя>` | архив из CLI (обычно делает агент) | вручную, если нужно |
| `openspec archive <имя> --skip-specs` | архив без обновления specs | изменения только в доках или инструментах |

### 3.6. Porch

**Из Git Bash / Claude Code** (shell Claude Code — это Git Bash):

```bash
PORCH="$HOME/.agents/skills/pragmatic-orchestration/scripts/porch"
```

**Из PowerShell / Codex** (`porch.cmd` **не использовать** для `review`/`delegate`: обычный `bash` в PowerShell — это WSL `C:\WINDOWS\system32\bash.exe`):

```powershell
$GitBash = "C:\Program Files\Git\bin\bash.exe"
$Porch   = "$env:USERPROFILE/.agents/skills/pragmatic-orchestration/scripts/porch"
& $GitBash $Porch --list-agents
```

| Команда (Git Bash) | Что делает | Когда |
|---|---|---|
| `"$PORCH" --list-agents` | все профили агентов и моделей | выбрать `-a` |
| `"$PORCH" delegate -a <id> --detach --name <имя> --prompt-file brief.md` | запускает исполнителя с правом записи в фоне, печатает `RUN_ID` | делегировать реализацию |
| `"$PORCH" delegate -a <id> "задача"` | то же, но ждёт окончания | короткая задача |
| `"$PORCH" delegate status <RUN_ID>` | состояние запуска | — |
| `"$PORCH" delegate wait <RUN_ID>` | ждёт и печатает итоговый ответ | забрать результат |
| `"$PORCH" delegate events <RUN_ID>` | лента событий (что делает worker) | worker «завис» |
| `"$PORCH" delegate steer <RUN_ID> "указание"` | поправить работающий worker на ходу | worker уходит не туда |
| `"$PORCH" delegate cancel <RUN_ID>` | остановить | — |
| `"$PORCH" delegate list --all` | все запуски, включая старые | потерял `RUN_ID`, новая сессия |
| `"$PORCH" review code -a <id> --diff` | независимое ревью текущего `git diff`, только чтение | проверка чужой или своей работы |
| `"$PORCH" review code -a <id> path/file` | ревью файла | — |
| `"$PORCH" review ask -a <id> "вопрос"` | независимое мнение | спорное решение |
| `"$PORCH" quota codex` | остаток лимитов Codex | (только `codex` и `grok`) |

Флаг `--progress compact` сокращает живой вывод в `review`.

Обычно эти команды **запускает оркестратор**, ты только просишь: *«Delegate this to opencode-go-glm-5.3-flash via Porch»*. Ручные команды нужны для контроля и отладки.

### 3.7. Выбор модели исполнителя

| Способ | Пример | Когда |
|---|---|---|
| профиль Porch | `-a opencode-go-kimi-k3` | модель есть в `--list-agents` |
| переопределение модели на один запуск | `OPENCODE_MODEL=deepseek/deepseek-v4-pro "$PORCH" delegate -a opencode-go-deepseek-v4-pro ...` | любая модель из `opencode models`, в том числе официальный DeepSeek |
| переопределение уровня рассуждений | `OPENCODE_EFFORT=high` (`none` = без варианта) | дешевле или быстрее |
| в PowerShell | `$env:OPENCODE_MODEL="deepseek/deepseek-v4-pro"; & $GitBash $Porch delegate ...; Remove-Item Env:OPENCODE_MODEL` | — |

### 3.8. Проверка результата (всегда сам или через оркестратор)

| Команда | Зачем |
|---|---|
| `git status` / `git diff --stat` / `git diff` | что реально изменилось |
| скрипты проекта (`npm run build`, `npm run lint`, `npm test`, `composer ...`, `vendor/bin/phpcs`) | только те, что записаны в `project-context.md` |
| `/opsx:verify` / `$openspec-verify-change` | сверка со спекой |
| `"$PORCH" review code -a <другая модель> --diff` | второе мнение |

---

## 4. Ежедневная работа

### 4.1. Новая фича через OpenSpec

```powershell
cd "C:\path\to\project"
git status         # начинай с чистого дерева
claude             # или codex
```

1. **Предложение.** `/opsx:propose "Add wishlist button to product cards"`. Агент создаёт `openspec/changes/<имя>/` и **останавливается**: код он на этом шаге не пишет.
2. **Ревью плана (ты).** Прочитай `proposal.md` и `tasks.md`. Правки проси обычным текстом: *«In tasks, split task 2; drop the email notification from scope.»*
3. **Реализация.** Выбери вариант: сам (4.2) или делегирование (4.3).
4. **Проверка.** `/opsx:verify`, потом сам посмотри `git diff` и результаты тестов.
5. **Коммит.** *«Commit this change with a clear message.»* или вручную `git commit`.
6. **Архив.** `/opsx:archive` (см. 4.6).

Если идея ещё сырая, начни с `/opsx:explore`. Этот режим только обсуждает и ничего не пишет без твоего «да».

### 4.2. Реализовать самому через Claude Code или Codex

**Промпт:**
```text
/opsx:apply
```
(в Codex: `$openspec-apply-change`)

Агент берёт задачи из `tasks.md`, пишет код, отмечает выполненное и запускает проверки. Подходит, когда задача небольшая, требует много контекста или сложных решений.

### 4.3. Делегировать дешёвому исполнителю OpenCode через Porch

**Когда стоит:** задача крупная, но понятная (много однотипного кода, тесты, рефакторинг по образцу), а спека уже написана.
**Когда не стоит:** правка на 5 минут, неясные требования, нужна архитектура. Объяснить такую задачу дольше, чем сделать.

**Промпт оркестратору:**
```text
Use pragmatic-orchestration to delegate implementation of OpenSpec change "<имя>"
to opencode-go-glm-5.3-flash. Write a self-contained brief (goal, scope, non-goals,
acceptance criteria, checks to run). Then review the diff, run the project's checks
and verify the tasks before accepting. Report what you accepted and why.
```

Что сделает оркестратор:
1. Напишет brief (контекст, рамки, критерии приёмки, проверки).
2. Запустит `porch delegate -a ... --detach` и `wait`.
3. После завершения сам прочитает diff, запустит тесты и `/opsx:verify`.
4. Примет результат или отправит исправление (4.5).

> Porch-исполнитель работает **без песочницы и подтверждений** прямо в папке проекта. Поэтому дерево перед запуском должно быть чистым (`git status`): тогда всё, что сделал worker, видно в `git diff` и откатывается точечно по его файлам (см. 4.5).

> Worker получает глобальный конфиг OpenCode и `opencode.json` проекта. По правилу ai-sdlc MCP сайтов лежат только в проектных конфигах, поэтому чужой сайт worker не видит. Итоговый набор проверяй командой `opencode debug config` в папке проекта.

Проверено: на этом ПК ранее успешно завершился запуск `opencode-go-glm-5.3-flash` (`delegate list --all`).

### 4.4. Выбор и смена моделей исполнителя

**OpenCode Go** (подписка, профили `opencode-go-*`): посмотреть все профили можно командой `"$PORCH" --list-agents`. Флаг `enabled="false"` означает только «не входит в пул ревью по умолчанию». Через `-a` можно выбрать **любой** профиль.

Какие профили есть сейчас (имя модели = часть после `opencode-go-`):

| Для чего | Примеры профилей |
|---|---|
| дешёвые и быстрые | `opencode-go-glm-5.3-flash`, `opencode-go-deepseek-v4.1-flash`, `opencode-go-qwen3.8-flash`, `opencode-go-minimax-m3.1-flash` |
| сильнее | `opencode-go-kimi-k3`, `opencode-go-kimi-k3.1-pro`, `opencode-go-deepseek-v4-pro`, `opencode-go-glm-5.3`, `opencode-go-qwen3.8-max` |
| бесплатные | `opencode-go-beam-free`, `opencode-go-iceman-contributor-free` |

Это не рейтинг качества, а просто ориентир по названиям. Модель выбираешь ты и просто говоришь её оркестратору.

**Официальный DeepSeek API** (ключ `DeepSeek` уже сохранён в `opencode auth list`; модели `deepseek/deepseek-v4-pro`, `deepseek/deepseek-flash`). Отдельного профиля Porch нет, поэтому берётся любой OpenCode-профиль и модель подменяется:

```bash
OPENCODE_MODEL=deepseek/deepseek-v4-pro "$PORCH" delegate -a opencode-go-deepseek-v4-pro --detach --name fix-x --prompt-file brief.md
```

**Промпт:**
```text
Delegate via Porch using profile opencode-go-deepseek-v4-pro with OPENCODE_MODEL=deepseek/deepseek-v4-pro (official DeepSeek API).
```

> **⚠ не проверено:** запуск Porch с `OPENCODE_MODEL=deepseek/...` в этой инфраструктуре не тестировался, чтобы не тратить деньги. Механизм описан в документации Porch (`OPENCODE_MODEL` перекрывает модель профиля). Если модель отвечает ошибкой про reasoning-вариант, добавь `OPENCODE_EFFORT=none`.

**Постоянное изменение профилей** делается в конфиге Porch: `~\.agents\skills\pragmatic-orchestration\config.json` (если его нет, используется `config.example.json`) или в файле, на который указывает `PORCH_CONFIG`. Сейчас `config.json` на ПК **отсутствует**, работает `config.example.json`. Ключи провайдеров хранятся только в OpenCode (`opencode auth login`).

**Модель самого оркестратора:** `claude --model sonnet`, `codex -m gpt-6-luna`, или `/model` прямо в чате.

### 4.5. Проверка результата исполнителя и запрос исправлений

Правило из `AGENTS.md`: **сообщение worker'а «готово» ничего не доказывает.**

Проверку делает оркестратор, но ты можешь попросить явно:

```text
Before accepting: show git diff --stat, run the checks from project-context.md,
run /opsx:verify, and list any task in tasks.md that is not actually done.
```

Нужно второе мнение от другой модели (только чтение):

```text
Get an independent read-only review of the current diff via Porch from opencode-go-kimi-k3.
```
(вручную: `"$PORCH" review code -a opencode-go-kimi-k3 --progress compact --diff`)

**Если что-то не так:**

| Ситуация | Что делать |
|---|---|
| worker ещё работает и уходит не туда | **Промпт:** `Steer run <RUN_ID>: do not touch src/legacy, only fix the validator.` (это `delegate steer`) |
| worker закончил, есть конкретная ошибка | **Промпт:** `Send a targeted correction to a new worker run: test X fails because Y; fix only that, keep the rest.` |
| ошибка мелкая | **Промпт:** `Fix it yourself, it's faster than re-delegating.` |
| результат плохой целиком | `git status --short`, затем только файлы worker'а: `git stash push -u -m worker-reject -- <пути>` (можно вернуть) или `git restore --staged --worktree -- <файлы>`, а новые файлы: `git clean -n -- <пути>`, потом `git clean -f -- <пути>`. Не используй `git restore .` / `git clean -fd` на весь репозиторий. Потом поменяй модель или сделай задачу сам |

Запрещено правилами: перезапускать ту же задачу вслепую. Сначала диагноз, потом точечное исправление.

### 4.6. Завершение и архивирование change

1. `/opsx:verify` должен пройти без замечаний.
2. Код закоммичен.
3. `/opsx:archive` (Codex: `$openspec-archive-change`). Change переезжает в `openspec/changes/archive/`, specs обновляются в `openspec/specs/`.
4. Закоммить результат архивации.

Проверить, что ничего не осталось: `openspec list`.

### 4.7. Баг или мелкая правка без лишней оркестрации

OpenSpec и Porch **не нужны**, если правка очевидная и маленькая (опечатка, стиль, однострочный фикс). `AGENTS.md` прямо разрешает это.

**Промпт:**
```text
Fix: the cart total shows NaN when a coupon is removed. Find the cause, fix it,
add or adjust a test if the project has tests, run the checks.
```

Для настоящего production-бага есть скилл `bug-fix-protocol` (8 шагов: дефект + почему тесты его пропустили):
```text
Use bug-fix-protocol for this bug: <описание>.
```

### 4.8. Переключение между Claude Code и Codex

Всё важное хранится **в файлах проекта**, а не в чате:

| Что | Где |
|---|---|
| правила | `AGENTS.md` (читают оба) |
| факты о проекте | `.ai-sdlc/project-context.md` |
| план и прогресс | `openspec/changes/<имя>/` (галочки в `tasks.md`) |
| запуски worker'ов | `"$PORCH" delegate list --all` |
| код | Git |

Как переключиться:
1. В старом агенте: *«Update tasks.md checkboxes to reflect what's actually done.»* (или просто закоммить).
2. Закрой его, открой другой (`codex` или `claude`) в той же папке.
3. **Промпт:**
```text
Continue OpenSpec change "<имя>". Read its proposal and tasks, check git status/diff,
tell me what is done and what remains, then wait.
```

### 4.9. Продолжение после закрытия терминала или в новом диалоге

```powershell
cd "C:\path\to\project"
claude -c                 # тот же диалог Claude Code
codex resume --last       # тот же диалог Codex
```

Если нужен чистый диалог (контекст старого раздулся):
```powershell
openspec list                      # какие changes активны
openspec status --change <имя>     # что готово
git status
```
**Промпт:**
```text
Resume OpenSpec change "<имя>". Also check `porch delegate list --all` for runs started
in this project and collect any unfinished results.
```

Worker'ы, запущенные с `--detach`, продолжают работать, даже когда закрыт оркестратор. Их видно в `delegate list`, результат забирается через `delegate wait <RUN_ID>`.

Для долгих многодневных задач есть скилл `coordinator-mode`, он ведёт журнал, который переживает сжатие контекста. Включается только по явной просьбе: *«Turn on coordinator mode.»*

---

## 5. Особенности типов проектов

Общие решения по стеку, дизайну, качеству, версиям и MCP записаны в блоке `AGENTS.md` каждого проекта: их читают и оркестратор, и исполнители. Профиль добавляет чек-лист и правила своего стека.

### 5.1. WordPress / WooCommerce / Elementor

- **Профиль:** `-Profile wordpress`, для магазина `-Profile woocommerce` (включает все правила WordPress).
- **Оркестратор:** Claude Code или Codex, оба видят скиллы `wordpress-router`, `wp-project-triage`, `wp-wpcli-and-ops`, `wp-plugin-development`, `wp-rest-api`, `wp-performance`, `wp-phpstan`, `wp-block-*`, `wp-playground`, `blueprint`, `wp-builder-adapter`, `wp-release-check`, `woocommerce-plugin-dev`, `woo-checkout-qa`, `woo-plugin-evaluator`.
- **Правила:** не править ядро WP и чужие плагины/темы (только дочерняя тема, хуки, свой плагин); конструкторы — нативной редактируемой структурой, без HTML-заглушек на всю страницу; изменения БД и контента описывать в OpenSpec и делать воспроизводимыми через WP-CLI; `wp db export` перед изменениями БД, `wp search-replace` сначала с `--dry-run`; sanitize, escape, nonce, capability checks.
- **WooCommerce:** заказы и товары только через API WooCommerce (учёт HPOS); платежи только в тестовом режиме на local/staging; обновления WooCommerce и расширений — сначала на staging с прогоном корзины, оформления, писем и возврата.
- **Старые сайты:** агент сначала фиксирует минимальные версии PHP/WP; совместимость кода проверяется PHPCompatibilityWP, старые связки WP/PHP поднимаются в LocalWP или WordPress Playground.
- **MCP:** только в проектных конфигах. Elementor MCP или другой сервер MCP Adapter для сайта LocalWP подключается без паролей одной командой:
  ```powershell
  .\tools\add-wp-mcp.ps1 -SitePath "C:\Users\Ivan\Local Sites\<сайт>" -Clients claude,codex,opencode
  ```
  Сайт должен быть запущен в LocalWP. Для Codex проект должен быть доверенным.
- **Проверка:** PHPCS/PHPStan/PHPUnit проекта; браузер на 1440/1024/768/390; для магазина — приёмка из профиля.

### 5.2. Статические сайты и React + Vite

- **Профиль:** `-Profile frontend`.
- **Новые проекты:** статика — HTML + SCSS (БЭМ) + vanilla JS + Vite; React — TypeScript + Tailwind CSS + shadcn/ui, shadcn MCP в проекте (`npx shadcn@latest mcp init --client claude`). В существующих проектах — то, что уже используется.
- **Дизайн:** новый дизайн или редизайн — `frontend-design` → `ui-ux-pro-max` → `apple-design` → `design-taste-frontend`; готовый макет — `design-fidelity-qa` и `figma-design-to-code`.
- **Обязательно:** проверять UI в реальном браузере (Chrome DevTools MCP или `playwright-cli`) на 1440/1024/768/390, включая состояния hover/focus/disabled/loading/error.
- **Проверка перед приёмкой:** build + lint/type-check; перед релизом — Core Web Vitals, доступность, SEO (`web-quality-audit`, `seo-audit`).

### 5.3. Next.js и другие fullstack-приложения

- **Профиль:** `-Profile nextjs` (= frontend + nextjs) или `-Profile fullstack` (= frontend + fullstack) для остальных приложений с API и БД.
- **Next.js:** App Router, Server Components по умолчанию, явное кэширование, секреты только на сервере, Metadata API для SEO; `next-devtools-mcp` в проектном конфиге для Next.js 16+.
- **Fullstack:** frontend + API + БД, которые выходят вместе, оформляются **одним** OpenSpec change; контракт API или схемы фиксируется в `design.md` до разделения работы; схема меняется только миграциями; секреты не читать и не коммитить.
- **Проверка:** тесты **каждого** затронутого слоя: unit, integration, E2E, type-check, build.

### 5.4. Когда подключать MCP-серверы и тестовые инструменты

| Нужно | Инструмент | Где подключать |
|---|---|---|
| смотреть результат в браузере | Chrome DevTools MCP, `playwright-cli` | глобально (без доступа к сайтам) |
| брать макеты | Figma / Penpot MCP | глобально |
| менять контент WP или Elementor | Elementor MCP / MCP Adapter | **только проект** (`tools\add-wp-mcp.ps1`) |
| компоненты shadcn/ui | shadcn MCP | **только проект** |
| Next.js runtime | `next-devtools-mcp` | **только проект** |
| Laravel | Laravel Boost MCP | **только проект** (`boost:install`) |
| только код | MCP не нужен | — |

Проектные конфиги: Claude Code — `claude mcp add --scope local` в папке проекта или `.mcp.json`; Codex — `<проект>\.codex\config.toml` (только доверенные проекты); OpenCode — `<проект>\opencode.json`. Агент по правилам `AGENTS.md` **не** добавляет MCP сам. Каждый подключённый MCP съедает контекст, поэтому держи включёнными только нужные.

### 5.5. Laravel и PHP

- **Профиль:** `-Profile laravel` (= frontend + laravel).
- **Laravel Boost:** если его нет, агент предложит `composer require laravel/boost --dev` и `php artisan boost:install` (гайдлайны, скиллы и MCP для выбранных агентов). MCP Boost остаётся в проектном конфиге.
- **Правила:** Form Requests, Policies/Gates, Eloquent без N+1, миграция на каждое изменение схемы, очереди для долгих задач; `migrate:fresh`, `db:wipe` и подобное — только локально, на staging/prod только с твоего «да» и после бэкапа.
- **Проверка:** Pest/PHPUnit, Pint, Larastan/PHPStan, сборка фронтенда.

### 5.6. Проект под ключ

```powershell
.\init.ps1 -ProjectPath "C:\Workspace\01_Projects\<проект>" -Profile woocommerce -Turnkey
```

Добавляет в `.ai-sdlc\`: `brief.md` (цели, объём, интеграции, ограничения, фазы), `design-sources.md` (режим дизайна и утверждённые источники), `acceptance.md` (критерии приёмки: функции, вид, производительность, доступность, SEO, безопасность, магазин, браузеры), `deployment.md` (окружения, деплой, бэкапы, откат, чек-лист запуска), `handover.md` (передача клиенту). Пароли в эти файлы не пишутся.

Фазы: бриф → дизайн → разработка (по одному OpenSpec change на фичу) → контент и SEO → QA по `acceptance.md` → запуск по `deployment.md` → передача. Каждая фаза заканчивается твоим «да».

**Промпт для старта:**
```text
Fill .ai-sdlc/brief.md with me: ask the questions one block at a time, then propose the stack and the phase plan.
```

---

## 6. Практические примеры

### Пример 1. Существующий WooCommerce-проект: инициализация и фича

Задача: показывать на странице товара «Бесплатная доставка от 5000 ₽».

```powershell
cd "C:\Workspace\01_Projects\my-shop"
git status                                   # чисто? если нет — закоммить
cd "C:\Workspace\01_Projects\.assets-and-templates\ai-sdlc"
.\init.ps1 -ProjectPath "C:\Workspace\01_Projects\my-shop" -Profile woocommerce
cd "C:\Workspace\01_Projects\my-shop"
git diff -- AGENTS.md CLAUDE.md              # если были [warn] — проверь блок
claude                                       # или codex: оба видят wp-/woo-скиллы
```

**Промпт 1 (настройка):**
```text
Run the setup in .ai-sdlc/profile.md and fill .ai-sdlc/project-context.md.
Use wp-project-triage. Record only verified facts.
```
→ проверь `project-context.md` → `git add -A; git commit -m "Add AI-SDLC setup"`

**Промпт 2 (план):**
```text
$openspec-propose "Show a free-shipping threshold notice (5000 RUB) on single product pages, using the existing WooCommerce shipping settings if possible. Child theme or project plugin only."
```
→ прочитай `openspec/changes/<имя>/proposal.md` и `tasks.md`, поправь при необходимости.

**Промпт 3 (реализация):**
```text
$openspec-apply-change
```

**Промпт 4 (проверка):**
```text
$openspec-verify-change
Then run the existing PHP checks from project-context.md and tell me how to check it on the local site.
```
→ сам открой товар на локальном сайте и проверь.

**Финал:**
```text
Commit the change, then $openspec-archive-change
```

### Пример 2. Новый frontend-проект и первая фича

```powershell
cd "C:\Workspace\01_Projects"
npm create vite@latest landing -- --template react-ts
cd landing
npm install
git init; git add -A; git commit -m "Vite scaffold"
& "C:\Workspace\01_Projects\.assets-and-templates\ai-sdlc\init.ps1" -ProjectPath "C:\Workspace\01_Projects\landing" -Profile frontend
claude
```

**Промпт 1:**
```text
Run the setup in .ai-sdlc/profile.md and fill .ai-sdlc/project-context.md.
```

**Промпт 2:**
```text
/opsx:propose "Hero section with headline, subtext and a CTA button that scrolls to a contact form; responsive from 360px to 1440px; no new UI libraries."
```

**Промпт 3:**
```text
/opsx:apply
```

**Промпт 4:**
```text
/opsx:verify
Run npm run build and lint. Then open the dev server in the browser and check 360px, 768px and 1440px widths; report problems with screenshots.
```

**Финал:**
```text
Commit, then /opsx:archive
```

### Пример 3. Делегировать багфикс worker'у OpenCode Go, проверить и запросить исправление

Баг: форма регистрации принимает email без домена.

```powershell
cd "C:\path\to\project"
git status          # дерево должно быть чистым
claude
```

**Промпт 1 (делегирование):**
```text
Bug: the signup form accepts emails without a domain (e.g. "user@").
Investigate briefly yourself, then use pragmatic-orchestration to delegate the fix
to opencode-go-glm-5.3-flash with --detach. The brief must include: goal, files in
scope, non-goals (no refactoring, no new deps), acceptance criteria, and a regression
test. Wait for the result.
```

Что ты увидишь: оркестратор пишет brief, запускает `porch delegate ... --detach`, получает `RUN_ID` и ждёт через `delegate wait`.

Вручную посмотреть, что происходит (второе окно):
```bash
PORCH="$HOME/.agents/skills/pragmatic-orchestration/scripts/porch"
"$PORCH" delegate list --active
"$PORCH" delegate status <RUN_ID>
```

**Промпт 2 (независимая проверка):**
```text
Don't trust the worker's report. Show git diff --stat, run the tests, and confirm the
new test fails without the fix (revert the fix temporarily, run it, restore).
Then get a read-only Porch review of the diff from opencode-go-kimi-k3.
```

**Промпт 3 (если найдена проблема, например фикс сломал email с `+`):**
```text
The fix rejects "a+b@example.com". Send a targeted correction to a new run of
opencode-go-glm-5.3-flash: allow plus-addressing, add a test for it, change nothing
else. Then verify again the same way.
```

Если модель недоступна или кончился лимит, замени её одной фразой: *«Use opencode-go-deepseek-v4.1-flash instead.»* или *«Use OPENCODE_MODEL=deepseek/deepseek-flash (official DeepSeek API).»*

**Финал:**
```text
Commit the fix with a message describing the bug and the regression test.
```

---

## 7. Проблемы и обслуживание

### 7.1. Интеграция OpenSpec отсутствует или устарела

| Симптом | Решение |
|---|---|
| `/opsx:*` нет в Claude Code или `$openspec-*` нет в Codex | перезапусти `init.ps1` для проекта, он доустановит недостающее |
| `init.ps1`: `global OpenSpec profile is '...', expected 'custom'` | `openspec config profile` → custom, включи verify |
| `init.ps1`: `openspec CLI not found` | `npm install -g @fission-ai/openspec` |
| команды устарели после обновления OpenSpec | в проекте `openspec update --dry-run`, затем `openspec update` |
| проверка состояния | `openspec doctor` |

### 7.2. Porch не запускается на Windows

| Симптом | Причина | Решение |
|---|---|---|
| `Python was not found; run without arguments to install from the Microsoft Store` | заглушка `python3` из WindowsApps | п. 0.1 |
| `porch review/delegate` повторяет подкоманду, странные ошибки, WSL | `porch.cmd` вызывает WSL `bash` | вызывай `& "C:\Program Files\Git\bin\bash.exe" "$env:USERPROFILE/.agents/skills/pragmatic-orchestration/scripts/porch" ...` |
| `porch` не находится | его нет в PATH, это нормально | используй полный путь (`$PORCH` / `$Porch`) |
| `permission_required` в результате | OpenCode worker запросил разрешение, которое headless-режим не даёт | сузь задачу или проверь, куда worker пытался писать (`delegate events <RUN_ID>`) |
| worker «молчит» | — | `delegate events <RUN_ID>` показывает инструменты и ошибки |

### 7.3. PATH: Python / Git Bash

- `python3` должен указывать на `C:\Users\Ivan\AppData\Local\Python\bin\python3.exe`, а не на `...\Microsoft\WindowsApps\python3.exe` (на этом ПК исправлено, проверено 24.11.2026).
- `bash` в PowerShell — это `C:\WINDOWS\system32\bash.exe` (WSL). Git Bash нужно вызывать по полному пути `C:\Program Files\Git\bin\bash.exe`.
- Проверка:
```powershell
(Get-Command python3 -All).Source       # первым должен быть ...\Python\bin\python3.exe
(Get-Command bash -All).Source
```
- После изменения PATH **перезапусти** Claude Code и Codex, иначе их shell видит старый PATH.

### 7.4. Модель OpenCode недоступна или кончился лимит подписки

1. Посмотри ошибку: `"$PORCH" delegate status <RUN_ID>` или `delegate events`. OpenCode передаёт ошибку провайдера как есть.
2. Варианты замены:
   - другая модель Go: `-a opencode-go-<другая>`;
   - официальный DeepSeek API: `OPENCODE_MODEL=deepseek/deepseek-v4-pro` (оплата по API, **⚠ не проверено** через Porch);
   - OpenCode Zen: профиль `opencode-kimi-k3` (модель `opencode/kimi-k3`);
   - OpenRouter: `OPENCODE_MODEL=openrouter/...` (точный id смотри в `opencode models`);
   - сделать задачу самим оркестратором.
3. Модель пропала из каталога: `opencode models | Select-String <имя>`. Имена в профилях Porch — снимок от 30.10.2026, каталог мог измениться.
4. Ключи: `opencode auth list`, при необходимости `opencode auth login`.
5. Лимиты Codex: `"$PORCH" quota codex`. Для OpenCode Go отдельной команды квоты в Porch нет, смотри `opencode stats` или консоль OpenCode.

### 7.5. MCP-сервер недоступен

```powershell
claude mcp list
codex mcp list
opencode mcp list
```
- `Needs authentication`: в Claude Code выполни `/mcp` и авторизуйся.
- `Failed to connect`: проверь, запущен ли локальный сервис. Penpot, Elementor на `localhost` и WordPress Studio работают только при запущенном приложении или локальном сайте.
- Сейчас на ПК (24.11.2026): `plugin:github` в Claude Code **не подключается** (HTTP 400, неверный заголовок авторизации); `chrome-devtools` в Codex выключен, в Claude Code подключён через плагин. MCP сайтов есть только в проектных конфигах (city-pro-new — Claude Code и OpenCode, audio-atelier — Codex).
- MCP проекта не виден в Codex: проект должен быть доверенным. В OpenCode `opencode mcp list` может писать «No MCP servers configured» — смотри `opencode debug config`.
- Работа без MCP возможна: агент будет работать только с кодом. Проверку в браузере сделай вручную.

### 7.6. Смена модели или оркестратора

| Что | Как |
|---|---|
| модель оркестратора | `/model` в чате, или `claude --model ...` / `codex -m ...` |
| модель worker'а | просто напиши её в промпте; разово через `OPENCODE_MODEL`; навсегда через `config.json` Porch |
| оркестратор (Claude ↔ Codex) | п. 4.8: всё состояние в файлах, переключение бесплатное |

### 7.7. Безопасное обновление центральной инфраструктуры и проектов

**Центральная папка** (`...\ai-sdlc`) — это шаблон. Правь `templates\*` и `profiles\*` здесь. Папка под Git: перед правками проверь `git status`, после — `git diff` и коммит.

**Существующие проекты автоматически не обновляются** (это сделано намеренно). Чтобы перенести новую версию:

| Что обновилось | Что сделать в проекте |
|---|---|
| блок в `templates\AGENTS.md` | удали в проектном `AGENTS.md` блок `<!-- ai-sdlc:begin -->...<!-- ai-sdlc:end -->`, запусти `init.ps1` |
| `templates\CLAUDE.md` | то же для `CLAUDE.md` |
| профиль | удали `.ai-sdlc\profile.md`, запусти `init.ps1 -Profile ...` |
| `project-context.md` | **не трогай**, там данные проекта. Если нужны новые поля, попроси агента их добавить |
| OpenSpec CLI | `npm install -g @fission-ai/openspec` (глобально), затем `openspec update` в каждом проекте |
| Porch / скилл | обновляется отдельно, вне этой инфраструктуры. Если у тебя будет свой `config.json`, он не перезаписывается примером |

Всегда: `git status` до и `git diff` после, затем коммит.

---

## 8. Шпаргалка

**Один раз на ПК**
```powershell
[Environment]::SetEnvironmentVariable('Path', "$env:LOCALAPPDATA\Python\bin;" + [Environment]::GetEnvironmentVariable('Path','User'), 'User')
# перезапустить терминалы, Claude Code, Codex
```

**Инициализация**
```powershell
cd "C:\Workspace\01_Projects\.assets-and-templates\ai-sdlc"
.\init.ps1 -ProjectPath "C:\abs\path\project"                       # общий
.\init.ps1 -ProjectPath "C:\abs\path\project" -Profile wordpress    # woocommerce | frontend | nextjs | fullstack | laravel
.\init.ps1 -ProjectPath "C:\abs\path\project" -Profile woocommerce -Turnkey   # под ключ
.\tools\add-wp-mcp.ps1 -SitePath "C:\Users\Ivan\Local Sites\<сайт>" -Clients claude,codex,opencode   # MCP сайта в проект
cd "C:\abs\path\project"; claude     # или codex
```
Промпт: `Run the setup in .ai-sdlc/profile.md and fill .ai-sdlc/project-context.md.`

**Каждый день**
```text
git status (чисто)  →  claude -c / codex resume --last
/opsx:propose "..."  →  прочитать proposal/tasks  →  /opsx:apply (или делегировать)
/opsx:verify  →  git diff + тесты  →  commit  →  /opsx:archive
мелкий баг: просто опиши его агенту, без OpenSpec
```

**Claude Code ↔ Codex**
```text
/opsx:propose  = $openspec-propose        /opsx:verify  = $openspec-verify-change
/opsx:apply    = $openspec-apply-change   /opsx:archive = $openspec-archive-change
```

**Модели**
```text
оркестратор:  /model   |  claude --model sonnet  |  codex -m gpt-6-luna
worker (Go):  -a opencode-go-glm-5.3-flash / opencode-go-kimi-k3 / opencode-go-deepseek-v4-pro
DeepSeek API: OPENCODE_MODEL=deepseek/deepseek-v4-pro  (+ -a opencode-go-deepseek-v4-pro)   ⚠ не проверено
список:       opencode models   |   "$PORCH" --list-agents
```

**Делегирование и проверка**
```bash
PORCH="$HOME/.agents/skills/pragmatic-orchestration/scripts/porch"      # Git Bash
"$PORCH" delegate -a opencode-go-glm-5.3-flash --detach --name fix-x --prompt-file brief.md
"$PORCH" delegate wait <RUN_ID>          # результат
"$PORCH" delegate steer <RUN_ID> "..."   # поправить на ходу
"$PORCH" delegate list --all             # найти запуски
"$PORCH" review code -a opencode-go-kimi-k3 --progress compact --diff   # ревью, только чтение
```
```powershell
& "C:\Program Files\Git\bin\bash.exe" "$env:USERPROFILE/.agents/skills/pragmatic-orchestration/scripts/porch" --list-agents   # из PowerShell
```
Промпт: `Delegate <task/change> to <profile> via pragmatic-orchestration, then verify the diff and checks before accepting.`

**OpenSpec CLI**
```text
openspec list              активные changes
openspec status --change X прогресс
openspec show X            прочитать
openspec validate X        проверить структуру
openspec update            обновить скиллы в проекте
```

---

### Состояние проверки (11.11.2026, обновлено 24.11.2026)

| Что | Статус |
|---|---|
| `init.ps1`: новый проект, существующий с `AGENTS.md`/`CLAUDE.md`, существующий `openspec/`, повторный запуск, блокировка смены профиля | ✅ проверено на временных папках |
| `init.ps1`: путь — отклоняет саму папку `ai-sdlc` и её подпапки, допускает соседние вроде `ai-sdlc-demo` (регрессия: копия шаблона во временной папке + соседняя папка, запуск на каждой) | ✅ проверено |
| OpenSpec 1.17.0, профиль custom + verify, имена команд `/opsx:*`, `$openspec-*`, `/opsx-*` | ✅ проверено |
| Porch `--list-agents`, `delegate list` через Git Bash | ✅ работает (PATH исправлен, проверено 24.11.2026) |
| Делегирование `opencode-go-glm-5.3-flash` | ✅ есть успешный прошлый запуск |
| Официальный DeepSeek через `OPENCODE_MODEL` | ⚠ не проверено (платный вызов) |
| WordPress-, дизайн- и QA-скиллы в Claude Code | ✅ подключены ссылками (24.11.2026) |
| Все 6 профилей (сборка из частей, подстановка пути), `-Turnkey`, проверка скиллов, повторный запуск, отказ при смене профиля, сохранение существующих `AGENTS.md`/`CLAUDE.md` | ✅ 59 проверок на временных проектах (24.11.2026) |
| `tools\add-wp-mcp.ps1`: проверка сервера на работающем сайте, `-WhatIf`, пропуск существующих записей, отказ на неизвестном сервере/клиенте/не-LocalWP папке; генерация TOML (tomllib) и слияние `opencode.json` | ✅ проверено 24.11.2026 (city-pro-new, audio-atelier, копии конфигов) |
| GitHub MCP в Claude Code | ❌ не подключается |
