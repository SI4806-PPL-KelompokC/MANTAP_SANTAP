# PBI-01 — Melihat Informasi Profil

Owner: Alil. Scope: read-only profile for the current authenticated user, following FR-02/UC-02 and approved DEC-001–004/DEC-008–009.

## Flow and authorization

Login, then choose **Profil saya** in the shared navbar. GET `/profile` (`profile.show`) uses Laravel `auth` middleware. `ProfileController::show` reads only `$request->user()`; it never accepts a user ID from path/query/input. Guest HTML requests redirect to login; guest JSON requests receive 401. No role-specific profile pages or Admin access to other profiles are introduced.

The page uses `layouts.app` and existing Bootstrap tokens. It displays name, email, role, phone number and address using escaped Blade output. Null/blank phone/address show **Belum diisi**. There is no edit/completion action, and no password/hash is displayed.

## Shared and database impact

Only `routes/web.php` (controller import and one authenticated GET route) and `layouts/app.blade.php` (one authenticated navigation link) are changed. No User/model, authentication behavior, schema/migrations, dependencies, role contract or decision log changes are needed.

## Tests

- `php artisan test --filter=ProfileTest`: all four roles, correct own data, nullable/blank fields, guest rejection, query/path tampering, read-only methods and escaped values.
- `php artisan test`: existing regression suite plus PBI-01.
- `php artisan dusk --without-tty`: existing authentication smoke tests plus profile navigation, correct data, query tampering, mobile fallbacks and guest redirect. See `UI_TESTING_FOUNDATION.md` for the isolated MySQL/browser setup.

## Manual testing

1. Prepare local database and built frontend according to the foundation documentation; run `php artisan serve`.
2. Login as each role (Vendor, Customer, Relawan, Admin) and choose **Profil saya**. Check the displayed account values.
3. Use a test account with phone/address filled; compare with its stored data. For an account without those values, check **Belum diisi** appears twice. No profile editor is included.
4. Add `?user_id=<another_user_id>&id=<another_user_id>` to `/profile`; it must still display the logged-in account.
5. `/users/<another_user_id>/profile` and `/profile/<another_user_id>` must return 404.
6. Logout, then visit `/profile` directly or in a private browser; expect the login page.
7. At mobile width, expand navigation to access the profile link; verify long values wrap without horizontal overflow.

## Limitations and commit

PBI-02, PBI-03, Vendor Profile and Volunteer Verification are intentionally excluded. Completing optional fields remains future work. No new team decisions are introduced.

Suggested commit: `Implement PBI-01 own profile view`
