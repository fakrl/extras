# DA.5b Extras Account Safety Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (required by the repository instructions) to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Protect Admin-created Extras and all Extras with project history from automatic deletion, review unknown legacy origins before cleanup, and show accurate first-login status.

**Architecture:** Add account-origin and login-timestamp fields to `users`. Backfill Admin-created origins only from proven `CREATE_USER` logs; keep unresolved legacy Extras out of cleanup until an Admin classifies them. Record successful authentication through Laravel's `Login` event, then expose the status only in Admin and Super Admin account lists.

**Tech Stack:** PHP 8.3+, Laravel, Eloquent, Blade, PHPUnit, SQLite feature tests.

**Spec:** `docs/SPEC.md` DA.5b, approved choices in `.lavish/da5b-account-safety-review.html`.

## Global Constraints

- `users.dibuat_oleh` is a nullable foreign key to `users` with `nullOnDelete`.
- Backfill creator IDs only from matching `CREATE_USER` activity logs with an Extras user as the subject and an Admin or Super Admin as the actor.
- Extras with any persisted project application remain excluded from cleanup, regardless of account origin or application status.
- Unreviewed legacy account origins must not enter automatic or manual prune scopes.
- Account origins created after rollout are recorded explicitly as `admin` or `mandiri`; temporary passwords do not expire.
- Track successful authentication in `last_login_at`; a null value means the user has not logged in.
- Dev server uses port 9999, never port 8000.
- UI copy must not use em dashes; validation errors must be human Indonesian.
- Do not modify the six WIP files or `resources/views/partials/theme-style.blade.php`.
- Update `docs/DEV-NOTES.md`; do not commit or push.

## Review Focus

1. A legacy Extras with no provable creator stays out of prune until reviewed. Test that unknown origin is not returned by `mangkrak()`, reminders, scheduled deletion, or manual Prune.
2. A reviewed self-registered Extras with an old, incomplete profile remains eligible for existing cleanup thresholds. Test the existing 30-day and 7-day behavior.
3. Every Extras with a persisted `ProjectApplication`, including completed participation and a graded selection without attendance, stays protected. Test reminders, scheduled deletion, and manual Prune for both cases.
4. Only an allowed, successful password or Google authentication changes `last_login_at`. Test failed credentials and a valid password for a blocked account leave it unchanged.
5. Deleting the creator cannot turn an Admin-created Extras into a prune candidate. Test the nullable foreign-key behavior and retained origin classification.

---

## File Structure

- Create `database/migrations/*_add_da5b_account_safety_fields_to_users_table.php` for `dibuat_oleh`, `asal_akun`, and `last_login_at`, and for conservative, evidence-based backfill.
- Modify `app/Models/User.php` for the origin relationship, casts, and the single cleanup guard.
- Modify `app/Http/Controllers/Admin/UserManagementController.php` and `routes/web.php` for recording manual origin and reviewing unknown legacy accounts.
- Modify `app/Http/Controllers/Auth/RegisterController.php` and `app/Http/Controllers/Auth/GoogleController.php` so new self-registered accounts have a known origin.
- Create `app/Listeners/RecordUserLogin.php` and register it in `app/Providers/AppServiceProvider.php`.
- Modify `app/Models/ActivityLog.php` for the account-origin review audit label.
- Create `resources/views/admin/akun/extras-asal.blade.php`; add its entry point and dormant badge to `resources/views/admin/akun/extras.blade.php`.
- Modify `resources/views/partials/extras-card.blade.php` and `resources/views/super-admin/akun/index.blade.php` to show the dormant badge in Super Admin account cards.
- Create `tests/Feature/Da5bAccountSafetyTest.php` and `tests/Feature/Da5bLastLoginTest.php`; extend `tests/Feature/BnMangkrakTerjadwalTest.php` and update `database/seeders/DemoLengkapSeeder.php` where cleanup fixtures need an explicit self-registration origin.
- Update `docs/PRD-LITE.md`, `docs/DATABASE-SCHEMA.md`, and append the session result to `docs/DEV-NOTES.md`. Preserve the existing uncommitted DA work in `docs/PRD-LITE.md`.

---

### Task 1: Persist and Enforce Account Origin

**Files:**
- Create: `database/migrations/*_add_da5b_account_safety_fields_to_users_table.php`
- Modify: `app/Models/User.php`
- Modify: `app/Http/Controllers/Admin/UserManagementController.php`
- Modify: `app/Http/Controllers/Auth/RegisterController.php`
- Modify: `app/Http/Controllers/Auth/GoogleController.php`
- Test: `tests/Feature/Da5bAccountSafetyTest.php`
- Test: `tests/Feature/BnMangkrakTerjadwalTest.php`
- Modify: `database/seeders/DemoLengkapSeeder.php`

