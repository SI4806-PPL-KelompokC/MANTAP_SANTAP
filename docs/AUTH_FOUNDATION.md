# Shared Authentication & Role Foundation

Branch: `foundation_auth_SPRINT1`. Scope: FR-01 supporting foundation only, not PBI-01–21.
Uses existing Laravel session authentication and PHPUnit. No new packages.

## Shared contract

- `User::PUBLIC_ROLES`: vendor, customer, relawan.
- `User::ROLES`: the public roles plus admin.
- `users.id/name/email/password` retain Laravel names.
- A new migration adds required `role` (string, 20), optional `phone_number` (string, 30), and optional `address` (text).
- Role is deliberately excluded from general mass assignment. Registration assigns the validated public role explicitly; future profile forms must never assign role.
- No profile routes/forms, Vendor Profile, verification fields or verification authorization.

## Migration and existing accounts

The new migration checks for existing users BEFORE changing the schema. If any exist, it stops instead of assigning an arbitrary role. Request a reviewed backfill plan for that database. Do not delete accounts or run `migrate:fresh` to bypass the check.
Normal `php artisan migrate` works on a new database; original migrations remain untouched.
Rollback drops the three added fields and loses their contents; review data before rollback.

## Local MySQL setup

Do not commit `.env` or credentials. Create a separate local MySQL database and database user, then set these in the LOCAL `.env`:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=<your_local_database>
DB_USERNAME=<your_local_database_user>
DB_PASSWORD=<your_local_password>
```

Remove/adjust any SQLite `DB_DATABASE` override or `DB_URL`. Keep `SESSION_DRIVER=database`.
With `pdo_mysql` installed, run `php artisan config:clear` then `php artisan migrate`.
Do not run this migration against shared/production data without reviewing the existing-account check.
The existing `.env` and `.env.example` are not changed by this task.

## Internal Admin

Run `php artisan db:seed --class=AdminSeeder` interactively. Enter name, unique email and a password of at least eight characters; password input is hidden. There are no committed admin credentials. Existing accounts are never promoted or overwritten. Seeder is intentionally not part of DatabaseSeeder and refuses non-interactive execution.

## Routes and flow

- Guest-only GET/POST `/register` and `/login`.
- Registration validates name/email/password confirmation and one public role. Email is normalized to lowercase. Successful registration logs in and regenerates the session.
- Login validates credentials, limits failed attempts per email/IP (5 attempts per minute), regenerates the session and honors the intended protected URL, otherwise `/dashboard`.
- `/dashboard` is a minimal authenticated landing page, not a feature dashboard or profile.
- POST `/logout` logs out, invalidates session data and regenerates the CSRF token.
- All routes run under the standard web middleware, including CSRF/request-forgery protection. All POST forms include `@csrf`.
- Registration is also limited to 10 submissions per minute per client via Laravel throttle middleware.

Protect future routes with `['auth', 'role:vendor']` or `['auth', 'role:vendor,admin']`. Unauthorized roles receive 403. Admin has no implicit bypass: list admin explicitly when appropriate. Feature owners must add record ownership checks themselves.

Authentication views use basic semantic Blade HTML, with no external assets or new styling dependencies. Bootstrap baseline integration remains separate shared work; this task does not change Tailwind/Vite/package files.

## Automated tests

Run `php artisan test`. Existing PHPUnit configuration uses isolated SQLite `:memory:` and array sessions/cache; no local MySQL data is touched. Tests cover public roles, invalid/admin registration, validation, unique email, hashing, login failure/throttling, session rotation/logout, guest protection, role authorization and internal admin creation. Dedicated CSRF tests enable the check normally bypassed by Laravel tests.
These tests do not certify MySQL integration or browser behavior. Dusk is not installed in this task.

## Manual checks (after local database setup)

1. Run `php artisan serve`; open `/register`. Only Vendor, Customer, Relawan appear.
2. Register each public role using different emails. Expect `/dashboard`, then POST logout.
3. Submit an altered registration request with `role=admin`; expect a validation error and no admin account.
4. Try duplicate email, invalid email, a short password and mismatching confirmation.
5. Log in with correct and incorrect credentials; repeated failed attempts are limited.
6. Open `/dashboard` in a private browser window while logged out; expect `/login`.
7. Inspect session cookie before/after login; it must change. Logout and revisit the protected page; access requires login.
8. Remove CSRF token from a POST using browser tools; the request must be rejected. GET `/logout` must not log out.
9. Create an Admin using the interactive seeder and log in normally. Admin is still absent from public registration.
10. Exercise role-protected routes when integrated by their feature owner. Automated role tests use test-only routes.
