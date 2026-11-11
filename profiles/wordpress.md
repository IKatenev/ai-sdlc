<!-- ai-sdlc:profile=wordpress -->
# Profile: WordPress

## Setup (once; record results in `.ai-sdlc/project-context.md`)

1. Identify the shape: full site, theme, plugin or mu-plugin; local environment (wp-env, LocalWP, DDEV, Docker, other).
2. Record only the capabilities this project actually uses:
   - Gutenberg: block theme, `theme.json`, custom blocks (`block.json`)
   - Elementor: widgets, templates, kit/global styles
   - Custom theme / ACF: field groups, `acf-json/`
   - WooCommerce: template overrides, extensions, checkout customizations
3. Find existing checks: PHPCS/WPCS, PHPStan, PHPUnit, JS build/lint, E2E.
4. Inventory available tools: WP-CLI, installed `wp-*` / `woocommerce-*` skills, MCP servers already configured. Recommend (don't enable) a WordPress MCP or Elementor MCP only when the matching capability exists.

## Working rules

- Never edit WordPress core or third-party plugins/themes in place; use child themes, hooks or project code.
- Treat database/content changes (options, posts, Elementor data, ACF fields) as part of the change: describe them in the OpenSpec change and prefer reproducible WP-CLI/scripts.
- Follow WordPress security practice: sanitize input, escape output, nonces, capability checks.
- No destructive WP-CLI (db reset/import, search-replace) outside local environments without explicit approval.
