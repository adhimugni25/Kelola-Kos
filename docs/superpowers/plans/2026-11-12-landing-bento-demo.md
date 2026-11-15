# Landing Bento Demo Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Ganti enam kartu fitur bertekstur teks dengan lima ubin demo yang bisa dicoba, dan ubah bagian paket menjadi perbandingan total/per bulan dengan penghematan eksplisit.

**Architecture:** Markup server-rendered di `home.blade.php`; satu modul JS vanilla (`landing-demo.js`) menangani semua interaksi lewat atribut `data-*`. Tidak ada pustaka grafik baru. Batang grafik adalah elemen `<button>` + CSS (bukan SVG) agar fokus keyboard dan `aria-label` bekerja tanpa lapisan tambahan; ini penyimpangan teknis kecil dari spec yang disetujui dan disengaja.

**Tech Stack:** Laravel 13 Blade, Tailwind v4, JS vanilla (ESM), PHPUnit, Vite.

**Spec:** `docs/superpowers/specs/2026-11-12-landing-bento-demo-design.md`

## Global Constraints

- Tanpa dependensi JS baru; tanpa Chart.js/D3/GSAP.
- Semua demo memakai data contoh dan menampilkan teks "Contoh data".
- Warna hanya lewat token CSS (`var(--accent-9)`, `var(--line)`, `var(--text-muted)`, dst.) agar mode terang/gelap tetap bekerja.
- Target sentuh minimal 44×44 px; semua kontrol adalah `<button>` asli dengan label teks.
- Animasi hanya dipicu interaksi; `prefers-reduced-motion: reduce` menampilkan keadaan akhir tanpa transisi.
- Jangan ubah bagian kos, FAQ, kontak, footer, atau anchor `#kos #fitur #paket #faq #kontak`.
- Jangan commit ke `main`; tetap di `feat/landing-profesional`.
- Harga per bulan dibulatkan ke ribuan: Rp150.000 / Rp133.000 / Rp117.000.
- Penghematan dihitung dari harga 3 bulan berulang: Rp100.000 (6 bln), Rp400.000 (12 bln).

## Review Focus

1. **Tanpa JavaScript** — harga total, detail bulan November, dan semua keadaan awal demo harus tetap masuk akal dan terbaca.
2. **Lebar 320–390 px** — 12 batang grafik dan grid bento tidak boleh memicu scroll horizontal; label bulan tetap terbaca.
3. **Mode gelap** — batang "Belum", chip kamar, dan teks detail tetap kontras dan terbaca.
4. **Keyboard** — setiap tombol demo dapat difokuskan, `aria-pressed` berubah, dan rincian teks ikut berubah tanpa fokus terperangkap.
5. **`prefers-reduced-motion`** — impor langsung menampilkan hasil; tidak ada transisi yang tertinggal.

---

### Task 1: Bagian paket (harga per bulan, hemat, strip "termasuk")

**Files:**
- Modify: `config/kelola.php:55-59`
- Modify: `resources/views/public/home.blade.php` (bagian `{{-- Paket --}}`, baris 245-276)
- Modify: `tests/Feature/LandingPageTest.php`

**Interfaces:**
- Produces: atribut `data-pricing-mode="total|monthly"`, `data-plan-amount`, `data-plan-period`, `data-plan-sub`, `data-plan-savings`. Task 3 memakai atribut ini untuk perilaku sakelar.

- [ ] **Step 1: Tulis tes yang gagal**

Tambahkan ke `tests/Feature/LandingPageTest.php`:

```php
public function test_plans_show_monthly_price_savings_and_included_items(): void
{
    $this->get('/')
        ->assertOk()
        ->assertSee('data-pricing-mode="total"', false)
        ->assertSee('data-pricing-mode="monthly"', false)
        ->assertSee('data-plan-amount', false)
        ->assertSee('data-plan-sub', false)
        ->assertSee('Rp150.000', false)
        ->assertSee('Rp133.000', false)
        ->assertSee('Rp117.000', false)
        ->assertSee('Hemat Rp100.000')
        ->assertSee('Hemat Rp400.000')
        ->assertSee('Semua paket termasuk')
        ->assertSee('Total');
}
```

