# SiCasti landing layout design

## Intent

Make the landing hero feel more credible to prospective extras by showing consented public talent photos instead of invented casting and attendance cards.

## Goals and non-goals

- Keep the existing headline, actions, and database-backed statistics.
- Make open casting easy to reach from the first screen.
- Keep the collage responsive and use only already-public profile photos.
- Do not add a query, dependency, or new page section.
- Do not restyle unrelated landing sections.

## Constraints

- Use `HomeController`'s consent-filtered `$castExtras` and the existing public photo route.
- Keep UI copy free of em dashes.
- Keep statistics sourced from database values.
- Preserve existing uncommitted changes and do not commit or push.

## Approaches

1. Restyle the existing mock cards. Fast, but still presents invented interface content.
2. Replace the mock cards with a compact collage from the public roster. Uses real, consented talent photos and existing data, without backend changes.
3. Move the full casting-list section directly below the hero. Improves access, but reshuffles unrelated page content and expands the change.

## Direction

Use approach 2. The user asked for a landing layout polish without naming a specific weak section, so this pass assumes a talent-first hero. Retain the live lowongan action and database statistics; avoid moving other sections.

## Implementation and verification

Change only the homepage hero markup and its landing-specific style overrides. Verify existing hero and compact-landing tests, Blade compilation, responsive browser screenshots, live photo URLs, and the absence of em dashes in changed UI copy.
