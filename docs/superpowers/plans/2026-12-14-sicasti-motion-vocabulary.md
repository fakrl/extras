# SiCasti Motion Vocabulary Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox syntax for tracking.

**Goal:** Add the requested stagger, submit morph, rolling-number, and dialog-exit motion to SiCasti without a new dependency.

**Architecture:** A shared Blade partial owns stagger, rolling-number, and native-dialog motion. A separate submit partial owns the auth/application button state machine. Existing layouts load the partials; explicit data attributes limit motion to requested UI.

**Tech Stack:** Laravel Blade, vanilla JavaScript, CSS, PHPUnit, Edge/Playwright.

**Spec:** [2026-12-14-sicasti-motion-vocabulary-design.md](../specs/2026-12-14-sicasti-motion-vocabulary-design.md)

## Global Constraints

- List item delay is 40ms; entrances are 220ms ease-out; dialog exits are 150ms.
- Honor `prefers-reduced-motion` by removing stagger delay and spatial/digit movement.
- Use existing CSS and JavaScript only. Do not add a library or change routes.
- Keep server-rendered statistics and existing POST/redirect validation authoritative.
- Keep UI copy free of em dashes and preserve the dirty worktree.
- Do not commit or push.

## Review Focus

- Reduced-motion users: no spatial movement, digit rolling, or list delay. Test with reduced motion enabled.
- Invalid auth/apply submissions: never show success. Test server validation and same-page redirects.
- Lost network response: restore a retryable idle state and do not send a duplicate request automatically. Test the fetch rejection path.
- Formatted and accessible counts: retain exact text and readable labels while visual digits roll. Test currency/separators and accessible text.
- Empty and filtered lists: do not animate empty-state placeholders or re-run entrance motion on already-visible rows. Test empty and populated results.

---

### Task 1: Add shared list and dashboard motion

**Files:**
- Create: `resources/views/partials/motion-ui.blade.php`
- Modify: `resources/views/layouts/app.blade.php`
- Modify: `resources/views/layouts/auth.blade.php`
- Modify: `resources/views/welcome.blade.php`
- Modify: `resources/views/extras/projects/index.blade.php`
- Modify: `resources/views/admin/projects/index.blade.php`
- Modify: `resources/views/super-admin/akun/index.blade.php`
- Modify: `resources/views/admin/akun/extras.blade.php`
- Modify: `resources/views/admin/akun/client.blade.php`
- Modify: `resources/views/admin/dashboard.blade.php`
- Modify: `resources/views/client/dashboard.blade.php`
- Modify: `resources/views/extras/dashboard.blade.php`
- Modify: `resources/views/super-admin/dashboard.blade.php`
- Modify: `resources/views/partials/korlap-ringkasan.blade.php`
- Test: `tests/Feature/MotionUiTest.php`

**Interfaces:**
- Consumes: explicit `data-motion-stagger` list containers and `data-motion-stagger-item` children; `.auth-trust-chip strong`, `.kpi-angka`, `.metric-value`, `.viz-center-num`, `.viz-legend-val`, and explicit hooks on standalone dashboard totals.
- Produces: `motion-ui.blade.php` styles and initializer for 40ms list stagger, accessible digit rolling, native dialog transitions, and reduced-motion handling.

- [ ] **Step 1: Add failing feature assertions**

Test the public and Extras lowongan lists, account list variants, auth trust counts, and dashboard metric classes for their motion hooks. Assert database-rendered text remains present and empty-state placeholders are not marked as list items.

- [ ] **Step 2: Run the focused test**

Run: `php artisan test tests/Feature/MotionUiTest.php`
Expected: FAIL because motion hooks and shared partial do not exist.

- [ ] **Step 3: Add scoped hooks and shared motion partial**

Load the partial from both layouts. Stagger only marked direct children at 40ms intervals, including newly inserted results after live filtering. Roll digits in marked statistics while preserving their accessible original text. Cover prominent dashboard totals, including standalone Extras/Korlap values. Add dialog entry/exit transitions without changing existing dialog positioning.

