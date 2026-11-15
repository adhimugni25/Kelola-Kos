# Public Kost Detail UI Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Improve the public kost detail page with a clear hero, prominent booking CTA, and compact responsive room cards.

**Architecture:** Keep the existing `PublicSite\KostController` data contract and route unchanged. Restructure only the Blade view and add scoped CSS classes for hero, CTA, room grid, facilities, and services.

**Tech Stack:** Laravel Blade, existing CSS tokens, PHPUnit, Vite.

**Spec:** `docs/superpowers/specs/2026-11-14-public-kost-detail-ui-design.md`

## Global Constraints

- Preserve route, authorization, query, room status filtering, and booking URLs.
- Use existing room images and `/rooms/{room}/image` endpoint only.
- No fabricated images, statistics, or claims.
- Preserve light/dark mode, keyboard focus, and 44px touch targets.

## Review Focus

- A kos with many rooms remains scannable and does not create horizontal overflow.
- A room without an image has the same image area size as a room with an image.
- Guest, resident, and non-resident CTA branches remain distinct and unchanged.
- Empty rooms, facilities, and services remain understandable.
- Long kos names, room names, and descriptions wrap without breaking the hero or cards.

---

### Task 1: Add regression contract for public detail layout

**Files:**
- Modify: `tests/Feature/PublicKostTest.php`.

- [ ] Add assertions for hero, CTA panel, room grid, room image frame, facilities section, and service section.
- [ ] Run the focused test and confirm it fails because the new hooks do not exist.

### Task 2: Implement public detail markup and styling

**Files:**
- Modify: `resources/views/public/kost.blade.php`.
- Modify: `resources/css/app.css`.

- [ ] Add the semantic hero, summary, CTA panel, responsive room grid, and compact facility presentation.
- [ ] Preserve all existing route calls, guest/auth branches, room data, and service data.
- [ ] Add scoped responsive CSS with fixed 4:3 room media and visible focus/selected states where interactive.
- [ ] Run the focused test and confirm it passes.

### Task 3: Final verification

- [ ] Run `vendor/bin/pint --dirty --format agent`.
- [ ] Run `php artisan view:cache`.
- [ ] Run focused public and booking tests.
- [ ] Run `npm run build`.
- [ ] Run `php artisan test --compact`.
- [ ] Review diff for unchanged route and business logic.
