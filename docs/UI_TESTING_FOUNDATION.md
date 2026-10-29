# Shared UI & Browser Testing Foundation

Branch: `foundation_ui_testing_SPRINT1`. This changes presentation and testing only. Authentication controllers, role contract, User/model schema, and PBI-01–21 are unchanged. See approved DEC-008 and DEC-009.

## Frontend setup

Run `npm ci` then `npm run build` after cloning or pulling. Use `npm run dev` during UI development. The build is required for Dusk; do not leave a stale `public/hot` pointing at a stopped Vite server. Production must include the generated `public/build` assets.

Bootstrap 5.3.8 is installed through npm. CSS is imported in `resources/css/app.css`; Bootstrap's bundled JavaScript (including Popper) is imported in `resources/js/app.js`. No Sass or additional UI/component framework is needed. Tailwind and its Vite plugin were removed after inspection: only the original Laravel welcome template depended on them. That placeholder now uses the shared SANTAP layout. Existing route destinations and authentication behavior are unchanged.

## Feature view convention

```blade
@extends('layouts.app')
@section('title', 'Judul halaman')
@section('content')
    <h1 class="h3">Judul halaman</h1>
    <div class="card"><div class="card-body">Konten fitur</div></div>
@endsection
```

The layout supplies Vite assets, an accessible skip link, responsive Bootstrap container/navbar, current account name/role, logout POST with CSRF, flash `success`/`error`, validation summary, and the content section. Links reference only existing routes. `layouts.auth` remains a compatibility alias for `layouts.app`.

Use Bootstrap classes directly:

| Element | Convention |
| --- | --- |
| Primary action | `btn btn-primary` |
| Secondary action | `btn btn-secondary` (white surface, green border/text) |
| Field | `form-label`, `form-control` or `form-select` |
| Validation | `is-invalid`, `invalid-feedback`, `aria-invalid`, `aria-describedby` |
| Surface | `card`, `card-body`; optional `rounded-4 shadow-sm` |
| Positive badge | `badge bg-success-subtle text-success-emphasis` |
| Pending/warning badge | `badge bg-warning-subtle text-warning-emphasis` |
| Neutral badge | `badge bg-secondary-subtle text-secondary-emphasis` |
| Feedback | `alert alert-success`, `alert alert-danger`, `alert alert-warning` |

Badge examples describe presentation only; this foundation does not introduce business statuses. Never communicate a status through color alone. Server-side validation and authorization remain required.

## Color tokens

Tokens are CSS variables in `resources/css/app.css`:

| Token | Value |
| --- | --- |
| `--santap-primary` | `#07875F` |
| `--santap-primary-dark` | `#06694D` |
| `--santap-mint` | `#E8F7F1` |
| `--santap-background` | `#F8F9F8` |
| `--santap-surface` | `#FFFFFF` |
| `--santap-text` | `#202522` |
| `--santap-text-secondary` | `#6B746F` |
| `--santap-border` | `#E4E9E6` |
| `--santap-accent` | `#C87500` |
| `--santap-warning-text` | `#965800` |

The requested orange remains the accent; darker warning text is used on pale orange (`#FFF3DF`) for readability. Measured contrast: white/primary 4.53:1, secondary text/page background 4.57:1, warning text/pale orange 5.18:1. Subtle borders are decorative, not the only indication of an interactive control. Bootstrap error styling remains available.

## PHPUnit

Run `php artisan test`. The existing suite still uses isolated SQLite in memory. `tests/TestCase.php` disables Vite resolution for HTTP tests so they do not require a frontend server/build. Browser tests extend a different base and load real built assets. PHPUnit remains the baseline for validation, business, authorization and data integrity tests.

## Dusk: dedicated environment

Laravel Dusk is a development dependency, auto-discovered by Laravel. Do not deploy development dependencies or enable Dusk on a public server. Use `composer install --no-dev` and `APP_ENV=production` for production deployments.