**Interfaces:**
- Produces `User::dibuatOleh(): BelongsTo`.
- Casts `last_login_at` as a datetime and adds `users.asal_akun`, with `admin`, `mandiri`, or `belum_diperiksa` values. Keep provenance fields non-fillable and set them only in trusted controller code.
- `User::scopeMangkrak()` includes only reviewed `mandiri` accounts, still excludes every account with `extrasProfile.applications`, and retains existing age/profile rules.

- [ ] **Step 1: Write origin and cleanup regression tests**

Add tests named `test_backfill_uses_only_proven_create_user_logs`, `test_admin_created_extras_are_marked_admin_and_never_pruned`, `test_unknown_origin_is_protected_until_admin_review`, `test_any_project_application_protects_self_registered_extras`, and `test_deleted_creator_does_not_make_admin_origin_prunable`. Cover:
- Admin and Super Admin manual creation records the authenticated creator and `asal_akun=admin`.
- Self-registration and Google registration set `asal_akun=mandiri`.
- Migration backfill requires action `CREATE_USER`, a User subject that is an Extras account, and a logged actor role of Admin or Super Admin; other logs do not establish origin.
- Unknown legacy origin is excluded from reminders, scheduled deletion, and manual Prune until reviewed.
- Any existing project application protects the Extras, including `selesai_produksi` and `lolos` with a grade and no attendance, across reminders, scheduled deletion, and manual Prune.
- Hard-deleting a creator sets `dibuat_oleh` to null but keeps `asal_akun=admin` and the account out of cleanup.
- A reviewed, old, incomplete `mandiri` account remains eligible for the existing 30-day prune behavior.

- [ ] **Step 2: Run the focused tests and verify the new assertions fail**

Run: `php artisan test --compact tests/Feature/Da5bAccountSafetyTest.php tests/Feature/BnMangkrakTerjadwalTest.php`

Expected: new DA.5b assertions fail because origin fields and account-source handling do not exist yet; existing cleanup behavior remains represented by its current tests.

- [ ] **Step 3: Add the migration and conservative backfill**

Add nullable `dibuat_oleh` with a self-referencing foreign key and `nullOnDelete`, nullable `last_login_at`, and nullable `asal_akun`. Set existing Extras to `belum_diperiksa`. Backfill `admin` and `dibuat_oleh` only from the earliest matching `CREATE_USER` log whose subject is an existing Extras User and whose logged actor role is `admin` or `super_admin`. Leave unmatched Extras as `belum_diperiksa`; do not guess.

- [ ] **Step 4: Add origin model behavior and record known origins**

Add `dibuatOleh()`, the `asal_akun` cast, and the `last_login_at` datetime cast to `User`. Set `admin` plus the current actor ID in `storeExtras()`. Set `mandiri` in both self-registration controllers. Keep provenance fields out of mass assignment.

- [ ] **Step 5: Gate all cleanup through the existing scope**

Update `scopeMangkrak()` to require `asal_akun=mandiri` while preserving the existing no-application relation guard and all age/profile conditions. Set cleanup fixtures and the demo ghost account to `mandiri`; leave unknown accounts protected.

- [ ] **Step 6: Run origin and cleanup tests**

Run: `php artisan test --compact tests/Feature/Da5bAccountSafetyTest.php tests/Feature/BnMangkrakTerjadwalTest.php`

Expected: both project-history cases and unknown origins are protected across scope consumers; reviewed self-registration still follows the prior prune rules.

### Task 2: Review Unknown Legacy Origins

**Files:**
- Modify: `routes/web.php`
- Modify: `app/Http/Controllers/Admin/UserManagementController.php`
- Modify: `app/Models/ActivityLog.php`
- Modify: `resources/views/admin/akun/extras.blade.php`
- Create: `resources/views/admin/akun/extras-asal.blade.php`
- Test: `tests/Feature/Da5bAccountSafetyTest.php`

**Interfaces:**
- `UserManagementController::asalUsulExtras(Request $request): View` lists paginated Extras with `asal_akun=belum_diperiksa` at `GET admin.akun.extras.asal`.
- `UserManagementController::updateAsalUsulExtras(Request $request, User $user): RedirectResponse` accepts `asal_akun=mandiri|admin` at `PATCH admin.akun.extras.asal.update`; `dibuat_oleh` is optional and, if supplied, must reference an Admin or Super Admin.
- Reviewing an account records the acting user in `ActivityLog` with action `REVIEW_USER_ORIGIN`.

- [ ] **Step 1: Write tests for legacy review access and outcomes**

Test that Admin can view only unknown Extras; marking one `mandiri` makes it eligible for the existing prune rules, while marking it `admin` keeps it protected. When a creator ID is supplied, assert it belongs to a valid Admin or Super Admin. Test rejection of non-Extras targets and invalid creator IDs, and verify an audit log is written.

- [ ] **Step 2: Run the focused review tests and verify they fail**

Run: `php artisan test --compact tests/Feature/Da5bAccountSafetyTest.php`

Expected: the review routes and actions are missing.

- [ ] **Step 3: Add the protected review workflow**

