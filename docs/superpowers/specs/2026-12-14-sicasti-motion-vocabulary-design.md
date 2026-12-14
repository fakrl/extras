# SiCasti Motion Vocabulary

## Intent

Add purposeful motion to existing SiCasti lists, submit buttons, statistics, and dialogs without changing the product flow or adding dependencies.

## Goals

- Stagger lowongan and account list items by 40ms.
- Morph marked auth and application submit buttons through idle, loading, and server-confirmed success.
- Roll digits in the login trust panel and dashboard statistics.
- Animate native dialog entry and exit, with exit faster than entry.
- Keep server-rendered values and standard POST/redirect behavior authoritative.

## Non-goals

- Redesign screens or animate unrelated content.
- Add an animation package, change routes, or convert forms into new server APIs.
- Animate every list or number across the application.

## Constraints

- Reuse Blade, CSS, vanilla JS, and native `<dialog>`.
- Use 220ms ease-out for entrances and 150ms for exits.
- Respect `prefers-reduced-motion`; remove translation, stagger delay, and rolling motion when reduced.
- Keep motion enhancement progressive: forms still submit normally without JavaScript.
- Preserve existing dirty worktree changes. Do not commit or push.

## Approaches

1. **Shared vanilla motion partial with explicit data hooks (chosen).** Include it from app and auth layouts, mark only the requested lists, statistics, and forms, and use native dialog transitions. One place owns timing and reduced-motion behavior.
2. **Per-page inline animation code.** Rejected because the same interaction would drift across layouts and duplicate state handling.
3. **Animation library.** Rejected because the request forbids adding one and native CSS/JS already covers the states.

## Design calls

- The auth panel's live trust counts and dashboard KPI/metric values remain database-rendered. JavaScript decorates their digits without changing the accessible value.
- List entries use a small fade and upward movement with exactly 40ms between items.
- Submit interception is limited to marked same-origin POST forms. It follows the existing redirect, shows success only for an explicit success marker or an authenticated auth-flow destination, and uses the exact dashboard destination for apply success. Validation, duplicate-apply, incomplete-profile, and error responses return unchanged. Network failure restores the button and presents an explicit retry-safe message.
- Native dialogs use a 220ms entry and 150ms exit. On mobile, the existing dialog bottom-sheet positioning remains unchanged.
- Reduced motion removes list delays, digit rolling, and spatial movement; state labels and server feedback remain available.

## Acceptance

- Requested list groups receive 40ms stagger in normal motion and no stagger when reduced motion is enabled.
- Marked auth and apply buttons expose idle/loading/success states, disable duplicate submits, and do not claim success on validation or server errors.
- Login and dashboard statistics retain their exact final values and accessible text while digits roll.
- Dialogs and bottom sheets enter in 220ms and exit in 150ms; reduced motion suppresses movement.
- Focused Laravel tests, browser interaction checks, Blade compilation, and `git diff --check` pass.
