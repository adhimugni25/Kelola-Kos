# Dashboard Side Navigation Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Make the left rail the primary navigation for all super-admin and kos-manager pages while preserving every existing route and feature.

**Architecture:** Add reusable Blade partials for the admin rail and manager rail, then render them inside a shared dashboard shell on pages that currently render a subnav. The global topbar becomes role-aware but minimal: brand, dashboard link, password link, theme switch, and logout; feature links remain exclusively in the side rail. Existing dashboard pages keep their content and use the same partials so active state is consistent everywhere.

**Tech Stack:** Laravel Blade, CSS custom properties in `resources/css/app.css`, existing `x-dash-icon` SVG component, existing Vite JavaScript and PHPUnit feature tests.

**Spec:** `docs/superpowers/specs/2026-11-14-dashboard-side-navigation-design.md`

## Global Constraints

- Preserve all existing URLs, controllers, authorization checks, queries, and feature behavior.
- Do not introduce a new frontend framework or chart/navigation dependency.
- Keep light/dark theme support using existing CSS tokens such as `--accent-9`, `--panel`, `--line`, and `--text-muted`.
- Keep keyboard focus indicators, accessible labels, `aria-current`, and mobile usability.
- Admin and manager feature navigation must not be duplicated in the global topbar.

## Review Focus

- Guest, resident, admin, and manager users must not see navigation links for roles they cannot access; pin this in `NavbarTest` and existing auth tests.
- Admin feature links must preserve their exact route and active state on index, show, form, and filtered pages; pin this in `NavbarTest` and admin feature tests.
- Manager rail links must preserve the selected `$kost` and active state across nested room, payment, import, report, scan, and edit routes; pin this in `ManageKostTest` and a new navigation assertion.
- `/manage` has no single kost context and must render a portfolio rail without generating invalid route parameters; pin this in `ManageKostTest`.
- The rail must remain usable at mobile widths and not cause horizontal page overflow; pin this with CSS/build verification and a view-level class assertion.

---

### Task 1: Add reusable navigation rail partials

**Files:**
- Create: `resources/views/admin/partials/rail.blade.php`
- Create: `resources/views/manage/partials/rail.blade.php`
- Modify: `resources/views/admin/dashboard.blade.php`
- Modify: `resources/views/manage/home.blade.php`
- Modify: `resources/views/manage/kosts/show.blade.php`
- Test: `tests/Feature/NavbarTest.php`, `tests/Feature/ManageKostTest.php`

**Interfaces:**
- Admin rail consumes the current request route and emits links for dashboard,
  orders, kos/langganan, managers, and payment channels.
- Manager portfolio rail consumes `$kosts` and emits the portfolio dashboard
  link plus one link per managed kost.
- Manager kost rail consumes `$kost` and emits links for summary, rooms,
  facilities, fields, payments, channels, scan, imports, reports, and edit.
- Each active feature link must include `class="dash-rail-link is-active"`
  and `aria-current="page"` when its route pattern matches.

- [ ] **Step 1: Write failing navigation assertions**

  Add assertions that the admin dashboard and manager kost dashboard render the
  shared rail links, that a nested manager page marks its matching rail item
  active, and that `/manage` renders the portfolio rail without requiring a
  `$kost` parameter.

- [ ] **Step 2: Run the focused tests to verify the new assertions fail**

  Run:

  ```sh
  php artisan test --compact tests/Feature/NavbarTest.php tests/Feature/ManageKostTest.php
  ```

  Expected: failures because the new rail partials and consistent active states
  do not yet exist on all targeted pages.

- [ ] **Step 3: Implement the admin rail partial**

  Create `admin.partials.rail` using the existing `x-dash-icon` component and
  route patterns `admin.dashboard`, `admin.orders.*`, `admin.kosts.*`,
  `admin.managers.*`, and `admin.channels.*`. Keep the labels and destinations
  aligned with the current `admin.partials.nav` links.

- [ ] **Step 4: Implement the portfolio and kost-context manager rails**

  Create `manage.partials.rail` with a context switch based on whether `$kost`
  is present. Use `$kosts` for `/manage`; use `$kost` for feature pages. Preserve
  the existing route names and pass the model to every kost-scoped route.

- [ ] **Step 5: Replace dashboard-local duplicated rail markup with partials**

  Update the three redesigned dashboard views to include the new partials while
  preserving their existing content, metric values, and dashboard layout.

- [ ] **Step 6: Run focused tests to verify the rail behavior passes**

  Run the same focused command. Expected: PASS, including active state and
  portfolio-context assertions.

### Task 2: Create a shared dashboard shell for feature pages

**Files:**
- Create: `resources/views/components/dashboard-shell.blade.php`
- Modify: `resources/views/admin/partials/nav.blade.php`
- Modify: `resources/views/manage/partials/nav.blade.php`
- Modify: all admin views currently including `admin.partials.nav`
- Modify: all manage views currently including `manage.partials.nav`
- Test: `tests/Feature/NavbarTest.php`, existing admin/manage feature tests

**Interfaces:**
- `x-dashboard-shell` accepts a `context` attribute (`admin`, `portfolio`, or
  `kost`) and an optional `$kost`/`$kosts` context, then renders the rail and
  its slot inside `.dash-shell` and `.dash-main`.
- Existing view content remains in the slot; no controller data contract is
  changed.

- [ ] **Step 1: Add failing assertions that feature pages use the side shell**

  Extend navigation tests to request an admin index page and a manager feature
  page, asserting `.dash-shell`, `.dash-rail`, and the expected rail link are
  present while the old `.subnav` is absent.