1. Install PHP extensions required by Composer, Chrome and the development Composer dependencies (`composer install`).
2. Create a **dedicated local MySQL database named `santap_dusk`**. Give a dedicated test user privileges only on that database. Do not point Dusk at development/shared/production data.
3. Copy `.env.dusk.example` to `.env.dusk.local`. Set the LOCAL MySQL host/port/user/password, keep `APP_ENV=dusk`, `DB_CONNECTION=mysql`, `DB_DATABASE=santap_dusk`, and `APP_URL=http://127.0.0.1:8011`. Do not set `DB_URL`.
4. Generate a separate test key with `php artisan key:generate --env=dusk.local`. Never commit `.env.dusk.local` or any credentials.
5. Run `php artisan config:clear`, then `npm ci` and `npm run build`.
6. Install ChromeDriver with `php artisan dusk:chrome-driver --detect`. Verify its major version matches the Chrome executable being launched. On Windows, registry detection may lag a Chrome update; install that major explicitly, e.g. `php artisan dusk:chrome-driver 156`. `DUSK_CHROME_BINARY` can select a nonstandard Chrome executable.
7. In one terminal, run `php artisan serve --env=dusk.local --host=127.0.0.1 --port=8011 --no-reload`.
8. In a second terminal, run `php artisan dusk --without-tty`. Close ordinary development activity against this app during the run: Dusk temporarily swaps `.env` with its local Dusk environment and restores it afterward. If the process is forcibly killed, verify restoration from `.env.backup` before normal development.

The browser suite uses `DatabaseMigrations`, which resets tables in `santap_dusk` before each test. `DuskTestCase::createApplication` checks environment, database connection/name, absent DB_URL and uncached configuration before migration traits run. Do not bypass these checks. The separate web server must use the same Dusk environment. Database transactions and SQLite `:memory:` are unsuitable for sharing data with a separate browser/server process.

Each scenario starts with a fresh browser to isolate cookies, DOM state and viewport. ChromeDriver runs locally on port 9515, Chrome is headless by default, and the application runs on port 8011. Do not expose these services externally. Screenshots, console logs, page sources, and local environment files are ignored by Git.

## Smoke test coverage

`tests/Browser/AuthenticationSmokeTest.php` covers:

- Register page, allowed public roles, registration and authenticated landing page.
- Existing-user login, logout and rejection of the protected page after logout.
- Responsive mobile navbar and horizontal-overflow check.
- Desktop/mobile screenshots for visual review.

Tests submit the real UI forms and use the protected page/guest redirect to verify authentication. They do not implement or test any PBI module.

## Local troubleshooting

- **TLS certificate error downloading ChromeDriver:** configure PHP's `curl.cainfo`/`openssl.cafile` with a trusted CA bundle, or pass them for that command with `php -d`. Do not disable certificate verification. On this workstation the existing Git CA bundle resolved the error.
- **Chrome/ChromeDriver mismatch:** compare the actual browser executable version with the driver, not only Windows registry metadata.
- **Connection refused:** start the dedicated MySQL instance and Dusk web server, verify their configured ports, and check ChromeDriver port 9515 is free.
- **Vite manifest missing:** run `npm ci && npm run build` as separate commands if the shell does not support `&&`.
- **Database guard fails:** correct `.env.dusk.local`, remove DB_URL, clear cached configuration, and use only `santap_dusk`.

## Manual smoke checks

1. Open `/`, `/login`, and `/register` at desktop and mobile widths. Verify green styling, readable labels, no horizontal overflow, and mobile navigation toggle.
2. Register each public role with distinct test emails, reach `/dashboard`, and logout.
3. Login with an existing test account; logout; request `/dashboard` again and expect `/login`.
4. Submit invalid input and check summary, field-level messages and focus visibility.
5. Verify navbar account area and logout access at mobile width.
6. Before commit review `git status`/`git diff`: no credential files, build output, screenshots, browser logs or database files should be tracked.

## Scope boundaries

No profile page, profile editing/completion, Vendor Profile, volunteer verification, catalog or transaction module is included. No schema migration is added or changed. Authentication business behavior remains the previously accepted foundation.

## Verification on this workstation

- `npm run build`: passed.
- `php artisan test`: 34 passed, 153 assertions (SQLite in memory).
- `php artisan dusk --without-tty`: 5 passed, 18 assertions, using Chrome/ChromeDriver 156 and an isolated MySQL 8.4.3 instance on loopback port 33077.
- Native mouse interactions were verified by the final passing suite; earlier failures during reused-browser runs were resolved by fresh-browser isolation and direct protected-page checks. No production authentication code was changed to make tests pass.
- The original local `.env` is verified restored after Dusk. Temporary web/MySQL processes are stopped after verification.
- Composer reports a pre-existing medium advisory for `symfony/mime` (CVE-2026-45070). No existing package versions were updated in this foundation. Remediation should be a separate reviewed dependency update.
