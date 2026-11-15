# Camera QR Scanner Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Let managers scan payment-receipt QR codes with the device camera while preserving the existing manual URL fallback and server-side validation.

**Architecture:** Add a lightweight QR scanner dependency to the Vite bundle and initialize it only on the manager scan page. The scanner writes decoded text into the existing `code` input and submits the existing POST form; no QR validation moves to the browser.

**Tech Stack:** Laravel 13, Blade, Vite, vanilla JavaScript, `html5-qrcode`, PHPUnit.

**Spec:** `docs/superpowers/specs/2026-11-14-camera-qr-scanner-design.md`

## Global Constraints

- Server remains responsible for URL parsing, HMAC validation, receipt resolution, and kost ownership.
- Camera starts only after an explicit user action and can be stopped.
- Manual input remains available if camera permission or device support fails.
- Do not change routes, controller validation, authorization, or payment business logic.
- Do not store camera frames or QR payloads in browser storage.

## Review Focus

- Camera permission denial leaves the manual form usable and shows a clear status.
- Starting and stopping the scanner does not leave the camera stream active or duplicate scanner instances.
- A decoded QR value populates the existing `code` field and uses the existing form action.
- Invalid or cross-kost QR values still fail through the existing server validation.
- Build remains compatible with pages that do not contain scanner markup.

---

### Task 1: Add camera scanner UI contract and regression assertions

**Files:**
- Modify: `resources/views/manage/scan/index.blade.php`
- Test: `tests/Feature/ManageScanTest.php` or existing scan feature test

**Interfaces:**
- Produces: `[data-qr-scanner]`, `[data-qr-reader]`, `[data-qr-start]`, `[data-qr-stop]`, `[data-qr-status]`, and the existing `#code` input/form hooks.

- [ ] Locate the existing scan feature test and add a failing assertion for camera controls, reader container, fallback input, and unchanged POST action.
- [ ] Run the focused scan test and verify it fails because camera hooks do not exist.
- [ ] Add accessible camera controls, a reader region, status text, and keep the manual URL input and POST form unchanged.
- [ ] Run the focused scan test and confirm it passes.

### Task 2: Implement camera scanner lifecycle

**Files:**
- Modify: `package.json`
- Modify: `package-lock.json`
- Modify: `resources/js/app.js`
- Create: `resources/js/qr-scanner.js`
- Modify: `resources/css/app.css`

**Interfaces:**
- Consumes: `[data-qr-scanner]` hooks from Task 1 and `html5-qrcode`.
- Produces: explicit start/stop controls, permission/error status, decoded text assignment to `#code`, and cleanup on page unload or stop.

- [ ] Add the scanner dependency with the package manager and confirm lockfile changes only include the requested dependency.
- [ ] Implement `qr-scanner.js` so it no-ops when `[data-qr-scanner]` is absent, starts one scanner instance, stops and clears it, handles permission/unsupported errors, and writes decoded text to the existing input without storing it.
- [ ] Import the module from `resources/js/app.js`.
- [ ] Style the reader preview, controls, status, and mobile layout using existing design tokens and 44px touch targets.
- [ ] Run the Vite build and confirm scanner module compiles.

### Task 3: Final verification

**Files:** No additional files.

- [ ] Run `vendor/bin/pint --dirty --format agent`.
- [ ] Run `php artisan view:cache`.
- [ ] Run focused scan and auth/navbar tests.
- [ ] Run `npm run build`.
- [ ] Run `php artisan test --compact` and confirm zero failures.
