<!-- ai-sdlc:profile=nextjs -->
# Profile add-on: Next.js

## Setup (once; record results in `.ai-sdlc/project-context.md`)

1. Next.js version, router (App or Pages), rendering per route (static, ISR, dynamic, client), runtime (Node or Edge), deployment target (Vercel, Node server, static export).
2. Data and auth: route handlers, server actions, external APIs or CMS, database and ORM, auth library.
3. Environment variables: names only, from `.env.example` or the docs; never read real secret values.
4. MCP in the project config: `next-devtools-mcp` for Next.js 16+ (needs the dev server running); the shadcn MCP when shadcn/ui is used.

## Working rules

- Server Components by default; `"use client"` only where interactivity needs it.
- Explicit caching and revalidation; no secrets in client code (`NEXT_PUBLIC_` only for public values).
- Metadata API for SEO (titles, Open Graph, `sitemap.ts`, `robots.ts`); `next/image` and `next/font`.
- Route handlers and server actions: validate input (for example zod), check authorization, handle errors.
- Checks: `next build`, lint, type-check, tests; open the changed routes in the browser and check dev-server errors (next-devtools-mcp).
