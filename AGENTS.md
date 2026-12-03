# Laravel PHP Application

This is a full-stack Laravel PHP application with an Inertia + React + TypeScript + Tailwind frontend. It is the PHP
sibling of `tehas-app/laravel-rust-todo` and `tehas-app/laravel-go-test`: the same fu-todo todo app, feature for
feature. Keep the three comparable — same routes, same JSON shapes, same hardening, same tests.

## Project Layout

- `bootstrap/app.php` — routing (web, api, `health`), middleware groups, and when an answer is JSON.
- `routes/` — `web.php` (the Inertia page and its form), `api.php` (the JSON API), `console.php`.
- `app/Http/Controllers/` — `TodosController` for the page and form; `Api/Todos`, `Api/TodoToggles`,
  `Api/CompletedTodos` for the JSON.
- `app/Http/Requests/StoreTodo.php` — what both the form and the API accept, so they cannot drift.
- `app/Http/Middleware/` — request id, hardening headers, CSP, cross-site writes, body limit, Inertia share.
- `app/Models/Todo.php` — the list, the insert, and `cleanTitle`, the one place a title is decided.
- `database/migrations/` — schema; `create_todos_table` also inserts the five starter todos itself.
- `resources/views/app.blade.php` — the Inertia root view.
- `resources/js/pages/` — Inertia React page components.
- `tests/Feature/`, `tests/Unit/` — HTTP feature tests and unit tests for the pure helpers.

## Commands

- Run tests: `php artisan test` (filter by name: `php artisan test --filter ApiTodosTest`)
- Check PHP formatting: `vendor/bin/pint --test` (fix with `vendor/bin/pint`)
- Run the app: `composer run dev` (server, queue worker and Vite), or `php artisan serve` alone
- Install: `composer install` then `npm ci`; a fresh checkout needs `cp .env.example .env && php artisan key:generate`
- Migrate: `php artisan migrate` (the five starter todos arrive with the table, once)
- Typecheck frontend: `npm run types:check`
- Lint and format frontend: `npm run check` / `npm run check:fix`
- Build frontend assets: `npm run build`

## Conventions

- This is Laravel **PHP**. Check the framework code in `vendor/laravel/framework` and the Laravel PHP docs before
  guessing; never port an API from the Rust or Go siblings — their `bootstrap`, `handlers` and `models` packages are
  not this stack's shape.
- The gates are the contract: `vendor/bin/pint --test`, `php artisan test`, `npm run types:check`, `npm run check`,
  `npm run build`. All five must pass before a pull request is ready.
- Keep the app's answers identical to the siblings': the API table in the README, `{"todo": …}` / `{"todos": …}` /
  `{"ok": true}` / `{"cleared": n}`, a `422` shaped `{"message", "errors"}` for a missing title, and a JSON `404` with
  `message` for a non-numeric or missing id.
- Keep a title's rules in `Todo::cleanTitle` alone. The API and the form both go through it, so neither can drift.
- Keep controllers thin and resource-oriented (`index`, `store`, `destroy`, and one focused controller per
  sub-resource, as in `Api\TodoToggles`). Put a decision in a model or a form request before putting it in a
  controller.
- The hardening headers, the `no-store` on API answers and error pages, the cross-site write guard, and the 32 KiB
  body limit are the app's security story. Change them deliberately, and change the ported test that covers them.
- The 18 feature tests in `tests/Feature/` are ported one for one from the siblings, with the four unit tests beside
  the helpers they cover. Port a sibling's test change here rather than inventing a new shape.
- Write expressive, direct PHP. Favor clear domain names and short cohesive methods over layers of indirection. Use
  comments sparingly — only for a non-obvious *why*, never to narrate what the code does.
- Do not commit `Claude` trailers or footers to commits, pull requests, tags or releases.
