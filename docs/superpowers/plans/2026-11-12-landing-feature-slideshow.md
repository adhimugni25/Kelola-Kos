# Landing Feature Slideshow Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Replace the five simultaneously visible landing demos with one accessible auto-advancing feature slide at a time, and improve contrast in both themes with a neutral charcoal dark palette.

**Architecture:** Keep the five Blade-rendered demo articles and their existing interaction modules, wrapping each as an accessible slide controlled by a small carousel controller in `landing-demo.js`. CSS handles neutral semantic theme tokens, slide visibility/transition and focus states; reduced-motion disables both transition and autoplay.

**Tech Stack:** Laravel Blade, Tailwind CSS v4, vanilla JavaScript, PHPUnit feature tests.

**Spec:** `docs/superpowers/specs/2026-11-12-landing-feature-slideshow-design.md`

## Global Constraints

- Tanpa dependensi JavaScript atau chart baru; tetap menggunakan Blade, CSS, dan JS vanilla yang ada.
- Tidak mengubah bagian kos, paket, FAQ, kontak, footer, atau URL anchor.
- Konten demo tetap data contoh, bukan data atau testimoni nyata.
- Auto-geser berhenti saat slideshow menerima fokus/interaksi dan tidak berjalan bila `prefers-reduced-motion` aktif.
- Navigasi slide tersedia dengan tombol sebelumnya/berikutnya dan indikator bernama aksesibel; status aktif tidak hanya dibedakan lewat warna.
- Dark mode netral hitam/arang, tanpa cast hijau; tingkat kontras status dan teks ditingkatkan di kedua tema.

## Review Focus

1. **JavaScript mati / script gagal** — slide pertama dan kontrol demo awal tetap tampil; tidak semua fitur tersembunyi. Test server-rendered memastikan slide pertama tidak memakai `hidden`.
2. **Pengguna fokus atau memakai kontrol slide** — autoplay berhenti permanen pada sesi halaman sehingga fokus/konten tidak berpindah sendiri. Test runtime memeriksa timer berhenti saat focus dan manual nav.
3. **Reduced-motion aktif sejak load atau berubah saat halaman terbuka** — autoplay dan transisi tidak berjalan. Test runtime mengemulasi preferensi media.
4. **Viewport 320–390 px dan 12 bulan grafik aktif** — isi slide tetap bisa dibaca dan tidak terpotong; test browser ukur lebar halaman dan isi chart.
5. **Mode gelap / teks status** — latar netral, teks dan status memenuhi kontras minimum; verifikasi token terpilih dengan cek rasio warna dan visual browser.

---

### Task 1: Satu-slide markup dan navigasi aksesibel

**Files:**
- Modify: `resources/views/public/home.blade.php`
- Modify: `tests/Feature/LandingPageTest.php`

**Interfaces:**
- Produces: `[data-feature-carousel]`, lima `[data-feature-slide]`, tombol `[data-feature-prev]`, `[data-feature-next]`, dan lima tombol `[data-feature-dot]` dengan indeks `data-feature-index="0"`–`"4"`.
- Slide pertama dirender aktif tanpa atribut `hidden`; empat slide lainnya dirender `hidden`, menjaga no-JS tampilan pertama.
- Tiap artikel demo yang sudah ada tetap memiliki hook interaksi aslinya (`data-chart-*`, `data-room-*`, dan seterusnya).

- [ ] **Step 1: Tulis tes fitur yang gagal**

Tambahkan `test_feature_section_renders_accessible_single_slide_carousel()` yang memastikan ada satu carousel, lima slide, satu slide awal tanpa `hidden`, empat lainnya dengan `hidden`, tombol prev/next bernama aksesibel, lima indikator bernama aksesibel, dan setiap lima demo hook tetap berada di dalam slide.

- [ ] **Step 2: Jalankan tes untuk memastikan gagal**

Run: `php artisan test --filter=test_feature_section_renders_accessible_single_slide_carousel`
Expected: FAIL karena markup carousel belum tersedia.

- [ ] **Step 3: Implementasikan markup carousel di Blade**

