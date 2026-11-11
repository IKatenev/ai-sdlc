<!-- ai-sdlc:profile=fullstack -->
# Profile: Fullstack

## Setup (once; record results in `.ai-sdlc/project-context.md`)

1. Identify the shape: framework (e.g. Next.js) or separate frontend/backend, API style, runtime and package manager.
2. Record data stores, how migrations are made and applied, and how a local environment is started.
3. Record the existing checks: unit, integration, E2E, lint, type-check, build.
4. Inventory available tools: database clients, API tooling, browser testing, cloud/deploy CLIs and MCP servers already configured. Recommend, don't enable.

## Working rules

- Keep frontend, API and data changes in one OpenSpec change when they ship together; state API/schema contract changes explicitly.
- Schema changes go through the project's migration tool; never edit shared or production data directly.
- Never read, print or commit secrets; use the existing env/config mechanism.
- Run checks for every layer touched before accepting work.
