# Отправная точка инфраструктуры (2026-11-28)

Снимок того, что стояло на ПК в момент анализа. Нужен, чтобы сравнивать с ним любые замены скиллов и инструментов. Git-тег: `baseline-2026-11-28`.

## Репозитории

| Что | Версия |
|---|---|
| ai-sdlc | ветка `feature/universal-stacks-turnkey`, коммит `41bdfdb` (+ этот файл) |
| wp-sdlc (`WP-Elementor-Infrastructure\wp-sdlc`) | коммит `6c2306a`, **36 незакоммиченных изменений**: это состояние не воспроизводится из Git |

## CLI и среда

Node 26.2.0, PHP 8.5.8 (`C:\php`, без mbstring), Python 3.14, Git for Windows (ssh/sftp/scp из Git Bash), Docker, LocalWP (PHP 8.2/8.4, MySQL 8.4, MariaDB 10.6/10.11, Mailpit), OpenSpec 1.17.0, OpenCode 2.2.7, Codex CLI 0.160.0, playwright-cli 0.1.25, Lighthouse 13.6.0, Novamira CLI 1.3.6.

Нет в PATH: `composer`, `wp` (WP-CLI только через LocalWP), `gh`, `rsync`, `lftp`, WinSCP, `rclone`, `mysql`/`mysqldump`, антивирусные сканеры.

## Плагины Claude Code

`frontend-design` 1.1.1, `chrome-devtools-mcp` 1.13.0 (8 скиллов), `php-lsp` 1.0.0. Плюс плагины, синхронизированные из claude.ai (design, figma, canva, desktop-commander, github).

## MCP

- Claude Code, глобально: `penpot` (при снимке не подключался). Проектно: `city-pro-new-elementor`.
- Codex, глобально: `node_repl`, `wordpress-studio`, `playwright`, `chrome-devtools`, `figma`, `penpot`.
- Коннекторы claude.ai: Figma, WordPress.com, Canva, Unsplash, Upwork и др.

## Скиллы в `~/.claude/skills` (38) и хэш содержимого (sha256, первые 12 символов)

Источник: **L** — локальная папка, **A** — ссылка на `~/.agents/skills`, **W** — ссылка на `wp-sdlc/.agents/skills`.

| Скилл | Ист. | Хэш | Скилл | Ист. | Хэш |
|---|---|---|---|---|---|
| ai-seo | L | d7252ee1d7e6 | schema | L | 0607157ae029 |
| apple-design | L | c2abd9cf2b6f | seo-audit | L | 8fb5ec95bfe4 |
| best-practices | L | e65f8def10d7 | shadcn | L | ca774df843a9 |
| blueprint | L | 5ca12f6ade45 | site-architecture | L | dc6286ce2a32 |
| bug-fix-protocol | A | 23384c08fb74 | ui-ux-pro-max | W | 56188a5ffe6f |
| code-that-fits-in-your-head | A | b4a2f1a518cb | web-design-guidelines | W | 9d734bc2f52a |
| coordinator-mode | A | 2d4c0d1464d5 | web-quality-audit | L | 04c1e9ed6d61 |
| core-web-vitals | L | 2cdce389cfd9 | woo-checkout-qa | W | 8c2b03a10784 |
| design-fidelity-qa | W | da22b6592ef7 | woo-plugin-evaluator | W | d7acc0167b72 |
| design-taste-frontend | W | 55581b758c26 | woocommerce-plugin-dev | W | 878228f9b082 |
| find-skills | A | 8c4e1d896ffa | wordpress-router | W | 25258f041431 |
| humanizer | L | ab3c6706b61d | wp-block-development | W | 839576f2e9ae |
| novamira | L | 7e1e5565c548 | wp-block-themes | W | e9a76b8860be |
| performance | L | c45672090bbe | wp-builder-adapter | W | 6a5b85be7d6a |
| playwright-cli | L | 153503c5b89c | wp-performance | W | ff8f916d7dcd |
| pragmatic-orchestration | A | 8a1b1bdcf15c | wp-phpstan | W | c025557301fb |
| wp-playground | L | 7955cc9ca4e0 | wp-plugin-development | W | 5da2a9eeed12 |
| wp-project-triage | W | dbddc0cf7ed3 | wp-release-check | W | d3166cb7476f |
| wp-rest-api | W | 844cbefcde66 | wp-wpcli-and-ops | W | 0e60b05f9681 |

Есть в wp-sdlc, но не подключены к Claude Code и Codex: `wp-abilities-api`, `wp-interactivity-api`, `wp-env`, `woocommerce-upgrade-safety`, `woocommerce-finalize`.

Чтобы пересчитать хэш одного скилла (Git Bash): `find -L <скилл> -type f -print0 | sort -z | xargs -0 sha256sum | sha256sum`.
