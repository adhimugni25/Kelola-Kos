# Partner Map Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Replace landing feature demos with a real Indonesia partner map and add a free coordinate picker for managers.

**Architecture:** Existing Laravel/Blade controllers supply eligible public kos coordinates. A local Natural Earth geometry asset and shared geographic projection render the landing SVG; Leaflet/OSM edits coordinates in authorized kos forms.

**Tech Stack:** Laravel 13, Blade, Tailwind/Vite, JavaScript, Leaflet, OpenStreetMap, Natural Earth.

**Spec:** `docs/superpowers/specs/2026-11-12-partner-map-design.md`

## Global Constraints
- Change only the feature section and location-related forms/data; preserve hero, pricing and existing palette.
- Free services only, no Google Cloud key/billing, no invented partner locations.
- Nullable paired coordinates; latitude -11.5..6.5, longitude 94.5..141.5.
- Public markers require public kos, valid coordinates, and subscription covering today.
- Preserve `#fitur`; use theme tokens, accessible buttons, visible OSM attribution.
- Read project PRD/schema/design and fulfill root AGENTS bootstrap prerequisites before application changes.
- Do not discard existing local changes or automatically commit unrelated work.

## Review Focus
- Missing/partial/zero/out-of-range coordinates must not create false markers.
- Future or expired subscriptions and private kos must not leak onto the map.
- Manager A must not edit coordinates for kos B.
- Tile failure or denied geolocation must leave usable manual coordinate inputs.
- Overlapping markers and narrow screens must retain keyboard access to every kos.

---

### Task 1: Store and validate coordinates
**Files:** new dated migration for `kosts.latitude` decimal(10,7) and `longitude` decimal(10,7); `app/Models/Kost.php`; `app/Http/Controllers/Manage/KostController.php`; `tests/Feature/KostLocationTest.php`.
**Interfaces:** Produce nullable latitude/longitude attributes; existing store/update routes remain unchanged.
- [ ] Inspect project documentation, schema, route authorization, current form components and test factories before editing.
- [ ] Write tests for successful owner update, paired-null clearing, incomplete/non-numeric/out-of-range rejection, zero rejection for longitude, and foreign-kos update returning 404.
- [ ] Run `php artisan test --filter=KostLocationTest --compact`; confirm failure due to absent fields/validation.
- [ ] Add migration, mass-assignment/casts, paired nullable validation; preserve omission behavior for existing callers (omitted fields do not clear stored values).
- [ ] Run targeted tests and project isolation tests; confirm no failures.

### Task 2: Free location picker
**Files:** `package.json`/lockfile; location picker Blade component under `resources/views/components/`; kos create/edit form files discovered in Task 1; new `resources/js/kost-location-picker.js`; existing Vite entry.
**Interfaces:** Component consumes saved/old latitude and longitude, submits fields named latitude/longitude; JS initializes only mounted pickers.
- [ ] Add tests that authorized edit form contains paired labelled inputs, map mount, publication explanation and OSM attribution.
- [ ] Run those tests and confirm missing markup failure.
- [ ] Install Leaflet; implement lazy editor loading, click/drag/manual input synchronization, clear action, explicit geolocation button, error/status text and tile attribution. Never auto-request geolocation. Keep manual inputs usable if JS/tile loading fails.
- [ ] Verify tests and build; browser-test saved marker, drag/click, clearing, denied permission, tile failure and out-of-region device location. Record unsupported checks explicitly.

### Task 3: Eligible partner data
**Files:** `app/Http/Controllers/PublicSite/KostController.php`; `tests/Feature/PartnerMapTest.php`.
**Interfaces:** Pass `partnerLocations` to `public.home` as public-only entries with name, address, latitude, longitude and public detail URL; no manager/resident fields.
- [ ] Inspect subscription column names and timezone rules; write fixtures covering active, future, expired, private, missing/partial/invalid coordinates and multiple subscriptions with no duplicate markers.
- [ ] Assert only eligible entries appear in the dedicated map payload, no user data; existing listing behavior stays unchanged.
- [ ] Run `php artisan test --filter=PartnerMapTest --compact`, confirm failure, then implement filtered SQL query with subscription `whereHas` and explicit public-field mapping.
- [ ] Rerun tests; confirm filtering and inclusive date boundaries pass.

### Task 4: Geographic landing map
**Files:** local Indonesia geometry under `resources/data/`; provenance/license document; `resources/js/partner-map.js`; map projection module/test under `resources/js/`; map Blade partial/component; `resources/views/public/home.blade.php`; `resources/js/landing-demo.js`; `tests/Feature/LandingPageTest.php`.
**Interfaces:** One shared projection maps GeoJSON longitude/latitude and marker coordinates into the same SVG viewBox; mount consumes Task 3 payload via escaped JSON and DOM textContent, not HTML insertion.
- [ ] Write landing tests expecting Lokasi mitra kos, no bento/chart-room demo controls, preserved hero/pricing and `#fitur`; empty map must have honest empty text.
- [ ] Write JavaScript projection tests with reference coordinates for Jakarta and eastern/western bounds; assert consistent transform, finite coordinates and orientation.
- [ ] Run tests to establish failures.
- [ ] Fetch Natural Earth 1:10m country geometry, extract Indonesia without hand-drawing, save geometry locally with original source URL/license and extraction method. Inspect bounds and included islands.
- [ ] Render green country paths with shared aspect-preserving projection, keyboard-focusable/selectable point buttons, hover/focus/selection colors, safe detail panel, and equivalent accessible kos list to handle overlaps. Support touch, reduced motion, mobile and both themes.
- [ ] Replace only section `#fitur`; remove unused demo initialization after confirming no other users. Preserve pricing JS and unrelated hero data/styles.
- [ ] Run projection, partner and landing tests, `npm run build`, Pint for touched PHP files and full `php artisan test --compact`.
- [ ] Verify browser interactions, absence of console errors, both themes/mobile and asset error fallback; record actual results and any tool limitations.
- [ ] Review `git diff` to ensure no hero/palette/pricing or unrelated local changes were overwritten. Commit only if requested.
