# Responsive Menu Layouts Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Make every non-dashboard admin and manager menu professional, searchable, filterable, paginated with numeric pages, and consistently navigated through a responsive side rail.

**Architecture:** Keep Laravel controllers responsible for server-side search, filters, and pagination. Add reusable Blade layout/toolbar/pagination partials and role-aware rail controls; keep existing routes and business actions unchanged. Use CSS and a small accessible JavaScript controller for the three rail modes: drawer below 600px, compact/expandable rail from 600px to 839px, and permanent labeled rail at 840px and above.

**Tech Stack:** Laravel controllers and Blade, Eloquent pagination, existing CSS custom properties, existing `x-dash-icon`, Vite JavaScript, PHPUnit feature tests.

**Spec:** `docs/superpowers/specs/2026-11-14-admin-manager-menu-layout-design.md`

## Global Constraints

- Dashboard views are out of scope for content redesign.
- For super admin and manager users, rail contains Dashboard, role features, Password, dark/light toggle, and Keluar.
- Use label `Password`, not `Ubah Sandi`.
- Mobile is `< 600px`, tablet is `600px–839px`, and desktop is `≥ 840px`.
- Search/filter submit through GET and pagination preserves query string.
- Pagination uses numeric pages such as `1 2 3 ...`, with accessible previous/next controls.
- Preserve all existing URLs, authorization, form methods, validation, and business behavior.
- Do not load complete large datasets into the browser for search/filtering.
- Keep light/dark tokens, focus-visible states, 44px touch targets, and reduced-motion support.

## Review Focus

- A search term containing spaces, accents, or partial email/name matches the expected records without SQL errors; test each controller's search query.
- A filter combined with pagination keeps every query parameter and returns the correct second page; test `withQueryString()` behavior.
- An empty search/filter result shows an intentional empty state rather than a broken table; test one representative admin and manager list.
- Mobile rail opens, closes via button/backdrop/Escape, traps no inaccessible state, and does not create horizontal body overflow; test rendered hooks and JS behavior.
- Role separation remains intact: manager cannot see admin links and admin cannot access manager-scoped records; run existing authorization tests plus new rail assertions.

---

### Task 1: Build the role-aware responsive rail

**Files:**
- Modify: `resources/views/components/layout.blade.php`
- Modify: `resources/views/admin/partials/rail.blade.php`
- Modify: `resources/views/manage/partials/rail.blade.php`
- Modify: `resources/css/app.css`
- Modify: `resources/js/app.js`
- Create: `resources/js/dashboard-rail.js`
- Test: `tests/Feature/NavbarTest.php`, `tests/Feature/AuthTest.php`

**Interfaces:**
- Rail partials render feature links plus `Password`, theme toggle, and logout
  controls for authenticated admin/manager contexts.
- `dashboard-rail.js` owns `[data-dashboard-rail]`, `[data-rail-toggle]`,
  `[data-rail-close]`, and `[data-rail-backdrop]`; it supports Escape and
  restores focus to the toggle.
- CSS uses `<600px`, `600px–839px`, and `>=840px` media queries.

- [ ] **Step 1: Add failing tests for role rail account controls**

  Assert admin and manager pages render `Password`, `data-theme-toggle`, a
  POST logout form, and no `Ubah Sandi` label. Assert guest/resident tests keep
  their existing navigation.

- [ ] **Step 2: Run the focused tests and verify the expected failure**

  Run:

  ```sh
  php artisan test --compact tests/Feature/NavbarTest.php tests/Feature/AuthTest.php
  ```

- [ ] **Step 3: Move account controls into admin and manager rail partials**

  Add a clearly separated utility section to both rail contexts. Keep logout as
  the existing POST form with CSRF. Use the existing theme toggle markup and
  replace its visible/account label with `Password` for the password route.

- [ ] **Step 4: Add mobile rail hooks and JavaScript**

  Add drawer toggle, close, backdrop, Escape, focus return, and body scroll
  locking behavior. The script must no-op when no dashboard rail exists.

- [ ] **Step 5: Implement responsive rail CSS**

  At `<600px`, hide the rail off-canvas and show it as a drawer. At
  `600px–839px`, use a compact rail with expandable labels. At `>=840px`, keep
  the labeled sticky rail. Preserve visible focus and touch target sizes.

- [ ] **Step 6: Run focused tests and build**

  Run the focused PHPUnit command and `npm run build`; expect all tests and the
  Vite build to pass.

### Task 2: Add reusable menu layout, toolbar, and pagination partials

**Files:**
- Create: `resources/views/components/menu-shell.blade.php`
- Create: `resources/views/components/menu-toolbar.blade.php`
- Create: `resources/views/components/menu-pagination.blade.php`
- Modify: `resources/css/app.css`
- Test: `tests/Feature/NavbarTest.php`, representative menu feature tests

**Interfaces:**
- `x-menu-shell` accepts title, subtitle, actions, and slot content while the
  existing `x-layout` supplies the role rail.
- `x-menu-toolbar` accepts `search`, filter slot, action URL/method, and reset
  URL; it submits with GET and renders accessible labels.
- `x-menu-pagination` accepts an `Illuminate\Contracts\Pagination\Paginator`
  or `LengthAwarePaginator` and renders numeric links with query strings.

