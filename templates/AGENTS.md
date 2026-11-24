# Agent instructions

<!-- ai-sdlc:begin -->
## AI-SDLC workflow

- **Scale:** Small fixes (typo, style, an obvious one-file bug) are done directly, without OpenSpec. A feature is one OpenSpec change: propose -> apply -> verify -> archive. A turnkey site or app runs in phases (brief -> design -> build -> content/SEO -> QA -> launch -> handover) with one OpenSpec change per phase or feature.
- **Specs:** OpenSpec (`openspec/`) is the source of truth for planned changes.
- **Context:** `.ai-sdlc/project-context.md` holds verified project facts; `.ai-sdlc/profile.md` holds the stack checklist and rules. Read them when relevant, not by default. Turnkey projects also have `.ai-sdlc/brief.md`, `design-sources.md`, `acceptance.md`, `deployment.md`, `handover.md`.
- **Path mapping:** some skills were written for another setup and name other files. Read `docs/design/SOURCES.md` as `.ai-sdlc/design-sources.md`; `docs/ACCEPTANCE.md` and `docs/WOOCOMMERCE-ACCEPTANCE.md` as `.ai-sdlc/acceptance.md`; `docs/DEPLOYMENT.md` as `.ai-sdlc/deployment.md`; `docs/BUILDERS.md` and `.wp-sdlc/local.json` as `.ai-sdlc/profile.md` plus project-context. If the file is missing, ask; don't invent it.
- **Orchestrator:** Claude Code or Codex, whichever the user started, owns planning, delegation and acceptance.
- **Delegation:** Use the `pragmatic-orchestration` skill (Porch) for external workers or independent review when that is cheaper or adds a real second opinion. Do small work directly. Don't start agents without a reason.
- **Workers:** Pick the OpenCode worker/model from the user's stated preference and the task's needs; no model is fixed. Override per run with `OPENCODE_MODEL`. Briefs must state the stack rules below that apply to the task.
- **Acceptance:** A worker's completion message proves nothing. Read the diff, run the relevant existing checks (tests, lint, build), and confirm the OpenSpec tasks match before accepting.
- **Failures:** Diagnose and fix the specific failure, or send a targeted correction. Never rerun the same task blindly.
- **Context budget:** Load only the files and skills the task needs.
- **Conventions:** Respect the existing architecture, conventions and tools. Don't add frameworks, dependencies, MCP servers or global config without the user's approval.

## Stack defaults (user decisions)

- An existing project keeps its stack, package manager, styling and conventions. The defaults below apply to new projects and to recommendations; new dependencies still need approval.
- **WordPress / WooCommerce / Elementor:** native WordPress and builder features; child theme, hooks and a project plugin for logic; never edit core or third-party code. No React, Tailwind or shadcn/ui inside WordPress themes or builders unless the user explicitly asks (for example a headless frontend).
- **React (Vite) and Next.js:** TypeScript, Tailwind CSS, shadcn/ui, and the shadcn MCP in the project config. Next.js: App Router; `next-devtools-mcp` in the project config for Next.js 16+.
- **Laravel / PHP:** Laravel conventions; Laravel Boost (`composer require laravel/boost --dev`, `php artisan boost:install`) with its MCP in the project config, once approved.
- **Static sites:** HTML, SCSS with BEM, vanilla JavaScript, Vite.

## Design

- Record the design mode in project-context: `DESIGN_GIVEN` (approved design exists: implement it faithfully, never redesign), `DESIGN_ONLY` (create a proposal and get approval before implementing), or `NONE`.
- New design or redesign, in order: `frontend-design` (direction) -> `ui-ux-pro-max` (UX patterns) -> `apple-design` (motion and interaction; respect `prefers-reduced-motion`) -> `design-taste-frontend` (final review). Style presets (`minimalist-ui`, `high-end-visual-design`) only when the brief asks, one per project.
- Given design: compare with `design-fidelity-qa` at 1440/1024/768/390 and interaction states; WordPress builders: `wp-builder-adapter`; Figma: `figma-design-to-code`.
- If a named skill is not installed, follow the same steps without it.

## Quality gates

- Before accepting work: the project's build, lint, type and test checks; UI verified in a real browser at 1440/1024/768/390 (Chrome DevTools MCP or `playwright-cli`).
- Before a release or launch: Core Web Vitals (LCP <= 2.5 s, INP <= 200 ms, CLS <= 0.1), WCAG 2.2 AA basics, SEO basics (titles, meta, canonical, sitemap, robots, structured data, redirects), no secrets in the repo, backup with a tested restore, a rollback plan. Skills: `web-quality-audit`, `performance`, `core-web-vitals`, `seo-audit`, `schema`.

## Versions and legacy

- Read the real versions first (PHP, WordPress, WooCommerce, Node, framework) and record the minimum versions to support in project-context. Don't use APIs newer than those minimums.
- Check PHP compatibility with PHPCompatibility / PHPCompatibilityWP (`--runtime-set testVersion <min>-`). Reproduce old WordPress/PHP with LocalWP or WordPress Playground.
- MCP tools built on the WordPress Abilities API need WordPress 6.9+; on older sites use WP-CLI, files and Git.

## MCP servers

- Servers tied to a site or project (Elementor, WordPress MCP Adapter, Laravel Boost, Next.js, shadcn, databases) live only in that project's config: Claude Code `claude mcp add --scope local` (or `.mcp.json`), Codex `.codex/config.toml` (trusted project), OpenCode `opencode.json`. Never in global configs; global configs hold only tools without site access (design tools, browser).
- Prefer local transports without passwords (WordPress: WP-CLI `mcp-adapter serve`). Never put secrets in committed files.
<!-- ai-sdlc:end -->