Add the GET and PATCH routes under the existing Admin/Super Admin account-management middleware. Paginate only unresolved Extras. Validate the selected origin and optional creator; do not allow arbitrary roles or request mass assignment. Keep unresolved records out of cleanup until the review action succeeds.

- [ ] **Step 4: Add the review page and account-list entry point**

Show unresolved count and a link on the existing Admin Extras page. The review page must offer explicit `mandiri` and `admin` decisions, an optional creator selector restricted to Admin/Super Admin accounts, and a clear statement that unresolved accounts are protected from automatic cleanup. Use Indonesian copy without em dashes.

- [ ] **Step 5: Audit origin decisions and run review tests**

Record the reviewer and account as an activity log. Run: `php artisan test --compact tests/Feature/Da5bAccountSafetyTest.php`

Expected: only unresolved Extras appear; successful decisions are audited and immediately produce the intended cleanup eligibility.

### Task 3: Record First Login and Show Dormant Status

**Files:**
- Create: `app/Listeners/RecordUserLogin.php`
- Modify: `app/Providers/AppServiceProvider.php`
- Modify: `resources/views/partials/extras-card.blade.php`
- Modify: `resources/views/admin/akun/extras.blade.php`
- Modify: `resources/views/super-admin/akun/index.blade.php`
- Test: `tests/Feature/Da5bLastLoginTest.php`

**Interfaces:**
- `RecordUserLogin::handle(Login $event): void` updates the authenticated, non-blocked User's `last_login_at` without changing unrelated profile timestamps.
- The account card gets an optional secondary badge that is supplied only by Admin and Super Admin account lists.

- [ ] **Step 1: Write login timestamp and badge tests**

Test successful password login and Google login set `last_login_at`; failed credentials and valid credentials for a blocked account do not. Test a null timestamp shows `Belum pernah login` in both Admin and Super Admin Extras listings, while a non-null timestamp does not show the badge.

- [ ] **Step 2: Run the focused login tests and verify they fail**

Run: `php artisan test --compact tests/Feature/Da5bLastLoginTest.php`

Expected: successful authentication leaves `last_login_at` null and the account lists lack the badge.

- [ ] **Step 3: Register the successful-login listener**

Create `RecordUserLogin` for Laravel's `Illuminate\Auth\Events\Login` and register it in `AppServiceProvider`. Skip trashed or `diblokir()` users because the password controller rejects them after the guard fires. Use a quiet update so sign-in does not trigger unrelated model events or overwrite `updated_at`.

- [ ] **Step 4: Add the dormant indicator to both account lists**

Render `Belum pernah login` only when `last_login_at` is null, only for Extras account-management views, and keep it out of public/profile cards. Do not infer login state from `wajib_ganti_password`.

- [ ] **Step 5: Run login and auth regression tests**

Run: `php artisan test --compact tests/Feature/Da5bLastLoginTest.php tests/Feature/LoginUsernameTest.php tests/Feature/BoLoginGoogleTest.php`

Expected: allowed password and Google logins update timestamps; failed or blocked attempts do not; existing login and Google behaviors pass.

### Task 4: Document and Verify DA.5b

**Files:**
- Modify: `docs/PRD-LITE.md`
- Modify: `docs/DATABASE-SCHEMA.md`
- Modify: `docs/DEV-NOTES.md`

**Interfaces:**
- Documentation describes `dibuat_oleh`, `asal_akun`, and `last_login_at`, the legacy review gate, and preserved project-history protections.
- `DEV-NOTES.md` records changed files, focused test results, and any manual verification still required.

- [ ] **Step 1: Update product and schema documentation**

Add DA.5b account-origin review, automatic-cleanup protection, and accurate first-login status to PRD-LITE and document the new Users columns in DATABASE-SCHEMA. Preserve the existing DA.3 edits in PRD-LITE.

- [ ] **Step 2: Run the complete targeted verification set**

Run the DA.5b feature tests, cleanup tests, manual-account tests, login tests, and Google auth tests. Run Pint on changed PHP files, `php artisan view:cache`, `php artisan view:clear`, and `git diff --check`.

Expected: all selected tests, lint, Blade compilation, and whitespace checks pass. Do not run or start a dev server unless needed; if started, use port 9999.

- [ ] **Step 3: Append the implementation result to DEV-NOTES**

Record the migration/backfill rule, legacy review behavior, login badge behavior, focused verification results, and remaining manual checks. Do not commit or push.

---

## Self-Review

- Spec coverage: creator tracking, origin backfill, unknown-origin review, all cleanup paths, first-login marker, project-history guard, tests, and required documentation are assigned to tasks.
- Failure modes: unproven origins, invalid review choices, removed creator, project history without participation, failed or blocked authentication, and both account-list presentations have explicit tests.
- Type consistency: `dibuatOleh()` returns `BelongsTo`; the login listener consumes `Login`; origin values are restricted to `admin`, `mandiri`, and `belum_diperiksa`.
- Scope: no changes to cleanup age, warning interval, password-expiry behavior, public profile visibility, or unrelated WIP files.
