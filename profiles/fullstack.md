<!-- ai-sdlc:profile=fullstack -->
# Profile add-on: Fullstack

## Setup (once; record results in `.ai-sdlc/project-context.md`)

1. Identify the shape: one framework (e.g. Next.js, Laravel + Inertia) or separate frontend/backend, API style (REST, GraphQL, RPC), runtime and package manager.
2. Record data stores, how migrations are made and applied, seed data, and how a local environment is started.
3. Auth and roles, background jobs/queues, file storage, email, third-party integrations.
4. Record the existing checks: unit, integration, E2E, lint, type-check, build.
5. Environments (local, staging, production), deploy pipeline, logging/monitoring, backups.
6. Inventory available tools: database clients, API tooling, browser testing, cloud/deploy CLIs and MCP servers already configured. Recommend, don't enable; database MCP servers stay in the project config and read-only by default.

## Working rules

- Keep frontend, API and data changes in one OpenSpec change when they ship together; state API/schema contract changes explicitly (fix the contract in `design.md` before splitting work across workers).
- Schema changes go through the project's migration tool; never edit applied migrations, shared data or production data directly.
- Never read, print or commit secrets; use the existing env/config mechanism and keep `.env.example` current.
- Validate input and check authorization on every server entry point.
- Run checks for every layer touched before accepting work.
