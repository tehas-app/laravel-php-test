# Laravel PHP on a Software Factory

This repository is a trial. It tests what it takes to onboard a [Laravel](https://laravel.com) PHP application to the
[Tehas](https://tehas.app) software factory, so that work on the app can arrive as reviewed pull requests built from
GitHub issues.

The app is deliberately small and complete: a todo list on Laravel PHP, Inertia + React and SQLite. It ports
[fu-todo](https://github.com/janit/fu-todo) feature for feature: a JSON API, an optimistic UI, a starter list, and the
same hardening. It is small enough to read in one sitting, but it still uses every layer a real Laravel PHP app has:
routing, controllers, models, migrations, validation, middleware, Inertia pages, feature tests and a Vite build.

It is the third sibling of [laravel-rust-todo](https://github.com/tehas-app/laravel-rust-todo) and
[laravel-go-test](https://github.com/tehas-app/laravel-go-test), the same app on Laravel for Rust and Laravel for Go,
so the three can be compared layer by layer.

## Tehas

[Tehas](https://github.com/tehas-app/tehas-factory) is the Lean Software Factory, powered by the
[Pi coding agent](https://pi.dev) with the [pi-rukas](https://github.com/trail-openers/pi-rukas) extension running the
work cycle. Its name is Estonian for factory. It works like this:

1. A person writes a GitHub issue with acceptance criteria and labels it `tehas:ready`.
2. A dispatcher picks the issue up and starts a cycle in a sandboxed container, on self-hosted models.
3. pi-rukas explores the code, plans, writes the change, runs the repository's own gates and reviews the result.
4. A pull request comes back. A person reviews and merges it. Tehas never deploys.

Tehas installs one factory per product repository. The product meets Tehas through a contract of files it keeps
itself, described in [A new project](https://github.com/tehas-app/tehas-factory/blob/main/host/docs/new-project.md).
Code standards across the Tehas system are in [tehas-standard](https://github.com/tehas-app/tehas-standard).

## The trial

Tehas does not care which stack a product uses, as long as the product states how to install it, verify it and prove
that it starts. Laravel PHP is the stack the other two siblings were measured against, and it is also the one an
agent has the most habits about, so this trial finds out what onboarding the plain one takes:

- Does the sandbox image build and test a Laravel PHP app: PHP 8.3+ with `sqlite3` and `pdo_sqlite`, Composer, and
  Node in one checkout? Composer is a single `phar`, and the SQLite driver needs no C toolchain.
- Do the gates fit the factory's limits? `composer install` of a fresh checkout downloads the framework once, and a
  cycle has CPU, memory and time limits.
- Do the four things the Rust and Go frameworks give you for free get noticed when they are missing here: a request
  id, a health route, a body limit, and input that arrives trimmed. Each one needed its own file or setting; see
  [Differences](#differences).
- Do pi-rukas cycles follow the conventions in `AGENTS.md` instead of writing Laravel for Go or Rust habits into a
  PHP app?
- Can the app run as a per-pull-request preview in one container, with SQLite on a volume?
- How do the pull requests from real issues compare with what a person would write?

### Where the repository stands

| Contract item | State |
| --- | --- |
| `AGENTS.md` with the rules agents work under | Present, written for this app. It still needs the review bar and a "never touch" list |
| Dependencies from lockfiles | Present: `composer.lock` (`composer install`) and `package-lock.json` (`npm ci`) |
| `.pi/verify-cmd`, the fast gate | To add: `php artisan test` and the frontend checks |
| `.pi/verify-cmd-full`, the full gate | To add: also `vendor/bin/pint --test`, `npm run check` and `npm run build` |
| `.pi/smoke-cmd`, proving the app starts | To add: migrate a temporary SQLite file, start the server and ask `/healthz` and `/api/todos` |
| `preview/Dockerfile` | To add |
| `.tehas/tehas.toml`, naming the standard it follows | To decide |

Each step that is done gets its own commit, so the history of this repository is also the record of the onboarding.

## The app

### Run it

```sh
composer install
npm ci
cp .env.example .env
php artisan key:generate    # sets APP_KEY; cookie encryption refuses to start without one
php artisan migrate         # creates database/database.sqlite with five starter todos
composer run dev            # app on :8000, queue worker and Vite together
php artisan test            # feature tests run against their own in-memory SQLite
```

With the `laravel` installer's CLI this is `laravel <command>`; every command also runs as `php artisan <command>`.
For production, run `npm run build` and serve `public/` with any PHP runtime (`php artisan serve`, php-fpm, Octane).

The starter todos are inserted by the migration that creates the table, so they appear exactly once. Clearing your
list does not bring them back. Point `DB_DATABASE` somewhere else to move the database.

**There is no authentication.** There is one list and no accounts. Anyone who can reach the port can read and change
every todo, as in fu-todo. Put a proxy in front for TLS, auth and rate limiting.

### API

| method | path | does |
|---|---|---|
| `GET` | `/api/todos` | list (unfinished first, then newest, max 500) |
| `POST` | `/api/todos` | add, `{"title": "..."}` → `201 {"todo": …}` |
| `DELETE` | `/api/todos` | clear completed → `{"cleared": n}` |
| `POST` | `/api/todos/{id}` | toggle done → `{"todo": …}` |
| `DELETE` | `/api/todos/{id}` | delete one → `{"ok": true}` |

`POST /` also adds a todo from a regular form submission and returns a `303` to `/`. `GET /healthz` is the health
check.

### Where fu-todo's pieces went

| fu-todo | here |
|---|---|
| `db.ts` | `app/Models/Todo.php`, `database/migrations/…_create_todos_table.php` |
| `routes/api/todos/` | `app/Http/Controllers/Api/` (`Todos`, `TodoToggles`, `CompletedTodos`) |
| `routes/index.tsx` | `app/Http/Controllers/TodosController.php` |
| `islands/TodoList.tsx` | `resources/js/pages/Todos.tsx` |
| `requestLog`, `X-Request-Id` | `app/Http/Middleware/RequestId.php` |
| `healthz` | `health: '/healthz'` in `bootstrap/app.php` |
| `bodyLimit` | `App\Http\Middleware\LimitRequestBody` on the `api` group and `POST /` |
| `apiJson` | `shouldRenderJsonWhen` in `bootstrap/app.php`: `api` routes always answer with JSON errors |
| `securityHeaders`, `noStore` | `app/Http/Middleware/ResponseHeaders.php`, `ContentSecurityPolicy.php` |
| `sameOrigin` | the `web` group's CSRF protection, plus `app/Http/Middleware/CrossSiteWrites.php` on the stateless `api` group |

### Differences

- `done` is a JSON boolean, not `0`/`1`.
- Errors are shaped `{"message": …}`, as Laravel shapes them. A missing title is a `422` with field `errors`, not a
  `400`. A non-numeric id is a `404`, not a `400`.
- The CSP is sent outside the `local` environment only, because the Vite dev server injects inline scripts.
- Laravel answers with `Cache-Control: no-store, private` where this app asks for `no-store`: the framework adds its
  own `private` directive to whatever the app sets. The tests assert the directive, not the string.
- Titles are trimmed and empty strings turned to null by Laravel's own global middleware, for JSON bodies as well as
  forms. `Todo::cleanTitle` stays the single place a title is decided: it strips NULs and caps at 200 characters, and
  both routes go through it.
- PHP caps request bodies of its own at `post_max_size` (8 MiB by default), which covers form posts. The app's
  `LimitRequestBody` middleware covers what PHP does not: JSON bodies on the `api` group and `POST /`, refused at
  32 KiB by the declared `Content-Length`, or by the buffered length when nothing was declared.
- With JavaScript disabled, an Inertia page renders nothing without an SSR build, and this app has none. The form is
  still a real `POST /` target, but the page renders no CSRF token, so a posted form without JavaScript is refused
  with a `419`.

## License

Apache License 2.0. See [LICENSE](LICENSE).
