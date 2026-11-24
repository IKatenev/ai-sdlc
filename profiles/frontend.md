<!-- ai-sdlc:profile=frontend -->
# Profile: Frontend

## Setup (once; record results in `.ai-sdlc/project-context.md`)

1. Identify the shape: static/vanilla (HTML, SCSS, JS, Vite) or a framework app (React + Vite, Next.js, Astro, other); package manager from the lockfile; Node version (`.nvmrc`, `engines`).
2. Record the existing scripts for dev, build, preview, lint, type-check, tests and E2E (`package.json` or equivalent).
3. Note the styling approach, design tokens, component library (Tailwind, shadcn/ui `components.json`), icons and fonts already in use.
4. Design mode and sources (Figma, Penpot, screenshots, references).
5. Browser and device support; whether pages must be indexable (SSR/SSG vs SPA); analytics; forms backend.
6. Inventory available tools: browser verification (Chrome DevTools MCP, `playwright-cli`, existing Playwright tests), design MCP servers, project MCP servers. Recommend, don't enable.

## Working rules

- Existing projects: use the existing package manager, framework and styling; no new UI libraries without approval.
- New React or Next.js projects: TypeScript + Tailwind CSS + shadcn/ui; add the shadcn MCP to the project config (`npx shadcn@latest mcp init --client claude`, and the matching client for Codex/OpenCode if used). Static sites: HTML + SCSS (BEM) + vanilla JS + Vite.
- Verify UI changes in a real browser at 1440/1024/768/390, including hover, focus, disabled, loading and error states.
- Accessibility (WCAG 2.2 AA basics): semantic markup, keyboard access, visible focus, labels, alt text, contrast, `prefers-reduced-motion`.
- Performance: responsive images, font loading strategy, code splitting, no layout shift; LCP <= 2.5 s, INP <= 200 ms, CLS <= 0.1.
- Public pages: unique titles and descriptions, one H1, canonical, Open Graph, sitemap/robots, structured data where relevant.
- Run the project's build and lint/type-check before accepting work.