- [ ] **Step 2: Jalankan tes, pastikan gagal**

Run: `php artisan test --filter=test_plans_show_monthly_price_savings_and_included_items`
Expected: FAIL karena `data-pricing-mode` belum ada.

- [ ] **Step 3: Pendekkan catatan paket**

Di `config/kelola.php`, ganti `note` menjadi (hanya dipakai halaman awal dan ringkasan pesanan):

```php
['months' => 3, 'label' => '3 bulan', 'price' => 450000, 'note' => 'Coba dulu, tanpa komitmen panjang.'],
['months' => 6, 'label' => '6 bulan', 'price' => 800000, 'note' => 'Untuk penagihan yang sudah rutin.'],
['months' => 12, 'label' => '12 bulan', 'price' => 1400000, 'note' => 'Operasional setahun, paling hemat.'],
```

- [ ] **Step 4: Hitung nilai di Blade dan render sakelar**

Di blok `@php` atas `home.blade.php`, tambahkan:

```php
$baseMonthly = $plans[0]['price'] / $plans[0]['months'];
```

Di dalam `@foreach ($plans as $plan)`, tambahkan:

```php
$monthly = (int) round($plan['price'] / $plan['months'], -3);
$savings = (int) ($baseMonthly * $plan['months'] - $plan['price']);
```

Sebelum grid kartu, render sakelar:

```blade
<div class="mt-6 inline-flex rounded-xl border border-[var(--line)] bg-[var(--panel)] p-1" role="group" aria-label="Tampilan harga">
    <button type="button" data-pricing-mode="total" aria-pressed="true" class="min-h-11 rounded-lg px-4 text-sm font-semibold">Total</button>
    <button type="button" data-pricing-mode="monthly" aria-pressed="false" class="min-h-11 rounded-lg px-4 text-sm font-semibold">Per bulan</button>
</div>
```

Ganti blok harga di kartu:

```blade
<p class="mt-3 flex items-baseline gap-1 font-mono text-3xl font-medium tracking-tight">
    <span data-plan-amount data-total="Rp{{ number_format($plan['price'], 0, ',', '.') }}" data-monthly="Rp{{ number_format($monthly, 0, ',', '.') }}">Rp{{ number_format($plan['price'], 0, ',', '.') }}</span>
    <span data-plan-period class="hidden text-sm font-normal text-[var(--text-muted)]">/bulan</span>
</p>
<p data-plan-sub data-total="≈ Rp{{ number_format($monthly, 0, ',', '.') }}/bulan" data-monthly="Total Rp{{ number_format($plan['price'], 0, ',', '.') }}" class="mt-1 text-sm text-[var(--text-muted)]">≈ Rp{{ number_format($monthly, 0, ',', '.') }}/bulan</p>

@if ($savings > 0)
    <p class="mt-3 inline-flex w-fit items-center gap-1.5 rounded-full bg-[var(--accent-9)] px-2.5 py-1 text-[11px] font-semibold text-[var(--accent-contrast)]">
        Hemat Rp{{ number_format($savings, 0, ',', '.') }}
        <span class="font-normal opacity-80">vs 3 bulan berulang</span>
    </p>
@endif
```

Pertahankan catatan paket (`{{ $plan['note'] }}`) satu baris di bawahnya, dan pertahankan tombol pesan.

- [ ] **Step 5: Tambah strip "Semua paket termasuk"**

Setelah grid kartu dan sebelum `<ol>` alur empat langkah:

