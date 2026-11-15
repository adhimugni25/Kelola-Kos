# Mobile UX Manager and Resident Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox syntax for tracking.

**Goal:** Make manager workflows desktop-first but usable on phones, and resident booking/payment/invoice workflows mobile-first.

**Architecture:** Improve the existing shared dashboard shell and area-specific Blade views/CSS without changing business logic or adding dependencies. Implement in manager and resident slices, each with focused regression tests and responsive viewport checks.

**Tech Stack:** Laravel 13, Blade, CSS, vanilla JavaScript, PHPUnit, Vite.

**Spec:** `docs/superpowers/specs/2026-11-15-mobile-ux-manager-resident-design.md`

## Global Constraints

- Keep manager desktop layout as the primary wide-screen experience while supporting phone use.
- Make resident booking, payment, and invoice tasks mobile-first.
- Preserve existing routes and business behavior; do not alter import workflows.
- Add no dependencies; use existing CSS tokens and Blade patterns.
- Test approximately 375px and desktop widths; prevent horizontal overflow.
- Preserve visible labels, keyboard access, focus states, and usable touch targets.

## Review Focus

- Narrow phones: navigation and form controls remain reachable without horizontal scrolling.
- Long content and localized labels: tables and cards wrap or reflow without clipping.
- Multi-step resident booking: progress and primary actions remain clear at each step.
- Manager forms with many fields: grouping remains comprehensible and submit actions stay reachable.
- Desktop regression: existing dashboard rail/content width and table density remain usable.

---

### Task 1: Manager navigation and shell responsiveness

**Files:**
- Modify: `resources/css/app.css`
- Modify: `resources/views/components/layout.blade.php`
- Test: `tests/Feature/NavbarTest.php`, `tests/Feature/ManageKostTest.php`

- [ ] Add assertions for accessible rail toggle, collapsed/expanded state hooks, and manager navigation destinations.
- [ ] Run the focused tests and confirm the responsive contract assertions fail before implementation.
- [ ] Adjust shared shell/rail breakpoints and mobile overlay behavior without changing destinations or desktop rail behavior.
- [ ] Run the focused tests and inspect layout at 375px and desktop width.

### Task 2: Manager operational pages and forms

**Files:**
- Modify: `resources/css/app.css`
- Modify: relevant views under `resources/views/manage/` after audit: rooms, facilities, fields, imports, payments, reports, channels, scan, kost edit/show.
- Test: `tests/Feature/ManageKostTest.php`, `tests/Feature/ManageFacilityTest.php`, `tests/Feature/ImportReportTest.php`, plus a focused responsive contract test if needed.

- [ ] Add test assertions for essential actions, table headings, and mobile-friendly wrappers on selected pages.
- [ ] Run focused tests and confirm new assertions fail before implementation.
- [ ] Reflow tables into scroll-safe or stacked layouts; group long forms and ensure actions remain visible and touch-accessible.
- [ ] Verify import functionality and manager workflows remain unchanged; test at 375px and desktop width.

### Task 3: Resident booking mobile-first flow

**Files:**
- Modify: `resources/css/app.css`
- Modify: `resources/views/resident/booking/*.blade.php`
- Test: `tests/Feature/ResidentBookingTest.php`

- [ ] Add responsive contract assertions for room selection, step navigation, and form actions.
- [ ] Run focused tests and confirm expected failures.
- [ ] Reflow room cards, progress, forms, and sticky/primary actions for phone widths; preserve wide-screen composition.
- [ ] Run booking tests and inspect 375px and desktop width, including validation/error states.

### Task 4: Resident dashboard, payment, and invoice pages

**Files:**
- Modify: `resources/css/app.css`
- Modify: `resources/views/resident/dashboard.blade.php`, `resources/views/resident/invoices/*.blade.php`
- Test: `tests/Feature/InvoicePaymentTest.php`, `tests/Feature/MonthlyInvoiceTest.php`, `tests/Feature/ResidentBookingTest.php`

- [ ] Add tests for invoice/payment content and responsive layout hooks.
- [ ] Run focused tests and confirm expected failures.
- [ ] Make invoice summaries, upload/payment actions, and resident dashboard cards mobile-first with readable wrapping and feedback.
- [ ] Run focused and full suites; inspect 375px and desktop width, then run Pint, `git diff --check`, and `npm run build`.
