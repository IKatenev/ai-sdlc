# Agent instructions

<!-- ai-sdlc:begin -->
## AI-SDLC workflow

- **Specs:** OpenSpec (`openspec/`) is the source of truth for planned changes. Non-trivial work goes propose -> apply -> verify -> archive through the installed OpenSpec skills/commands. Trivial fixes may skip a proposal.
- **Context:** `.ai-sdlc/project-context.md` holds verified project facts. If `.ai-sdlc/profile.md` exists, it lists what to check for this project type. Read them when relevant, not by default.
- **Orchestrator:** Claude Code or Codex, whichever the user started, owns planning, delegation and acceptance.
- **Delegation:** Use the `pragmatic-orchestration` skill (Porch) for external workers or independent review when that is cheaper or adds a real second opinion. Do small work directly. Don't start agents without a reason.
- **Workers:** Pick the OpenCode worker/model from the user's stated preference and the task's needs; no model is fixed. Override per run with `OPENCODE_MODEL`.
- **Acceptance:** A worker's completion message proves nothing. Read the diff, run the relevant existing checks (tests, lint, build), and confirm the OpenSpec tasks match before accepting.
- **Failures:** Diagnose and fix the specific failure, or send a targeted correction. Never rerun the same task blindly.
- **Context budget:** Load only the files the task needs.
- **Conventions:** Respect the existing architecture, conventions and tools. Don't add frameworks, dependencies, MCP servers or global config without the user's approval.
<!-- ai-sdlc:end -->
