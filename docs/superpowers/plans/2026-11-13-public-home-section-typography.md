# Public Home Section Typography Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Give section headings and descriptions outside the hero a consistent, professional typographic hierarchy.

**Architecture:** Update targeted utility classes in the non-hero public home sections and partner-map partial. Keep existing content, colors, page structure, and hero untouched.

**Tech Stack:** Laravel Blade, Tailwind CSS, PHPUnit, Vite.

**Spec:** `docs/superpowers/specs/2026-11-13-public-home-section-typography-design.md`

## Global Constraints
- Do not change hero markup or styles.
- Do not change copy, card layouts, section order, colors, or interaction behavior.
- Preserve the existing Inter/system sans font stack and theme colors.

## Review Focus
- Hero must remain untouched: compare its Blade block before/after.
- Non-hero descriptions should have readable measure and line-height on mobile and desktop.

---

### Task 1: Normalize non-hero section heading and description styles

**Files:**
- Modify: `resources/views/public/home.blade.php`
- Modify: `resources/views/public/partials/partner-map.blade.php`
- Test: `tests/Feature/LandingPageTest.php`

**Interfaces:**
- Consumes: existing section wrapper and content markup.
- Produces: consistent non-hero headings at approximately 28px/36px, semibold, tight tracking; supporting descriptions at 16px, relaxed line height, muted color, max width around 40rem.

- [ ] **Step 1: Add a feature assertion** for consistent type classes on non-hero section headings/descriptions, and assert hero content has no new typography utility changes.
- [ ] **Step 2: Run the focused test**

Run: `php artisan test --compact tests/Feature/LandingPageTest.php --filter=section_typography`
Expected: FAIL because the non-hero markup does not yet use the agreed typography treatment.

- [ ] **Step 3: Update non-hero headings and descriptions** with consistent responsive sizing, weight, line-height, and text measure. Include the partner-map partial; leave hero untouched.
- [ ] **Step 4: Run landing page tests**

Run: `php artisan test --compact tests/Feature/LandingPageTest.php`
Expected: all landing page tests pass.

- [ ] **Step 5: Run full verification**

Run: `php artisan test --compact; npm run build; git diff --check`
Expected: suite and build pass; no whitespace errors.