Bungkus tiap artikel demo menjadi slide dengan label judul (`aria-label`) dan status awal yang ditentukan di atas. Tambahkan kontrol prev/next dan indikator dengan `aria-current`/`aria-pressed`; kontrol memakai `<button>` min-height 44px dan memiliki teks aksesibel atau `aria-label`.

- [ ] **Step 4: Jalankan tes target**

Run: `php artisan test --filter=test_feature_section_renders_accessible_single_slide_carousel`
Expected: PASS.

- [ ] **Step 5: Commit**

```bash
git add resources/views/public/home.blade.php tests/Feature/LandingPageTest.php
git commit -m "feat(landing): ubah demo fitur menjadi carousel satu slide"
```

### Task 2: Perilaku carousel, autoplay aman, dan transisi

**Files:**
- Modify: `resources/js/landing-demo.js`
- Modify: `resources/css/app.css`
- Modify: `tests/Feature/LandingPageTest.php` bila perlu untuk memastikan hook JS dirender

**Interfaces:**
- Consumes: hook markup Task 1.
- Produces: `initFeatureCarousel()` internal; hanya satu slide terlihat dan indikator aktif selalu selaras.
- Interval autoplay: 6000 ms, loop dari slide terakhir ke pertama.
- Fokus atau interaksi pointer/keyboard di area carousel serta pilihan prev/next/dot menghentikan autoplay permanen sampai halaman dimuat ulang.
- Jika reduced-motion aktif saat inisialisasi, autoplay tidak dibuat; perubahan preferensi menjadi reduce juga menghentikannya.

- [ ] **Step 1: Tulis tes browser/runtime yang gagal**

Tambahkan/verifikasi melalui CDP script `C:\Users\Adhi\AppData\Local\Temp\opencode\cdp-carousel.mjs`:
- initial state: 1 visible slide, dot 0 aktif;
- `next` dan dot 3 menampilkan slide yang dipilih dan memperbarui status;
- fake-timer/runtime wait memverifikasi autoplay berganti setelah 6000 ms dan loop;
- fokus/interaksi menahan slide tetap stabil setelah lebih dari 6000 ms;
- reduced-motion sejak load dan saat runtime mengubah ke reduce menonaktifkan autoplay;
- slide tersembunyi tidak memiliki kontrol yang bisa masuk tab order (native `hidden` memastikan ini).

Run browser verifier against baseline before implementation.
Expected: FAIL karena controller dan atribut carousel belum tersedia.

- [ ] **Step 2: Implementasikan `initFeatureCarousel()`**

Fungsi membaca slides/dots/kontrol; `show(index)` menormalisasi indeks modulo jumlah slide, memperbarui hidden/aria status, dan memindahkan detail aktif secara konsisten. Pasang interval 6000 ms dan listener penghenti permanen pada `focusin`, `pointerenter`, dan navigasi manual. Jangan memindahkan fokus saat autoplay.

- [ ] **Step 3: Tambahkan transisi CSS yang menghormati reduced motion**

Gunakan transisi halus pada konten slide hanya untuk perubahan manual/otomatis; aturan `@media (prefers-reduced-motion: reduce)` menghapus transisi. Slide yang hidden tetap `display:none!important` melalui guard global.

- [ ] **Step 4: Jalankan browser verifier**

Run: `node C:\Users\Adhi\AppData\Local\Temp\opencode\cdp-carousel.mjs`
Expected: seluruh kasus initial/next/dot/loop/stop/reduced-motion lulus.

- [ ] **Step 5: Commit**

```bash
git add resources/js/landing-demo.js resources/css/app.css
git commit -m "feat(landing): tambahkan navigasi dan autoplay slideshow"
```

### Task 3: Tema gelap netral dan perbaikan kontras

**Files:**
- Modify: `resources/css/app.css`
- Modify: `resources/views/public/home.blade.php`
- Modify: `tests/Feature/LandingPageTest.php`

**Interfaces:**
- Consumes: lima slide dan state aria Task 1–2.
- Produces: dark palette hitam/arang netral; tokens semantic untuk background, panel, line, text, muted, faint, accent, status-paid, status-waiting, status-empty, dan unpaid-chart.
- Teks normal mencapai rasio minimal 4.5:1 terhadap panel; elemen grafis/status penting minimal 3:1 terhadap panel dan satu sama lain.

