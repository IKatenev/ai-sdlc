<!-- ai-sdlc:profile=laravel -->
# Profile add-on: Laravel / PHP

## Setup (once; record results in `.ai-sdlc/project-context.md`)

1. PHP and Laravel versions (`php artisan --version`, `require.php` in `composer.json`), local environment (Herd, Sail/Docker, Laragon, other), database, queue, cache and mail drivers.
2. Frontend: Blade, Livewire, Inertia (React/Vue), Vite, Tailwind.
3. Checks: Pest or PHPUnit, Pint, Larastan/PHPStan, Rector, frontend build/lint.
4. Laravel Boost: installed (`composer show laravel/boost`)? If not, recommend `composer require laravel/boost --dev` then `php artisan boost:install` (writes guidelines, skills and the project MCP for the selected agents). Its MCP stays in the project config.
5. Plain PHP without a framework: autoloading (PSR-4), Composer scripts, minimum PHP version; PHPCompatibility for older targets.

## Working rules

- Laravel conventions: Form Requests for validation, Policies/Gates for authorization, Eloquent with eager loading (no N+1 queries), a migration for every schema change (never edit applied migrations), configuration through `.env` and `config/`, queues for slow work.
- No destructive commands (`migrate:fresh`, `migrate:reset`, `db:wipe`) outside local; on staging or production only with explicit approval and after a backup.
- Security: guarded mass assignment, CSRF, escaped Blade output, rate limiting, no secrets in the repository.
- Tests for new behavior (feature tests for HTTP, unit tests for domain logic); run Pint and static analysis before accepting.
