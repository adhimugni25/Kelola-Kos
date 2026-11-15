# Stronger Scroll Reveal Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Make the existing public section reveal noticeably stronger while preserving its one-time and reduced-motion behavior.

**Architecture:** Adjust only the existing CSS transition for `[data-scroll-reveal]`; JavaScript observer and section markup remain unchanged.

**Tech Stack:** Laravel Blade, CSS, Vite, PHPUnit.

**Spec:** `docs/superpowers/specs/2026-11-13-stronger-scroll-reveal-design.md`

## Global Constraints
- Keep reduced-motion behavior and one-time reveal semantics unchanged.
- Add no dependency and do not animate unrelated pages or components.

## Review Focus
- Reduced-motion users must continue to see content without reveal motion; verify the reduced-motion CSS block remains intact.
- Sections still settle at opacity 1, translateY(0), and scale(1) after reveal.

---

### Task 1: Strengthen public section reveal CSS

**Files:**
- Modify: `resources/css/app.css` in the `[data-scroll-reveal]` rule
- Test: `tests/Feature/LandingPageTest.php` (existing public landing tests)

**Interfaces:**
- Consumes: existing `[data-scroll-reveal]` and `.is-visible` selectors.
- Produces: initial opacity 0.45, translateY(32px), scale(0.98); visible opacity 1, translateY(0), scale(1); 700ms transition.

- [ ] **Step 1: Update the initial and visible CSS states** to the values above, retaining the `prefers-reduced-motion: no-preference` wrapper and using a smooth easing curve.
- [ ] **Step 2: Run landing-page tests**

Run: `php artisan test --compact tests/Feature/LandingPageTest.php`
Expected: all landing page tests pass.

- [ ] **Step 3: Run full verification**

Run: `php artisan test --compact; npm run build; git diff --check`
Expected: full suite and build pass; no whitespace errors.