- [ ] **Step 1: Tambahkan tes server-side untuk kebutuhan aksesibilitas warna**

Tambahkan assertion bahwa status kamar memiliki label teks/accessible name, legenda memakai label tekstual, dan chart legend menyebut kedua segmen. Tes ini harus gagal untuk chip yang hanya mengandalkan warna.

- [ ] **Step 2: Jalankan tes untuk memastikan gagal**

Run: `php artisan test --filter=test_feature_statuses_have_text_labels_and_legends`
Expected: FAIL pada markup status/legenda.

- [ ] **Step 3: Atur palette netral dan status eksplisit**

Pilih warna dark `--bg` arang netral sekitar `#101114`, panel `#1b1c20`, teks mendekati putih, teks muted minimal 4.5:1. Ubah accent di dark agar tetap aksen lime yang terukur namun bukan wash latar; pisahkan status Lunas/Menunggu/Kosong dan unpaid chart agar tiap kategori punya teks/outline/pattern, bukan rona hampir sama. Light mode pertahankan latar terang, tetapi tingkatkan muted/faint dan unpaid chart agar memenuhi rasio yang sama. Tambahkan legenda kamar berlabel status dan pertahankan chart legend tekstual.

- [ ] **Step 4: Verifikasi kontras secara deterministik**

Jalankan skrip Node satu-kali yang membaca nilai token yang diputuskan, menghitung WCAG relative luminance/contrast untuk pasangan text-panel, muted-panel, faint-panel, paid-panel, unpaid-panel, paid-unpaid, status-panel, dan status satu sama lain.
Expected: teks normal ≥4.5:1; komponen grafis/status ≥3:1; dark background/panel neutral (R/G/B channel delta tidak menunjukkan bias hijau).

- [ ] **Step 5: Jalankan feature test dan build**

Run: `php artisan test --filter=LandingPageTest` dan `npm run build`
Expected: semua LandingPageTest PASS dan Vite build sukses.

- [ ] **Step 6: Commit**

```bash
git add resources/css/app.css resources/views/public/home.blade.php tests/Feature/LandingPageTest.php
git commit -m "fix(landing): tingkatkan kontras pada tema terang dan gelap"
```

### Task 4: Verifikasi responsif dan semua regresi

**Files:**
- Modify: `tests/Feature/LandingPageTest.php` bila temuan verifikasi mengharuskan
- Verify: `resources/views/public/home.blade.php`, `resources/js/landing-demo.js`, `resources/css/app.css`

- [ ] **Step 1: Jalankan suite penuh dan build**

Run: `php artisan test` dan `npm run build`
Expected: suite penuh lulus dan build sukses.

- [ ] **Step 2: Uji browser 320/360/390/1440 px**

Ambil ukuran halaman serta screenshot light/dark; aktifkan 12 bulan pada chart di slide grafik. Pastikan body tidak overflow, chart terbaca/tergulir secara internal bila perlu, tidak ada slide yang saling menumpuk, dan dark mode tidak bernuansa hijau.

- [ ] **Step 3: Periksa jalur keyboard dan reduced motion**

Tab melalui kontrol carousel, pastikan fokus menghentikan autoplay dan tidak berpindah sendiri. Ulangi dengan reduced-motion `reduce`; pastikan autoplay/transisi mati.

- [ ] **Step 4: Commit perbaikan verifikasi (bila ada)**

Setiap perbaikan harus punya bukti tes yang gagal sebelum perubahan dan lulus sesudahnya; commit terpisah dengan pesan yang menjelaskan koreksi.

## Self-Review

- Coverage: lima demo tetap ada dan dipindahkan menjadi carousel; autoplay, kontrol, penghentian saat fokus/interaksi, reduced motion, label aksesibel, palet tema, rasio kontras, mobile, dan keseluruhan suite punya langkah verifikasi.
- Kesesuaian antartugas: Task 1 menentukan hook DOM; Task 2 mengonsumsi hook yang sama dan menambahkan controller; Task 3 mengubah token/presentasi tanpa mengganti kontrak JS; Task 4 memverifikasi keluaran lintas perangkat.
- Prosedur browser CDP adalah alat verifikasi sementara di direktori Temp yang sudah dipakai sesi sebelumnya; tidak menambah dependensi repo.
