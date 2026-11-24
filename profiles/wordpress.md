<!-- ai-sdlc:profile=wordpress -->
# Profile: WordPress

## Setup (once; record results in `.ai-sdlc/project-context.md`)

1. Identify the shape: full site, theme (parent/child, block or classic), plugin or mu-plugin; where the repository root is (site root or `wp-content`).
2. Environment: LocalWP, wp-env, DDEV, Docker or other; how WP-CLI runs here (LocalWP "Open site shell" or the site's WP-CLI launcher).
3. Versions in use and minimums to support: WordPress, PHP, database, builder and key plugins (`wp core version`, `wp plugin list`, `Requires PHP` / `Requires at least` headers).
4. Record only the capabilities this project actually uses:
   - Gutenberg: block theme, `theme.json`, custom blocks (`block.json`), patterns
   - Elementor: kit/global styles, Theme Builder templates, widgets, V3 widgets or V4 atomic elements
   - Custom theme / ACF: field groups, `acf-json/`, custom post types and taxonomies
   - SEO, caching/CDN, forms, multilingual plugins
5. Existing checks: PHPCS + WPCS, PHPCompatibilityWP, PHPStan (+ `php-stubs/wordpress-stubs`), PHPUnit, JS build/lint, E2E. Recommend missing ones; don't install them.
6. Tools: WP-CLI, installed skills (`wordpress-router`, `wp-project-triage`, `wp-wpcli-and-ops`, `wp-plugin-development`, `wp-rest-api`, `wp-performance`, `wp-block-themes`, `wp-builder-adapter`, `wp-playground`), project MCP servers. Recommend Elementor MCP or the MCP Adapter only when the capability exists and WordPress is 6.9+.

## Working rules

- Never edit WordPress core or third-party plugins/themes in place; use a child theme, hooks or a project plugin. Business logic goes into a plugin, not the theme.
- Builders: native, editable structures (Elementor containers, globals, templates, dynamic tags; Gutenberg blocks, patterns, `theme.json`). No whole-page HTML widgets. The client must still be able to edit the content.
- Treat database/content changes (options, posts, Elementor data, ACF fields, menus) as part of the change: describe them in the OpenSpec change and make them reproducible (WP-CLI, scripts, exports). Run `wp db export` before changing the database; run `wp search-replace` with `--dry-run` first.
- Security: sanitize input, escape output, nonces, capability checks, `$wpdb->prepare()` for SQL, no secrets in code.
- Performance: load assets only where needed, optimized images (WebP/AVIF, correct sizes), no render-blocking scripts; server side with `wp-performance`, front end with Core Web Vitals.
- No destructive WP-CLI (db reset/import, search-replace, deleting plugins or content) outside local environments without explicit approval.
- Legacy sites: code must run on the recorded minimum PHP and WordPress versions. Check with PHPCompatibilityWP (`--runtime-set testVersion <min>-`); reproduce old versions with LocalWP or WordPress Playground (`wp-playground`, `blueprint` skills).

## MCP (project configs only)

- Elementor MCP or another MCP Adapter server through WP-CLI, without passwords (LocalWP sites; the site must be running):
  `powershell -ExecutionPolicy Bypass -File "{{AI_SDLC_ROOT}}\tools\add-wp-mcp.ps1" -SitePath "<LocalWP site folder>" -Clients claude,codex,opencode`
- List the servers a site offers first: run the site's WP-CLI with `mcp-adapter list`.

## Done checklist for site work

- The client can still edit what they expect to edit (templates, globals, content).
- Responsive at 1440/1024/768/390; forms deliver; no PHP notices or warnings from project code in `debug.log`.
