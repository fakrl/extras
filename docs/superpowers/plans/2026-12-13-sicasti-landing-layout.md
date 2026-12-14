# SiCasti Landing Layout Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Replace invented hero cards with a responsive collage of consented public talent photos.

**Architecture:** Reuse `HomeController`'s `$castExtras` and the existing public photo route. Keep the hero copy, actions, and database-backed statistics; change only the hero markup, landing-specific styles, focused tests, and session notes.

**Tech Stack:** Laravel Blade, CSS, PHPUnit, existing browser tooling.

**Spec:** [2026-12-13-sicasti-landing-layout-design.md](../specs/2026-12-13-sicasti-landing-layout-design.md)

## Global Constraints

- Use only profiles returned by `ExtrasProfile::tampilDiBeranda()`.
- Keep statistics sourced from database values.
- Keep UI copy free of em dashes.
- Preserve existing uncommitted changes and do not commit or push.
- Do not edit `resources/views/partials/theme-style.blade.php`.

## Review Focus

- No qualifying public profiles: avoid rendering an empty collage or mock content.
- Fewer than three profiles in a filtered collection: render only available consented profiles.
- Unapproved, inactive, or photo-less profiles: never include their image URLs.
- Narrow viewport: keep the collage within the hero width and avoid overlap with the floating casting count.
- Existing live statistics: preserve database-derived values and their current empty-data behavior.

---

### Task 1: Replace the mock hero with public talent photos

**Files:**
- Modify: `resources/views/welcome.blade.php`
- Modify: `resources/views/partials/landing-sections-style.blade.php`
- Test: `tests/Feature/HeroSorotTest.php`
- Modify: `docs/DEV-NOTES.md`
- Create: `.lavish/landing-polish-round-two.html` and responsive screenshots

**Interfaces:**
- Consumes: `HomeController`'s consent-filtered `$castExtras`; `route('public.extras.foto', $ex->share_token)`.
- Produces: a three-photo maximum `.lp-hero-collage` using `.lp-collage-item` and `.lp-collage-img`; retain `.hp-hero-float` and existing stats behavior.

- [x] **Step 1: Add a failing feature test**

Add `test_hero_uses_public_talent_photos_instead_of_mock_cards`. Create four eligible profiles using the consent pattern from `BhBerandaCastTest`; assert the rendered hero contains three public thumbnail URLs and no `.hp-mock-stack`.

- [x] **Step 2: Run the focused test and confirm it fails**

Run: `php artisan test tests/Feature/HeroSorotTest.php --filter=hero_uses_public_talent_photos`
Expected: FAIL because the hero still renders mock cards.

- [x] **Step 3: Replace mock markup and style the collage**

Render up to three `$castExtras` portraits through the existing public photo route. Keep images decorative, preserve the floating live casting count, and add responsive collage overrides only to `landing-sections-style.blade.php`.

- [x] **Step 4: Run focused feature tests**

Run: `php artisan test tests/Feature/HeroSorotTest.php tests/Feature/CkLandingRingkasTest.php`
Expected: PASS, including live-stat and no-hotlink assertions.

- [x] **Step 5: Verify Blade and browser layouts**

Compile Blade views, then capture the running page at 1440x900, 1024x768, 768x1024, and 390x844. Confirm no empty collage, no horizontal overflow, and no UI em dash.

- [x] **Step 6: Create the Lavish round-two review and update session notes**

Create a separate comparison artifact without overwriting `.lavish/landing-polish-review.html`. Append the change and verification status to `docs/DEV-NOTES.md`.
