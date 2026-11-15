# Navigation Shell Cleanup Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Remove duplicate admin/manager rails, restore account controls to the top navbar, and stabilize navbar layout transitions.

**Architecture:** Keep the existing dashboard/detail-kost rail as the source of truth for dashboard pages. Use the global rail only on non-dashboard menu pages, while the global navbar always owns Password, theme, and logout controls. Normalize navbar slots and disable initial indicator animation.

**Tech Stack:** Laravel 13, Blade components, CSS, vanilla JavaScript, PHPUnit.

**Spec:** `docs/superpowers/specs/2026-11-14-navigation-shell-cleanup-design.md`

## Global Constraints

- Preserve routes, authorization, validation, forms, and business logic.
- Do not change dashboard content or guest/resident navigation behavior.
- Use the existing CSS/Blade/vanilla JS patterns; do not add dependencies.
- Keep controls accessible with labels, focus states, and keyboard behavior.

## Review Focus

- Admin dashboard and manager dashboard/detail pages must render one rail only.
- Admin/manager menu pages must render one rail and one set of account controls.
- Guest/resident pages must retain their existing top navigation.
- Tablet compact rail must not show clipped labels or duplicate utility controls.
- Navbar indicator must not animate from an incorrect position on initial page load or resize.

### Task 1: Separate dashboard shell from menu shell

**Files:**
- Modify: `resources/views/components/layout.blade.php`
- Modify: `resources/views/admin/partials/rail.blade.php`
- Modify: `resources/views/manage/partials/rail.blade.php`
- Test: `tests/Feature/NavbarTest.php`

- [ ] Add regression assertions for one rail and one account-control set on admin dashboard, manager dashboard, and manager kost menu pages.
- [ ] Update layout route detection so dashboard/detail pages use their existing internal rail and non-dashboard pages use the global shell only.
- [ ] Keep Password, theme, and logout in the top navbar for admin/manager; remove duplicate utility rendering from rails.
- [ ] Run the focused navbar tests.

### Task 2: Stabilize navbar geometry and indicator

**Files:**
- Modify: `resources/css/app.css`
- Modify: `resources/js/navbar.js`
- Test: `tests/Feature/NavbarTest.php`

- [ ] Add assertions for stable navbar control markup and absence of duplicate controls.
- [ ] Give the navbar a stable menu/control structure and fix utility alignment across page variants and breakpoints.
- [ ] Make initial indicator placement and resize non-animated while retaining smooth hover/focus transitions.
- [ ] Run focused navbar and auth tests.

### Task 3: Repair menu rail utility spacing and responsive states

**Files:**
- Modify: `resources/css/app.css`
- Modify: `resources/views/components/layout.blade.php`
- Modify: `resources/views/admin/partials/rail.blade.php`
- Modify: `resources/views/manage/partials/rail.blade.php`

- [ ] Ensure compact tablet mode hides only labels and never utility controls twice.
- [ ] Ensure mobile drawer and desktop rail have consistent spacing and no clipped Password/Tema/Keluar content.
- [ ] Run the full feature test suite and Vite build.

### Task 4: Final verification

**Files:**
- No new files.

- [ ] Run `vendor/bin/pint --dirty --format agent`.
- [ ] Run `php artisan view:cache`.
- [ ] Run `npm run build`.
- [ ] Run `php artisan test --compact`.
