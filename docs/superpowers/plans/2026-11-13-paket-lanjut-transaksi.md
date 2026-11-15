# Paket Dipilih lalu Lanjut Transaksi Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Make the public pricing section clearly communicate the selected package and provide an explicit next step into the existing transaction flow.

**Architecture:** Keep the existing accessible `radiogroup` selection in `resources/js/landing-demo.js`. Add a per-card status element and make the selected card's existing `/pesan/{months}` link use the primary continuation label; update both state and accessible text whenever selection changes.

**Tech Stack:** Laravel 13, Blade, vanilla JavaScript, Tailwind CSS via Vite, PHPUnit.

**Spec:** `docs/superpowers/specs/2026-11-13-paket-lanjut-transaksi-design.md`

## Global Constraints

- Keep the existing public order route `/pesan/{bulan}` and superadmin approval workflow unchanged.
- Do not add database tables, change order statuses, or alter authorization.
- Keep the existing `radiogroup`/`radio` keyboard interaction and do not put the order link inside the radio button.
- Use existing CSS design tokens; do not add raw hex colors to Blade or new frontend frameworks.
- Status must remain understandable without color alone.

## Review Focus

- Initial page load: exactly one package is selected and its continuation label is correct; covered by the existing landing markup test plus new label assertions.
- Mouse selection: selecting another card updates selection status and continuation text; covered by a focused JavaScript behavior test if the repository's browser test setup supports it, otherwise pinned through source-level assertions and manual build verification.
- Keyboard selection: arrow/Home/End/Space behavior remains intact; covered by existing JavaScript implementation and regression source assertions.
- Order navigation: each package link still targets `/pesan/3`, `/pesan/6`, or `/pesan/12`; covered by the existing landing test.
- No transaction/admin regression: existing public order and admin order tests must remain passing in the full suite.

---

### Task 1: Add explicit selected-package status and continuation labels

**Files:**
- Modify: `resources/views/public/home.blade.php:264-306`
- Modify: `resources/js/landing-demo.js:41-55`
- Modify: `tests/Feature/LandingPageTest.php:33-61`

**Interfaces:**
- Consumes: existing `[data-plan-card]`, `[data-plan-option]`, and `[data-plan-cta]` elements.
- Produces: each card's status text and CTA label are synchronized with the selected card; the selected card uses the exact continuation copy `Lanjutkan dengan paket {label}`.

- [ ] **Step 1: Extend the failing feature test**

  Add assertions that the initial 3-month card contains a visible `Paket dipilih` status and `Lanjutkan dengan paket 3 bulan`, while the other cards retain `Pesan 6 bulan` and `Pesan 12 bulan`.

- [ ] **Step 2: Run the focused test and verify it fails**

  Run: `php artisan test --compact tests/Feature/LandingPageTest.php --filter=plans_are_selectable`

  Expected: FAIL because the new status and continuation label are not yet present.

- [ ] **Step 3: Add stable data attributes and initial labels in Blade**

  Add a per-card status element such as `[data-plan-selection-status]`, initially visible only for the first selected card, and add a data-driven CTA label target while preserving each existing `/pesan/{months}` URL and the accessible radio structure.

- [ ] **Step 4: Update `select(option, focus)` in `resources/js/landing-demo.js`**

  When a card is selected, toggle its status element, set its text to `Paket dipilih` or an equivalent non-color-only state, and update the card CTA to `Lanjutkan dengan paket ${label}` for the selected card and `Pesan ${label}` for unselected cards. Read the label from a safe existing data attribute or the card's plan label text, not from unescaped user input.

- [ ] **Step 5: Run the focused test and verify it passes**

  Run: `php artisan test --compact tests/Feature/LandingPageTest.php --filter=plans_are_selectable`

  Expected: PASS.

- [ ] **Step 6: Build the frontend bundle**

  Run: `npm run build`

  Expected: Vite completes successfully and produces the updated `public/build` assets.

### Task 2: Verify the complete transaction handoff

**Files:**
- Test only: existing feature tests and generated build output from Task 1.

**Interfaces:**
- Consumes: updated public pricing markup and existing public/admin order routes.
- Produces: verified end-to-end handoff contract without changing order processing code.

- [ ] **Step 1: Run public order feature tests**

  Run: `php artisan test --compact tests/Feature/PlanOrderTest.php tests/Feature/LandingPageTest.php`

  Expected: all selected tests pass, including package URLs and order submission/proof behavior.

- [ ] **Step 2: Run the complete test suite**

  Run: `php artisan test --compact`

  Expected: all tests pass.

- [ ] **Step 3: Check patch whitespace**

  Run: `git diff --check`

  Expected: no whitespace errors. Existing unrelated line-ending warnings may remain warnings only.