```blade
<div class="mt-6 rounded-2xl border border-[var(--line)] bg-[var(--panel)] p-5">
    <p class="text-sm font-semibold">Semua paket termasuk</p>
    <ul class="mt-4 grid grid-cols-1 gap-3 text-sm text-[var(--text-muted)] sm:grid-cols-2 lg:grid-cols-5">
        @foreach (['Seluruh fitur', 'Satu kos per langganan', 'Tagihan otomatis', 'Bukti bayar + QR', 'Impor data'] as $item)
            <li class="flex items-center gap-2">
                <svg class="h-4 w-4 shrink-0 text-[var(--accent-11)]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m20 6-11 11-5-5"/></svg>
                {{ $item }}
            </li>
        @endforeach
    </ul>
</div>
```

- [ ] **Step 6: Jalankan tes**

Run: `php artisan test --filter=LandingPageTest`
Expected: semua tes lulus (termasuk `Rp133.000` dan `Rp117.000`).

- [ ] **Step 7: Commit**

```powershell
git add config/kelola.php resources/views/public/home.blade.php tests/Feature/LandingPageTest.php
git commit -m "feat(landing): bandingkan paket per bulan dan tampilkan penghematan"
```

---

### Task 2: Bagian fitur menjadi lima ubin bento

**Files:**
- Modify: `resources/views/public/home.blade.php` (bagian `{{-- Fitur --}}`, baris 220-243; paragraf hero baris 44-46)
- Modify: `tests/Feature/LandingPageTest.php`

**Interfaces:**
- Produces: `data-bento-tile` (5 buah), `data-chart`, `data-chart-range="6|12"`, `data-chart-bar`, `data-chart-older`, `data-chart-detail`, `data-room-chip`, `data-room-detail`, `data-bill-add`, `data-bill-new`, `data-receipt-verify`, `data-receipt-reset`, `data-receipt-stamp`, `data-import-run`, `data-import-progress`, `data-import-result`. Task 3 memakai semuanya.

- [ ] **Step 1: Tulis tes yang gagal**

```php
public function test_feature_section_is_a_bento_of_five_live_demos(): void
{
    $response = $this->get('/');
    $html = $response->getContent();

    $response->assertOk()
        ->assertSee('Enam pekerjaan, satu layar')
        ->assertSee('data-chart', false)
        ->assertSee('data-chart-range="6"', false)
        ->assertSee('data-chart-range="12"', false)
        ->assertSee('data-chart-detail', false)
        ->assertSee('data-room-chip', false)
        ->assertSee('data-room-detail', false)
        ->assertSee('data-bill-add', false)
        ->assertSee('data-receipt-verify', false)
        ->assertSee('data-import-run', false)
        ->assertSee('Contoh data');

    $this->assertSame(5, substr_count($html, 'data-bento-tile'));
    $this->assertSame(12, substr_count($html, 'data-chart-bar'));
    $this->assertSame(6, substr_count($html, 'data-chart-older'));
}
```

Di `test_homepage_shows_owner_contact_services_plans_faq_and_footer`, ganti `->assertSee('Jasa untuk pemilik kos')` menjadi `->assertSee('Enam pekerjaan, satu layar')`.

- [ ] **Step 2: Jalankan tes, pastikan gagal**

Run: `php artisan test --filter=test_feature_section_is_a_bento_of_five_live_demos`
Expected: FAIL karena `Enam pekerjaan, satu layar` belum ada.

- [ ] **Step 3: Siapkan data contoh di blok `@php`**

