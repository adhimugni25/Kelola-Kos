# Mobile Rail Labels Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Make every admin and manager rail item recognizable and usable in the mobile drawer with an icon and visible menu name.

**Architecture:** Keep the existing Blade rail partials as the single source of navigation links. Add visible text labels to those links and style the existing rail as a vertical, scrollable drawer below 600px; remove the conflicting mobile horizontal-rail override. Preserve current JavaScript drawer controls and route definitions.

**Tech Stack:** Laravel 13, Blade, CSS in `resources/css/app.css`, existing vanilla JavaScript, PHPUnit.

**Spec:** `docs/superpowers/specs/2026-11-14-mobile-rail-labels-design.md`

## Global Constraints

- Keep the existing rail for desktop and mobile; do not create a separate mobile menu.
- Preserve routes, authorization, active states, resident navigation, and business logic.
- Mobile drawer links include icon-left and menu-name-right, including manager kost links.
- Mobile drawer remains vertical, scrollable, and touch targets remain at least 44px.
- Add no dependencies or new breakpoints.

## Review Focus

- Each admin link and active state keeps its existing destination and label; test rendered labels/routes on admin dashboard.
- Manager portfolio rail includes the dashboard and every assigned kost name; test rail markup with linked kos.
- Manager kost rail includes each feature name and retains the correct route; test representative feature links.
- Drawer can open/close using toggle, close button, backdrop, and Escape without duplicate rail hooks; verify existing JS behavior and hooks.
- Narrow viewport does not turn drawer into a horizontal strip; verify CSS keeps column layout and vertical overflow under the mobile breakpoint.

---

### Task 1: Add accessible text labels to rail links

**Files:**
- Modify: `resources/views/admin/partials/rail.blade.php`
- Modify: `resources/views/manage/partials/rail.blade.php`
- Test: `tests/Feature/NavbarTest.php`

**Interfaces:**
- Consumes: existing `<x-dash-icon>` names, route helpers, and active-state conditions.
- Produces: each `.dash-rail-link` contains its icon and a visible text element with the corresponding existing menu name.

- [ ] Add feature assertions for admin labels (`Ringkasan`, `Pesanan`, `Kos dan langganan`, `Akun pengelola`, `Kanal pembayaran`) and manager labels (`Dasbor`, `Ringkasan`, `Kamar`, `Fasilitas`, `Form penghuni`, `Pembayaran`, `Kanal bayar`, `Scan QR`, `Impor`, `Laporan`, `Data kos`).
- [ ] Run the focused assertions and verify the expected failure before markup changes.
- [ ] Add a `<span>` label beside each existing icon without changing hrefs, route names, or active-state conditions.
- [ ] Run `php artisan test --compact tests/Feature/NavbarTest.php` and confirm the assertions pass.

### Task 2: Keep the mobile rail as a labeled vertical drawer

**Files:**
- Modify: `resources/css/app.css`
- Test: `tests/Feature/NavbarTest.php`

**Interfaces:**
- Consumes: `.dash-rail-link` icon and label markup from Task 1; existing `[data-dashboard-rail]`, `[data-rail-toggle]`, `[data-rail-close]`, `[data-rail-backdrop]` hooks.
- Produces: at `max-width: 599px`, rail is a fixed off-canvas vertical drawer, labels are visible, links align icon-left/text-right, and content scrolls vertically.

- [ ] Add assertions that admin and manager dashboard output contains one rail hook, one toggle hook, and one backdrop hook.
- [ ] Run the focused rail test before CSS changes and confirm current markup contract.
- [ ] Remove the later `@media (max-width: 640px)` rule that overrides `.dash-rail` into a horizontal strip; retain only non-conflicting spacing styles if still needed.
- [ ] Ensure mobile drawer `.dash-rail` uses `flex-direction: column`, `.dash-rail-link` uses `justify-content: flex-start`, text labels remain visible, and the rail has vertical overflow.
- [ ] Run `php artisan test --compact tests/Feature/NavbarTest.php tests/Feature/AuthTest.php`.

### Task 3: Final verification

**Files:** No additional files.

- [ ] Run `vendor/bin/pint --dirty --format agent`.
- [ ] Run `php artisan view:cache`.
- [ ] Run `npm run build`.
- [ ] Run `php artisan test --compact` and confirm zero failures.
- [ ] Review the final diff to confirm no route, role, or business-logic changes.
