# Pilihan Paket Langganan Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Jadikan sorotan paket langganan mengikuti pilihan pengguna, sementara label rekomendasi tetap melekat pada paket 12 bulan.

**Architecture:** Blade merender grup radio dengan pilihan awal 3 bulan, status ARIA, dan tautan pesan yang tetap menunjuk paket masing-masing. JavaScript ringan memindahkan status terpilih pada klik/keyboard; CSS memberi garis, glow, dan tombol aksen hanya pada kartu terpilih. Label rekomendasi tetap independen.

**Tech Stack:** Laravel 13, Blade, Tailwind CSS via Vite, JavaScript ringan, PHPUnit.

**Spec:** `docs/superpowers/specs/2026-11-13-paket-terpilih-design.md`

## Global Constraints

- Tetap di dalam Laravel; tidak menambah framework frontend.
- Label “Paling hemat” hanya menandai paket 12 bulan.
- Pilihan awal adalah paket 3 bulan.
- Tombol “Pesan” tiap paket tetap menuju URL masa paket tersebut.
- Perubahan harga, rekomendasi, dan mode harga total/per bulan di luar cakupan.
- Fokus keyboard harus terlihat; pilihan harus memiliki status ARIA.

## Review Focus

- Pengguna klik paket pertama, kedua, lalu ketiga: sorotan dan `aria-checked` harus berpindah, hanya satu kartu terpilih.
- Pengguna menavigasi dengan panah, Home, End, Enter, atau Space: pilihan mengikuti pola grup radio dan fokus tetap terlihat.
- Pengguna mengklik tautan “Pesan”: tetap menavigasi ke paket yang sesuai, tanpa mengubah aksi menjadi pemilih saja.
- Mode terang/gelap dan reduced motion: sorotan tetap terbaca, animasi dapat dikurangi.
- Paket 12 bulan tidak dipilih: label “Paling hemat” tetap berada di paket itu tanpa sorotan pilihan.

---

### Task 1: Markup, selection behavior, and styling

**Files:**
- Modify: `resources/views/public/home.blade.php`
- Modify: `resources/js/landing-demo.js`
- Modify: `resources/css/app.css`
- Test: `tests/Feature/LandingPageTest.php`

**Interfaces:**
- Blade exposes `[data-plan-options]` as a `radiogroup`; each `[data-plan-card]` contains a separate `[data-plan-option]` button with `role="radio"`, `aria-checked`, and roving `tabindex`, so the Pesan anchor is never nested inside a radio.
- Each card keeps its own `[data-plan-cta]` anchor and `/pesan/{months}` destination.
- JavaScript `initPlanSelect()` owns card activation and selection state; `initPricing()` remains independent.
- CSS `.plan-card.is-selected` owns the selected outline/glow, and `.plan-card.is-selected .plan-cta` owns selected CTA styling.

- [ ] **Step 1: Add/adjust the failing feature test**

In `tests/Feature/LandingPageTest.php`, assert the rendered radiogroup, the first (3-month) card is the sole initial `aria-checked="true"` selection, all three plan destinations remain distinct, and “Paling hemat” remains inside the 12-month card.

- [ ] **Step 2: Run the focused test to verify the expected failure**

Run: `php artisan test --compact tests/Feature/LandingPageTest.php`
Expected: the new markup/selection assertions fail before implementation is complete.

- [ ] **Step 3: Implement the Blade selection markup**

Render all three cards under the named radiogroup. Put a separate full-card radio button behind card content; set the initial 3-month option as selected and keyboard tab stop; keep the recommendation chip conditional only on 12 months. Preserve each CTA’s existing URL.

- [ ] **Step 4: Implement `initPlanSelect()` in `resources/js/landing-demo.js`**

Clicking the card or its separate radio option updates the card’s `is-selected` class, `aria-checked`, and roving `tabindex`. Support Arrow keys with wraparound, Home, End, and Space. The CTA remains a separate anchor and keeps native navigation.

- [ ] **Step 5: Implement selected and unselected card/CTA styles**

In `resources/css/app.css`, make the selected card use the lime border/glow and selected CTA use the lime background with `--accent-contrast`. Unselected cards retain the neutral border and CTA. Keep a visible `:focus-visible` treatment and include plan transitions in the existing reduced-motion media rule.

- [ ] **Step 6: Run focused tests and production build**

Run: `php artisan test --compact tests/Feature/LandingPageTest.php`
Expected: focused feature tests pass.

Run: `npm run build`
Expected: Vite completes successfully and emits the updated CSS/JS assets.

- [ ] **Step 7: Verify interaction and visual behavior in browser**

Verify clicking each of 3/6/12 months moves the selected styling and ARIA state; verify Arrow keys/Home/End; verify CTAs retain their correct `/pesan/{months}` hrefs; check light/dark modes and reduced motion.

- [ ] **Step 8: Run the full test suite**

Run: `php artisan test --compact`
Expected: all tests pass.

- [ ] **Step 9: Commit only the scoped implementation files**

Stage only `resources/views/public/home.blade.php`, `resources/js/landing-demo.js`, `resources/css/app.css`, and `tests/Feature/LandingPageTest.php`; do not include unrelated working-tree changes.

```bash
git add resources/views/public/home.blade.php resources/js/landing-demo.js resources/css/app.css tests/Feature/LandingPageTest.php
git commit -m "feat(landing): make subscription plans selectable"
```