```php
$chartMonths = [
    ['short' => 'Des', 'name' => 'Desember', 'paid' => 9.2, 'unpaid' => 2.2],
    ['short' => 'Jan', 'name' => 'Januari', 'paid' => 8.8, 'unpaid' => 3.0],
    ['short' => 'Feb', 'name' => 'Februari', 'paid' => 9.4, 'unpaid' => 2.4],
    ['short' => 'Mar', 'name' => 'Maret', 'paid' => 10.0, 'unpaid' => 2.0],
    ['short' => 'Apr', 'name' => 'April', 'paid' => 9.8, 'unpaid' => 2.2],
    ['short' => 'Mei', 'name' => 'Mei', 'paid' => 10.4, 'unpaid' => 1.6],
    ['short' => 'Jun', 'name' => 'Juni', 'paid' => 9.6, 'unpaid' => 2.4],
    ['short' => 'Jul', 'name' => 'Juli', 'paid' => 10.2, 'unpaid' => 1.8],
    ['short' => 'Ags', 'name' => 'Agustus', 'paid' => 11.0, 'unpaid' => 1.5],
    ['short' => 'Sep', 'name' => 'September', 'paid' => 10.8, 'unpaid' => 2.1],
    ['short' => 'Okt', 'name' => 'Oktober', 'paid' => 11.6, 'unpaid' => 1.2],
    ['short' => 'Nov', 'name' => 'November', 'paid' => 12.4, 'unpaid' => 1.8],
];

$sampleRooms = [
    ['code' => 'A-01', 'name' => 'Andi', 'status' => 'Lunas'],
    ['code' => 'A-02', 'name' => 'Budi', 'status' => 'Lunas'],
    ['code' => 'A-03', 'name' => 'Andi', 'status' => 'Lunas'],
    ['code' => 'A-04', 'name' => 'Kosong', 'status' => 'Kosong'],
    ['code' => 'A-05', 'name' => 'Rina', 'status' => 'Menunggu'],
    ['code' => 'A-06', 'name' => 'Dewi', 'status' => 'Lunas'],
    ['code' => 'B-01', 'name' => 'Sari', 'status' => 'Menunggu'],
    ['code' => 'B-02', 'name' => 'Kosong', 'status' => 'Kosong'],
    ['code' => 'B-03', 'name' => 'Joko', 'status' => 'Lunas'],
    ['code' => 'B-04', 'name' => 'Tari', 'status' => 'Lunas'],
    ['code' => 'B-05', 'name' => 'Kosong', 'status' => 'Kosong'],
    ['code' => 'B-06', 'name' => 'Nia', 'status' => 'Menunggu'],
];
```

- [ ] **Step 4: Ganti judul dan isi bagian fitur**

Ganti pembuka bagian menjadi:

```blade
<p class="text-xs font-semibold uppercase tracking-[0.18em] text-[var(--accent-11)]">Yang bisa dilakukan</p>
<h2 class="mt-3 text-2xl font-semibold tracking-tight sm:text-3xl">Enam pekerjaan, satu layar</h2>
<p class="mt-3 text-[15px] leading-relaxed text-[var(--text-muted)]">Coba contohnya langsung. Semua data di bawah hanya contoh.</p>
```

Grid: `class="mt-8 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-6"`.

Setiap ubin memakai `<article data-bento-tile="...">` dengan kelas dasar
`relative flex flex-col rounded-2xl border border-[var(--line)] bg-[var(--panel)] p-5`.
Posisi: laporan `sm:col-span-2 lg:col-span-4 lg:row-span-2`; kamar `lg:col-span-2`;
tagihan `lg:col-span-2`; bukti `lg:col-span-3`; impor `lg:col-span-3`.

**Ubin laporan** — header berisi `<h3>Laporan</h3>`, teks kecil "Contoh data", dan
grup tombol `data-chart-range` ("6 bulan" `aria-pressed="true"`, "12 bulan").
Grafik:

```blade
<div data-chart class="mt-5 flex h-48 items-end gap-1 sm:gap-2" role="group" aria-label="Contoh grafik tagihan lunas dan belum">
    @foreach ($chartMonths as $month)
        <button type="button"
            data-chart-bar
            data-chart-older="{{ $loop->index < 6 ? 'true' : 'false' }}"
            data-month="{{ $month['name'] }}"
            data-paid="Rp{{ number_format($month['paid'], 1, ',', '.') }} jt"
            data-unpaid="Rp{{ number_format($month['unpaid'], 1, ',', '.') }} jt"
            aria-label="{{ $month['name'] }}: lunas Rp{{ number_format($month['paid'], 1, ',', '.') }} juta, belum Rp{{ number_format($month['unpaid'], 1, ',', '.') }} juta"
            @if ($loop->index < 6) hidden @endif
            class="flex h-full flex-1 cursor-pointer flex-col rounded-md focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--accent-9)]">
            <span class="flex flex-1 flex-col justify-end gap-px">
                <span class="w-full rounded-t bg-[var(--accent-9)]" style="height: {{ $month['paid'] / 15 * 100 }}%"></span>
                <span class="w-full rounded-b bg-[var(--accent-3)]" style="height: {{ $month['unpaid'] / 15 * 100 }}%"></span>
            </span>
            <span class="mt-1 text-center text-[10px] text-[var(--text-faint)]">{{ $month['short'] }}</span>
        </button>
    @endforeach
</div>
<p data-chart-detail class="mt-4 text-sm font-medium" aria-live="polite">November · lunas Rp12,4 jt · belum Rp1,8 jt</p>
<p class="mt-1 text-xs text-[var(--text-faint)]">Lunas <span class="inline-block h-2 w-2 rounded-sm bg-[var(--accent-9)]"></span> · Belum <span class="inline-block h-2 w-2 rounded-sm bg-[var(--accent-3)]"></span></p>
```

**Ubin kamar** — judul + "Contoh data", grid `grid-cols-4 gap-1.5` berisi 12
`<button data-room-chip data-room="A-01" data-name="Andi" data-status="Lunas">A-01</button>`.
Kelas tombol: `min-h-11 rounded-lg border border-[var(--line)] text-xs font-semibold`.
Status memberi kelas berbeda: Lunas `bg-[var(--accent-9)] text-[var(--accent-contrast)]`,
Menunggu `bg-[var(--panel-hover)] text-[var(--text-muted)]`, Kosong `border-dashed text-[var(--text-faint)]`.
Lalu `<p data-room-detail class="mt-3 text-xs text-[var(--text-muted)]">A-03 · Andi · Lunas</p>`.

**Ubin tagihan** — tiga baris `<li>` (A-03 Lunas, B-01 Menunggu), satu baris
`<li data-bill-new hidden>` (A-05 · Rina · Baru), lalu tombol
`<button data-bill-add class="mt-3 min-h-11 ...">Buat tagihan bulan ini</button>`.

**Ubin bukti bayar** — kartu kecil berisi nominal "Rp1.200.000", SVG QR dekoratif
9×9 (`aria-hidden="true"`, beberapa `<rect>` membentuk pola), teks status
`<p data-receipt-stamp hidden>Terverifikasi · QR-8F2A</p>`, dan dua tombol:
`data-receipt-verify` ("Verifikasi") serta `data-receipt-reset hidden` ("Ulangi").

**Ubin impor** — kotak garis putus-putus berisi "data-kos.xlsx", bilah
`<div class="h-1.5 rounded-full bg-[var(--line)]"><div data-import-progress class="h-full w-0 rounded-full bg-[var(--accent-9)]"></div></div>`,
teks `<p data-import-result hidden>42 kamar · 38 penghuni siap diimpor</p>`, dan
tombol `data-import-run` ("Coba impor").

- [ ] **Step 5: Pangkas paragraf hero**

Ganti paragraf hero (baris 44-46) menjadi satu kalimat:
`Catat kamar, penghuni, tagihan, dan pembayaran dalam satu tempat — tagihan berjalan sendiri.`

- [ ] **Step 6: Jalankan tes**

Run: `php artisan test --filter=LandingPageTest`
Expected: lulus. `substr_count` tepat 5 dan 12.

- [ ] **Step 7: Commit**

```powershell
git add resources/views/public/home.blade.php tests/Feature/LandingPageTest.php
git commit -m "feat(landing): ganti kartu fitur dengan lima ubin demo"
```

---