- [ ] **Step 2: Run the focused tests and confirm failure**

  Run:

  ```sh
  php artisan test --compact tests/Feature/NavbarTest.php tests/Feature/ManageKostTest.php tests/Feature/AdminDashboardTest.php
  ```

- [ ] **Step 3: Implement `x-dashboard-shell`**

  Render the appropriate rail partial based on `context`, then wrap the view
  slot in the existing dashboard grid structure. Keep the component generic
  enough for both admin and manager feature pages without moving feature logic.

- [ ] **Step 4: Migrate admin feature views**

  Replace each `@include('admin.partials.nav')` with the admin dashboard shell.
  Preserve page headings, forms, tables, status messages, and actions exactly;
  only change the outer navigation wrapper.

- [ ] **Step 5: Migrate manager feature views**

  Replace each `@include('manage.partials.nav', ['kost' => $kost])` with the kost
  dashboard shell. Ensure every migrated view still receives the existing
  `$kost` variable and nested route links remain unchanged.

- [ ] **Step 6: Remove obsolete subnav output**

  Leave the old partial files as compatibility shims only if needed by an
  unmigrated view; otherwise remove their rendered markup and ensure no admin or
  manager feature page emits `.subnav`.

- [ ] **Step 7: Run the affected feature tests**

  Run:

  ```sh
  php artisan test --compact tests/Feature/NavbarTest.php tests/Feature/ManageKostTest.php tests/Feature/AdminDashboardTest.php tests/Feature/SubscriptionDisplayTest.php
  ```

  Expected: PASS with unchanged feature behavior and new shell assertions.

### Task 3: Simplify the global topbar by role

**Files:**
- Modify: `resources/views/components/layout.blade.php`
- Modify: `resources/css/app.css`
- Modify: `resources/js/navbar.js`
- Test: `tests/Feature/NavbarTest.php`, `tests/Feature/AuthTest.php`

**Interfaces:**
- The layout keeps `data-nav`, `data-nav-indicator`, theme toggle, and common
  account actions so existing guest/resident navbar tests continue to work.
- For authenticated admins and managers, feature links are omitted from the
  topbar; the topbar retains brand, role dashboard, password, theme, and logout.
- The rail owns feature navigation and uses `dash-rail-link`, not `.nav-link`.

- [ ] **Step 1: Add failing assertions for role-specific topbar contents**

  Assert that authenticated admin and manager pages do not render the feature
  labels from the old topbar menu, while guests and residents retain their
  current dashboard/tagihan behavior.

- [ ] **Step 2: Run navigation and auth tests to verify failure**

  Run:

  ```sh
  php artisan test --compact tests/Feature/NavbarTest.php tests/Feature/AuthTest.php
  ```

- [ ] **Step 3: Update the layout topbar**

  Make the authenticated menu role-aware without querying new data in the view.
  Remove the super-admin pending-order count link from the topbar because the
  order destination is now owned by the admin rail. Keep the common dashboard,
  password, theme, and logout controls.

- [ ] **Step 4: Scope navbar indicator behavior**

  Update `navbar.js` only as needed so the indicator continues to work for the
  remaining topbar links and does not attempt to manage rail links. Preserve
  focus, resize, and reduced-motion behavior.

- [ ] **Step 5: Run navigation/auth tests to verify the topbar passes**

  Run the focused command again. Expected: PASS for guest, resident, admin,
  and manager contexts.

### Task 4: Style the unified rail shell responsively

**Files:**
- Modify: `resources/css/app.css`
- Modify: `resources/views/components/dashboard-shell.blade.php`
- Test: `tests/Feature/NavbarTest.php`; frontend build verification

**Interfaces:**
- Desktop: `.dash-shell` uses a fixed-width sticky rail and a flexible content
  column.
- Mobile: the rail becomes a horizontal scrollable control row without causing
  body overflow.
- Existing theme tokens and focus styles remain the only color source for the
  rail states.

- [ ] **Step 1: Add view-level assertions for responsive classes and accessibility**

  Assert that the shell emits `aria-label`, `dash-rail-link`, and visible focus
  semantics on migrated pages.

- [ ] **Step 2: Implement shared shell CSS refinements**

  Consolidate duplicated dashboard rail rules, add a shell modifier for feature
  pages if necessary, and ensure tables/forms remain readable beside the rail.
  At the existing mobile breakpoint, make the rail scroll horizontally while
  preserving 44px touch targets.

- [ ] **Step 3: Build the frontend**

  Run:

  ```sh
  npm run build
  ```

  Expected: Vite build succeeds with no CSS or JavaScript compilation errors.

### Task 5: Full verification and cleanup

**Files:**
- Modify: any files required by formatter or test fixes from Tasks 1–4
- Test: full test suite and generated view compilation

- [ ] **Step 1: Clear compiled views and run the complete test suite**

  Run:

  ```sh
  php artisan optimize:clear
  php artisan test --compact
  ```

  Expected: all existing and new tests pass.

- [ ] **Step 2: Format changed PHP files**

  Run:

  ```sh
  vendor/bin/pint
  ```

  Expected: formatter completes successfully without changing unrelated files.

- [ ] **Step 3: Re-run the complete test suite after formatting**

  Run `php artisan test --compact` again and verify it remains green.

- [ ] **Step 4: Review the diff for scope and route preservation**

  Confirm no controller, route, query, authorization, or feature behavior was
  altered; confirm all admin and manager pages use the side navigation and no
  obsolete feature subnav remains rendered.
