# Menu UI Upgrade Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Make non-dashboard menu pages for super admin, manager, and resident easier to scan and use through consistent shared UI components and responsive styles.

**Architecture:** Improve the existing `x-menu-shell`, `x-menu-toolbar`, shared table/panel/button/chip/pagination styles, and menu-specific shared partials where needed. Keep existing page data, routes, forms, and controller behavior unchanged; desktop table structure remains intact while spacing and mobile overflow become consistent.

**Tech Stack:** Laravel 13, Blade components, existing CSS tokens, Vite, PHPUnit.

**Spec:** `docs/superpowers/specs/2026-11-14-menu-ui-upgrade-design.md`

## Global Constraints

- Do not modify controllers, queries, routes, middleware, validation, or authorization.
- Do not change business labels, data order, booking flow, payment flow, or dashboard design.
- Do not add frontend dependencies.
- Preserve light/dark tokens, keyboard focus, and 44px touch targets.
- Keep existing component and page structures unless a shared wrapper is required for presentation.

## Review Focus

- Long titles, email addresses, and kos names do not break toolbar or table layout; test with existing rendered menu pages and CSS constraints.
- Empty states retain a clear message and do not collapse the panel; verify representative admin, manager, and resident pages.
- Search/filter controls remain usable at mobile widths and preserve GET/reset behavior; verify `menu-toolbar` markup and existing feature tests.
- Status chips remain understandable in light and dark themes and do not rely on color alone; retain status text and semantic classes.
- Tables remain navigable without changing links or actions; verify representative menu routes and existing authorization tests.

---

### Task 1: Improve shared menu component hierarchy

**Files:**
- Modify: `resources/views/components/menu-shell.blade.php`
- Modify: `resources/views/components/menu-toolbar.blade.php`
- Test: `tests/Feature/NavbarTest.php` and representative feature tests

**Interfaces:**
- Consumes: existing `title`, `subtitle`, `actions`, `filters`, search, and reset props.
- Produces: stable semantic classes for menu heading, context text, toolbar search, filters, actions, and reset controls without changing form actions.

- [ ] Add/adjust regression assertions for menu-shell heading, menu-toolbar search input, filter wrapper, submit button, and reset link behavior.
- [ ] Run focused tests before markup changes and confirm the expected contract.
- [ ] Refine shared Blade markup with explicit grouping/classes and accessible labels while preserving all props and URLs.
- [ ] Run focused tests and confirm they pass.

### Task 2: Upgrade shared menu visual system and responsive behavior

**Files:**
- Modify: `resources/css/app.css`
- Test: existing feature tests; no new PHP behavior required for CSS-only changes

**Interfaces:**
- Consumes: shared classes from Task 1 and existing `.table`, `.glass`, `.chip`, `.btn`, `.pagination`, `.menu-*` classes.
- Produces: consistent typography, panel rhythm, button alignment, table readability, status treatment, pagination spacing, and controlled mobile overflow.

- [ ] Add CSS rules for menu heading hierarchy, toolbar surface, filter labels, action grouping, table cell rhythm, status chips, empty states, and pagination.
- [ ] Add mobile rules that keep controls readable, prevent accidental viewport overflow, preserve horizontal table scrolling where needed, and retain 44px touch targets.
- [ ] Ensure dark-mode tokens and focus-visible states remain intact.
- [ ] Run `npm run build` and inspect the compiled asset output.

### Task 3: Apply shared presentation consistently to representative menu pages

**Files:**
- Modify only menu views that currently bypass shared components, if inspection confirms they need the shared wrapper/classes.
- Test: affected feature tests

**Interfaces:**
- Consumes: shared menu component contract from Tasks 1–2.
- Produces: representative super admin, manager, and resident menu pages using the same visual hierarchy without changing their data or actions.

- [ ] Identify pages with inline layout styles or inconsistent headings/actions.
- [ ] Add the smallest markup-only adjustments needed to use shared presentation classes.
- [ ] Run affected feature tests and verify route/action markup remains unchanged.

### Task 4: Final verification

**Files:** No additional files.

- [ ] Run `vendor/bin/pint --dirty --format agent`.
- [ ] Run `php artisan view:cache`.
- [ ] Run focused feature tests for Navbar, Auth, manager, resident, and admin menu behavior.
- [ ] Run `npm run build`.
- [ ] Run `php artisan test --compact` and confirm zero failures.
- [ ] Review final diff to ensure no route, authorization, query, validation, or business-logic changes.