- [ ] **Step 1: Write failing view assertions for the common menu contract**

  Assert a migrated page contains `menu-toolbar`, a labeled search input,
  numeric pagination markup, an active page state, and no dashboard hero markup.

- [ ] **Step 2: Run representative tests and verify failure**

  Run the relevant admin and manager feature tests; expected failure is missing
  shared menu markup because current views still use page-specific wrappers.

- [ ] **Step 3: Implement the three Blade components**

  Use existing button/input/chip tokens. Pagination must preserve all current
  query parameters, mark the current page with `aria-current="page"`, and
  disable unavailable previous/next controls without emitting broken links.

- [ ] **Step 4: Add responsive menu CSS**

  Define toolbar grid/flex behavior for the three breakpoints, compact table
  overflow behavior, card fallback classes, empty states, and pagination focus
  states.

- [ ] **Step 5: Run representative tests and confirm green**

  Run the same test command and confirm all existing assertions remain valid.

### Task 3: Paginate and filter super-admin menus

**Files:**
- Modify: `app/Http/Controllers/Admin/PlanOrderController.php`
- Modify: `app/Http/Controllers/Admin/KostController.php` or the actual admin
  kost listing controller used by routes
- Modify: `app/Http/Controllers/Admin/ManagerController.php` or the actual
  manager listing controller used by routes
- Modify: `app/Http/Controllers/Admin/PaymentChannelController.php` or the
  actual channel listing controller used by routes
- Modify: corresponding admin list/form Blade views
- Test: `tests/Feature/PlanOrderTest.php`, `tests/Feature/AdminManagerTest.php`,
  `tests/Feature/PaymentChannelTest.php`, plus the relevant kost feature test

**Interfaces:**
- Each list controller accepts request keys specific to its resource and
  returns a paginator named consistently with the existing view variable.
- Search is case-insensitive and applied to meaningful text fields only.
- Filters use existing enum/status values and do not broaden authorization.

- [ ] **Step 1: Add failing tests for search, filter, page 2, and query retention**

  Create enough records to exceed the page size, request `?search=...`, apply a
  valid filter, request `page=2`, and assert the correct records, numeric link,
  and preserved query string.

- [ ] **Step 2: Run admin tests and verify failure**

  Run the named admin tests; expected failure is missing search/filter behavior
  or paginator variables.

- [ ] **Step 3: Implement server-side queries and pagination**

  Apply request filters before `paginate()`, use a modest fixed page size, and
  call `withQueryString()`. Keep existing eager loads and authorization scopes.

- [ ] **Step 4: Migrate admin list views to menu shell/toolbar/pagination**

  Keep row actions and forms unchanged. Add resource-specific filter controls,
  empty states, and numeric pagination beneath the list.

- [ ] **Step 5: Run all affected admin tests**

  Expected: search/filter/pagination assertions and existing workflow tests all
  pass.

### Task 4: Paginate and filter manager kos menus

**Files:**
- Modify: manager controllers for rooms, payments, facilities/services, fields,
  imports, and reports
- Modify: corresponding manager list Blade views
- Test: `tests/Feature/ManageKostTest.php`, `tests/Feature/InvoicePaymentTest.php`,
  `tests/Feature/ManageFacilityTest.php`, `tests/Feature/ImportReportTest.php`,
  `tests/Feature/PaymentChannelTest.php`

**Interfaces:**
- Every query remains scoped to the route-bound `$kost` and existing manager.
- Search/filter values are read from GET and passed back to the view.
- Reports preserve their existing period filter and export behavior.

- [ ] **Step 1: Add failing tests for representative manager lists**

  Cover room code/status, payment resident/status/period, facility name, and
  import status/date. Assert page 2 and query-string retention.

- [ ] **Step 2: Run the affected tests and verify failure**

  Run the manager feature test subset; expected failure is no server-side search
  or pagination in the current list responses.

- [ ] **Step 3: Implement scoped searches, filters, and pagination**

  Keep relation constraints and eager loading intact. Use `paginate()` for
  lists, `withQueryString()`, and reset to page 1 when search/filter changes.

- [ ] **Step 4: Migrate manager list views**

  Add the shared toolbar and pagination while preserving create/edit/delete,
  approval, import confirmation, and export actions.

- [ ] **Step 5: Run all affected manager tests**

  Expected: all existing and newly added list behavior tests pass.

### Task 5: Final responsive polish and verification

**Files:**
- Modify: `resources/css/app.css`, `resources/js/dashboard-rail.js`, and any
  view/controller files required by verification
- Test: full PHPUnit suite and frontend build

- [ ] **Step 1: Verify all role and responsive hooks**

  Search views for leftover `Ubah Sandi`, rendered feature links in the role
  topbar, unpaginated large list variables, and visible legacy subnav output.

- [ ] **Step 2: Run formatter and frontend build**

  Run:

  ```sh
  vendor/bin/pint
  npm run build
  ```

- [ ] **Step 3: Clear caches and run the complete suite**

  Run:

  ```sh
  php artisan optimize:clear
  php artisan test --compact
  ```

  Expected: every test passes, including all new pagination, filtering, rail,
  and role-navigation assertions.

- [ ] **Step 4: Review responsive layout scope**

  Confirm the dashboard content was not redesigned, menu pages use the shared
  shell, mobile/tablet/desktop breakpoint rules exist, and no route or business
  behavior changed.