- [ ] **Step 4: Verify normal and reduced-motion behavior**

Use Edge at desktop and mobile widths. Check list delays, live-filter insertion, formatted count final text and accessible value, dialog durations, empty lists, and that reduced motion removes movement and delays.

- [ ] **Step 5: Run the focused test**

Run: `php artisan test tests/Feature/MotionUiTest.php`
Expected: PASS.

### Task 2: Morph auth and application submit buttons

**Files:**
- Create: `resources/views/partials/motion-submit.blade.php`
- Modify: `resources/views/auth/login.blade.php`
- Modify: `resources/views/auth/register-extras.blade.php`
- Modify: `resources/views/auth/forgot-password.blade.php`
- Modify: `resources/views/auth/reset-password.blade.php`
- Modify: `resources/views/auth/google-lanjut.blade.php`
- Modify: `resources/views/auth/privasi-consent.blade.php`
- Modify: `resources/views/auth/ubah-password.blade.php`
- Modify: `resources/views/extras/projects/show.blade.php`
- Modify: `resources/views/layouts/app.blade.php`
- Modify: `resources/views/layouts/auth.blade.php`
- Test: `tests/Feature/MotionSubmitMorphTest.php`

**Interfaces:**
- Consumes: `data-motion-submit`, per-button loading/success labels, `data-motion-authenticated="true"` on authenticated app responses, `data-motion-result="success"` for same-page success, and an exact `data-motion-success-url` for the apply form.
- Produces: a progressive same-origin POST handler with idle/loading/success states, duplicate-submit protection, and normal server response navigation.

- [ ] **Step 1: Add failing markup tests**

Assert every targeted auth and application submit button has motion labels and that the layouts expose server-confirmed success markers.

- [ ] **Step 2: Run the focused test**

Run: `php artisan test tests/Feature/MotionSubmitMorphTest.php`
Expected: FAIL because submit hooks and result markers do not exist.

- [ ] **Step 3: Add the button state machine**

Use `FormData` and same-origin `fetch` without changing endpoints or adding an AJAX header. For auth flows, accept a successful redirect only when the returned page is marked authenticated; accept same-page password/reset success only with the explicit success marker. For apply, accept only the form's exact expected dashboard URL, so incomplete-profile redirects and duplicate applications never show a false success. Hold confirmed success for 220ms, then navigate. On validation/server response, navigate to the returned page; on network failure, restore idle and show `Koneksi gagal. Coba kirim lagi.` without retrying.

- [ ] **Step 4: Verify browser states**

Use Edge to check loading, server-confirmed success, validation failure, incomplete-profile and duplicate-apply outcomes, duplicate-submit prevention, and network rejection. Verify reduced motion removes the state transition animation.

- [ ] **Step 5: Run the focused tests**

Run: `php artisan test tests/Feature/MotionSubmitMorphTest.php tests/Feature/ProjectApplicationTest.php tests/Feature/LoginUsernameTest.php`
Expected: PASS.

### Task 3: Document and verify the complete motion set

**Files:**
- Modify: `docs/DEV-NOTES.md`
- Modify: this plan's checkboxes

**Interfaces:**
- Consumes: completed motion implementations and their focused verification results.
- Produces: a dated work note and complete task ledger.

- [ ] **Step 1: Run focused regression tests**

Run: `php artisan test tests/Feature/MotionUiTest.php tests/Feature/MotionSubmitMorphTest.php tests/Feature/ProjectApplicationTest.php tests/Feature/LoginUsernameTest.php tests/Feature/PhaseTwoDashboardAuthTest.php`
Expected: all selected tests pass.

- [ ] **Step 2: Compile Blade and check the diff**

Run: `php artisan view:cache`; then `php artisan view:clear`; then `git diff --check`.
Expected: Blade compiles, compiled views clear, and no whitespace errors appear.

- [ ] **Step 3: Update DEV-NOTES**

Record motion states, reduced-motion behavior, verification output, and that no commit or push was made.
