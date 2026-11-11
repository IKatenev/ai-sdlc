<!-- ai-sdlc:profile=frontend -->
# Profile: Frontend

## Setup (once; record results in `.ai-sdlc/project-context.md`)

1. Identify the shape: vanilla HTML/CSS/JS or a framework app (e.g. React + Vite); package manager from the lockfile.
2. Record the existing scripts for dev, build, lint, type-check and tests (`package.json` or equivalent).
3. Note the styling approach, design tokens and component conventions already in use.
4. Inventory available tools: browser testing (Playwright, Chrome automation, existing E2E), design sources (Figma etc.) and MCP servers already configured. Recommend, don't enable.

## Working rules

- Use the existing package manager, framework and styling; no new UI libraries without approval.
- Verify UI changes in a real browser at relevant widths, not only by reading code.
- Keep accessibility basics: semantic markup, keyboard access, labels, contrast.
- Run the project's build and lint/type-check before accepting work.