### Task 3: Modul interaksi `landing-demo.js`

**Files:**
- Create: `resources/js/landing-demo.js`
- Modify: `resources/js/app.js`
- Modify: `resources/css/app.css`

**Interfaces:**
- Consumes: semua atribut `data-*` dari Task 1 dan Task 2.
- Produces: `initLandingDemo()` (dipanggil di akhir modul), tanpa ekspor lain.

- [ ] **Step 1: Tambah aturan CSS penunjang**

Di `resources/css/app.css`:

```css
[hidden] {
    display: none !important;
}

[data-pricing-mode][aria-pressed='true'],
[data-chart-range][aria-pressed='true'] {
    background: var(--accent-9);
    color: var(--accent-contrast);
}

[data-chart-bar] span:first-child span,
[data-import-progress] {
    transition: height 240ms ease, width 700ms ease;
}

@media (prefers-reduced-motion: reduce) {
    [data-chart-bar] span:first-child span,
    [data-import-progress] {
        transition: none;
    }
}
```

- [ ] **Step 2: Tulis modul**

`resources/js/landing-demo.js` berisi satu fungsi `initLandingDemo()` dengan pola
guard: setiap blok diawali `if (!el) return;`. Isi:

1. **Sakelar harga** — untuk setiap `[data-pricing-mode]`, saat diklik:
   - `aria-pressed` = `String(button.dataset.pricingMode === mode)`
   - `[data-plan-amount]`: `textContent = el.dataset[mode]`
   - `[data-plan-sub]`: `textContent = el.dataset[mode]`
   - `[data-plan-period]`: `hidden = mode !== 'monthly'`
2. **Rentang grafik** — tombol `[data-chart-range]`:
   - `range = Number(button.dataset.chartRange)`
   - `document.querySelectorAll('[data-chart-older="true"]')` → `hidden = range === 6`
   - perbarui `aria-pressed` semua tombol rentang.
3. **Rincian batang** — `[data-chart-bar]` mendengarkan `click` dan `focus`:
   `detail.textContent = `${bar.dataset.month} · lunas ${bar.dataset.paid} · belum ${bar.dataset.unpaid}``.
4. **Rincian kamar** — `[data-room-chip]` pada `click`/`focus`: isi
   `[data-room-detail]` dengan `${room} · ${name} · ${status}`, set `aria-pressed`
   hanya pada chip terpilih.
5. **Tagihan** — `[data-bill-add]` klik: hapus `hidden` dari `[data-bill-new]`,
   `disabled = true`, `textContent = 'Sudah dibuat'`.
6. **Bukti bayar** — verifikasi: `stamp.hidden = false`, tombol verify `hidden = true`,
   tombol reset `hidden = false`. Reset mengembalikan kebalikannya.
7. **Impor** — klik: `run.disabled = true`; tambahkan kelas `w-full` dan hapus `w-0`
   pada `[data-import-progress]`; setelah 900 ms (atau langsung bila
   `matchMedia('(prefers-reduced-motion: reduce)').matches`) tampilkan
   `[data-import-result]` dan ubah teks tombol menjadi `Selesai`.

Di `resources/js/app.js`, tambahkan di baris pertama:
`import './landing-demo';`

- [ ] **Step 3: Build**

Run: `npm run build`
Expected: sukses, hanya warning `fontaine` yang sudah ada.

- [ ] **Step 4: Verifikasi perilaku di browser (tanpa meng-commit skrip)**

Jalankan `php artisan serve --port=8000`, lalu skrip CDP sementara di
`%TEMP%\opencode` yang:

