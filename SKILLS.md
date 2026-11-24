# Скиллы, плагины и MCP для ai-sdlc

ai-sdlc работает и без скиллов: все правила лежат в `AGENTS.md` и профилях. Скиллы дают агенту готовые процедуры и делают работу быстрее и точнее. `init.ps1` предупреждает, если скиллов, на которые опирается профиль, нет на ПК, но работу не останавливает.

## Где агенты ищут скиллы

| Агент | Глобально | В проекте | Важно |
|---|---|---|---|
| Claude Code | `~\.claude\skills` | `.claude\skills` | личный скилл **перекрывает** проектный с тем же именем |
| Codex | `~\.agents\skills` | `.agents\skills` | — |
| OpenCode | `~\.config\opencode\skills` | `.opencode\skills` | исполнители Porch видят только это |

Установка так, чтобы видел Claude Code: `npx skills add <репозиторий> --skill <имя> -g -a claude-code -y` (для Codex повтори с `-a codex`). Если установщик пишет только в `~\.agents\skills` (например `setup.ps1` инфраструктуры wp-sdlc), после него запусти:

```powershell
powershell -ExecutionPolicy Bypass -File "C:\Workspace\01_Projects\.assets-and-templates\ai-sdlc\tools\sync-agent-skills.ps1"
```

Скрипт создаёт в `~\.claude\skills` ссылки на скиллы из `~\.agents\skills` и удаляет сломанные ссылки. Папки скиллов он не трогает. Не нужный в Claude Code скилл впиши в `~\.claude\skills-sync-exclude.txt`.

## Набор по категориям

| Категория | Скиллы | Источник |
|---|---|---|
| Процесс | `pragmatic-orchestration`, `coordinator-mode` | `CodeAlive-AI/pragmatic-orchestration` |
| | `bug-fix-protocol`, `code-that-fits-in-your-head` | `CodeAlive-AI/ai-driven-development` |
| | `find-skills` | `vercel-labs/skills` |
| Дизайн | `frontend-design` | плагин `frontend-design@claude-plugins-official` |
| | `apple-design` | `emilkowalski/skills` |
| | `ui-ux-pro-max`, `design-taste-frontend`, `web-design-guidelines` (свои версии), `design-fidelity-qa` | инфраструктура wp-sdlc |
| | `shadcn` (только React-проекты с `components.json`) | `shadcn-ui/ui` |
| Качество и SEO | `web-quality-audit`, `performance`, `core-web-vitals`, `best-practices` | `addyosmani/web-quality-skills` |
| | `seo-audit`, `schema`, `ai-seo`, `site-architecture` | `coreyhaines31/marketingskills` |
| | Chrome DevTools MCP + 8 скиллов (`a11y-debugging`, `debug-optimize-lcp`, …) | плагин `chrome-devtools-mcp@chrome-devtools-plugins` |
| | `playwright-cli` | `microsoft/playwright-cli` + `npm i -g @playwright/cli@latest` |
| WordPress | `wordpress-router`, `wp-project-triage`, `wp-wpcli-and-ops`, `wp-plugin-development`, `wp-rest-api`, `wp-performance`, `wp-phpstan`, `wp-block-development`, `wp-block-themes`, `wp-playground`, `blueprint` | `WordPress/agent-skills` |
| | `wp-builder-adapter`, `wp-release-check` | инфраструктура wp-sdlc |
| WooCommerce | `woocommerce-plugin-dev`, `woo-checkout-qa`, `woo-plugin-evaluator` | инфраструктура wp-sdlc |
| PHP | `php-lsp` (Intelephense) | плагин `php-lsp@claude-plugins-official` + `npm i -g intelephense` |

Скиллы из wp-sdlc ссылаются на её документы (`docs/design/SOURCES.md` и т. п.). В проектах ai-sdlc `AGENTS.md` перенаправляет их на файлы `.ai-sdlc/`, поэтому они работают и здесь. Если wp-sdlc на ПК нет, агент выполняет те же шаги по чек-листам профиля.

## Только в проекте, не глобально

| Что | Как подключить |
|---|---|
| Скиллы OpenSpec (`openspec-*`) | ставит `init.ps1` (`openspec init`), обновляет `openspec update` |
| MCP сайта WordPress (Elementor, MCP Adapter) | `tools\add-wp-mcp.ps1 -SitePath "<сайт LocalWP>" -Clients claude,codex,opencode` |
| shadcn MCP | `npx shadcn@latest mcp init --client claude` в папке проекта |
| Next.js 16+ | `next-devtools-mcp` в проектном конфиге (`.mcp.json` / `.codex\config.toml` / `opencode.json`) |
| Laravel | `composer require laravel/boost --dev`, затем `php artisan boost:install` |
| PHP-проверки | Composer dev-зависимости проекта: `squizlabs/php_codesniffer`, `wp-coding-standards/wpcs`, `phpstan/phpstan` (+ `php-stubs/wordpress-stubs`), PHPCompatibilityWP. Стабильная 2.1.x не знает PHP 8+, поэтому: `composer require --dev "phpcompatibility/phpcompatibility-wp:^3.0.0@alpha" "phpcompatibility/php-compatibility:^10.0.0@alpha" "phpcompatibility/phpcompatibility-paragonie:^2.0.0@alpha"` |

## Не ставить глобально

- `openspec-*`: личная копия в Claude Code перекрыла бы проектную версию.
- `wp-env`: нужен Docker, для LocalWP не нужен.
- `impeccable`, оригинальные `ui-ux-pro-max` и `design-taste-frontend`: дублируют утверждённый дизайн-набор или конфликтуют с ним по именам.
- `seo` и `accessibility` из `addyosmani/web-quality-skills`: их задачи покрывают `seo-audit`, `web-design-guidelines` и `a11y-debugging`.
- MCP конкретных сайтов и проектов в глобальных конфигах Claude Code, Codex и OpenCode.
