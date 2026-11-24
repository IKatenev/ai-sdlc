Set up this project for development using the existing lightweight AI-SDLC infrastructure.

First read `AGENTS.md`, `.ai-sdlc/project-context.md`, and `.ai-sdlc/profile.md` if present.
If the profile exists, follow its Setup checklist; the tasks below complement it.

### Project information

**Project goal:** [What we are building and for whom]

**Project type:** [WordPress / WooCommerce / Frontend (static, React) / Next.js / Laravel or PHP / Fullstack / Other]

**Scale:** [small fixes / features / turnkey site or app]

**Required technologies:** [Already decided technologies, or "recommend"]

**Existing resources:** [Figma links, docs, reference sites, local site URL, existing code]

**Constraints:** [Hosting, browser support, language for specs/docs, deadlines — or "none"]

**Preferred orchestrator:** Claude Code

**Worker models:** [e.g. opencode-go-glm-5.3-flash for routine work, or "I choose per task"]

### Your tasks

1. Inspect the project: actual architecture, technologies, dependencies, conventions, existing docs and OpenSpec specs/changes. Preserve all existing documentation and OpenSpec data.
2. If this is a new or empty project, recommend a technology stack following the stack defaults in `AGENTS.md`. Do not install anything until I approve.
3. Find relevant installed skills in `~/.claude/skills` and `~/.agents/skills` (WordPress, WooCommerce, frontend, design, quality, development). Note which ones Claude Code cannot see (only in `~/.agents/skills`).
4. Inspect configured MCP servers (`claude mcp list`, `codex mcp list` and `opencode debug config` in this folder). Recommend only those relevant to this project, in project configs only; flag any site-specific server found in a global config. Check that Porch runs: `"$HOME/.agents/skills/pragmatic-orchestration/scripts/porch" --list-agents` (no model calls).
4a. Turnkey projects: if `.ai-sdlc/brief.md` exists, list which brief fields are still unknown and ask me about them.
5. Identify existing test, lint, build and browser QA tools.
6. Fill `.ai-sdlc/project-context.md` with verified facts only ("unknown" if unsure). Put my orchestrator and worker model preferences and the constraints above in its Constraints line.
7. Propose (do not write) project-specific instructions for `AGENTS.md` or `openspec/config.yaml` only if they would materially improve development.

Keep the context file short. Load only the skills, MCP servers and docs this project needs.

Do not implement features, install dependencies, modify application code, activate MCP servers, or commit without my approval.

### Final report

Short report with: detected stack and checks, relevant skills and MCP servers, Porch status,
missing dependencies or incompatible integrations, and the decisions I need to make, written as numbered questions.