- klik `[data-pricing-mode="monthly"]` → teks `[data-plan-amount]` pertama = `Rp150.000`
- klik `[data-chart-range="12"]` → jumlah `[data-chart-bar]:not([hidden])` = 12
- klik batang Juli → `[data-chart-detail]` memuat "Juli"
- klik chip `B-05` → `[data-room-detail]` memuat "Kosong"
- klik `[data-bill-add]` → `[data-bill-new]` terlihat dan tombol nonaktif
- klik `[data-receipt-verify]` → `[data-receipt-stamp]` terlihat
- klik `[data-import-run]`, tunggu 1,2 dtk → `[data-import-result]` terlihat
- ulangi impor dengan `Emulation.setEmulatedMedia` `prefers-reduced-motion: reduce`
  → hasil langsung terlihat

Expected: semua delapan pemeriksaan benar.

- [ ] **Step 5: Commit**

```powershell
git add resources/js/landing-demo.js resources/js/app.js resources/css/app.css
git commit -m "feat(landing): buat demo interaktif untuk grafik, kamar, tagihan, dan impor"
```

---

### Task 4: Polesan visual, mobile, dan verifikasi akhir

**Files:**
- Modify: `resources/css/app.css` (bila perlu)
- Modify: `resources/views/public/home.blade.php` (bila perlu)
- Modify: `docs/superpowers/specs/2026-11-12-landing-bento-demo-design.md` (catatan penyimpangan)

**Interfaces:** tidak ada yang baru.

- [ ] **Step 1: Ukur mobile 390 px dan 320 px**

Dengan `cdp-shot.mjs` yang sudah ada, ambil `viewport`, `scrollWidth`, `bodyWidth`
dan daftar elemen `right > viewport`. Expected: `scrollWidth` = `viewport`, tanpa
pelanggar selain `.landing-glow` dekoratif.

- [ ] **Step 2: Periksa mode gelap**

Ambil tangkapan layar 1440 px mode gelap dan terang; pastikan batang "Belum",
chip kamar, stempel, dan teks rincian terbaca. Perbaiki kontras dengan token yang
sudah ada bila perlu.

- [ ] **Step 3: Periksa keyboard**

Lewat CDP, tekan Tab dari awal halaman; pastikan setiap tombol demo menerima fokus
terlihat dan `Enter` mengubah rincian. Tidak ada `outline: none` tanpa pengganti.

- [ ] **Step 4: Jalankan suite penuh dan build**

```powershell
php artisan test
npm run build
```

Expected: semua tes lulus (jumlah assertions naik dari 687), build sukses.

- [ ] **Step 5: Catat penyimpangan di spec**

Tambahkan satu paragraf di bagian Teknis spec: batang grafik memakai `<button>` + CSS,
bukan SVG, agar fokus keyboard dan `aria-label` native.

- [ ] **Step 6: Commit**

```powershell
git add resources/css/app.css resources/views/public/home.blade.php docs/superpowers/specs/2026-11-12-landing-bento-demo-design.md
git commit -m "polish(landing): rapikan demo bento di mobile dan mode gelap"
```

---

## Self-Review

- **Cakupan spec:** lima ubin (Task 2), grafik interaktif + rincian (Task 2/3),
  kamar/tagihan/bukti/impor (Task 2/3), paket total/per bulan + hemat + strip
  termasuk (Task 1/3), pemangkasan teks (Task 2), aksesibilitas & reduced motion
  (Task 3/4), tes (Task 1/2), verifikasi (Task 4). Lengkap.
- **Langkah:** setiap langkah punya perintah dan hasil yang bisa diperiksa; tidak ada
  "handle edge cases".
- **Konsistensi nama:** `data-pricing-mode`, `data-plan-amount`, `data-chart-range`,
  `data-chart-older`, `data-bill-new`, `data-receipt-stamp`, `data-import-result`
  sama di Task 1, 2, dan 3.
- **Review Focus:** no-JS (keadaan awal server-rendered, diuji Task 1/2), 320–390 px
  (Task 4), mode gelap (Task 4), keyboard (Task 3 langkah 4 + Task 4), reduced
  motion (Task 3 langkah 4).
- **Proporsi:** rencana lebih pendek dari kode yang dihasilkan; markup hanya bagian
  yang menentukan.
