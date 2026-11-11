# Halaman Pemilik Kos, Kanal Pembayaran, dan Pesanan Langganan — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Menambahkan halaman pemilik kos yang bisa dihubungi dan memesan langganan, kanal pembayaran manual untuk seluruh sistem, serta alur persetujuan super admin sampai aktivasi akun dan langganan per kos.

**Architecture:** Tiga tahap yang masing-masing menghasilkan perangkat lunak yang bisa diuji: (A) beranda dan toggle tema, (B) kanal pembayaran manual, (C) pesanan langganan, persetujuan, aktivasi, dan masa aktif per kos. Data baru disimpan di tabel terpisah; alur pembayaran lama tetap memakai `payments.method` sebagai snapshot label.

**Tech Stack:** Laravel 13.17, PHP ^8.3, Blade, Tailwind 4 lewat Vite, PHPUnit 12, MySQL untuk aplikasi lokal dan SQLite in-memory untuk tes.

**Spec:** `docs/superpowers/specs/2026-11-11-pemilik-kos-dan-pembayaran-design.md`

## Global Constraints

- Bekerja langsung di branch `main`; setiap commit punya pesan deskriptif.
- Jangan menambah dependency Composer/npm baru.
- Tiga peran: `super_admin`, `manager`, `resident`. Super admin hanya membuat akun pengelola; pengelola hanya mengelola kos miliknya; penghuni hanya melihat datanya sendiri.
- Isolasi data selalu lewat `kost_id`; kode kamar tidak boleh diubah formatnya.
- Gaya visual tetap glassmorphism dan palet Radix lime dengan seed `#BBFF00`; mode terang/gelap mengikuti sistem saat pertama dibuka lalu menyimpan pilihan di `localStorage`.
- Pembayaran memakai kanal manual: `bank_transfer`, `virtual_account`, `ewallet`, `qris`. Tidak ada payment gateway, webhook, atau VA/QRIS dinamis.
- Langganan melekat pada **kos**, dimulai saat aktivasi, dan saat habis hanya menampilkan pengingat; akses tidak dikunci.
- Persetujuan pesanan **wajib ditolak** bila email sudah dipakai akun lain; akun lama tidak boleh diubah.
- Semua unggahan bukti: `jpg`, `jpeg`, `png`, atau `pdf`, maksimal 4 MB, disimpan di disk privat `local`.
- Semua formulir memakai `@csrf`. Form pesanan dan unggah bukti dibatasi rate limit.
- Email tidak pernah memuat sandi mentah.
- `kosts.bank_*` lama tetap menjadi cadangan; pembayaran tunai tetap tersedia.
- Baseline suite: 99 tes, 515 assertion. Semua tes lama harus tetap lulus.

## Review Focus

1. **Klik setujui dua kali atau request ulang** — hanya boleh ada satu akun, satu kos, satu token, dan satu langganan. Test di Task 10.
2. **Email pesanan sudah terdaftar sebagai akun lain** — persetujuan ditolak dan akun lama tidak berubah. Test di Task 10.
3. **Token aktivasi kedaluwarsa atau dipakai dua kali** — harus ditolak. Test di Task 11.
4. **Penghuni mengirim kanal milik kos lain atau kanal nonaktif** — harus gagal validasi dan tidak membuat baris `payments`. Test di Task 6.
5. **Perpanjangan saat langganan lama masih aktif** — langganan baru mulai sehari setelah tanggal berakhir lama, bukan menimpa periode berjalan. Test di Task 11.

---

## File Structure

**Tahap A — beranda dan tema**
- `config/kelola.php` — kontak pemilik, paket, layanan, Q&A, masa berlaku aktivasi.
- `resources/views/public/home.blade.php` — seluruh section beranda dan footer.
- `resources/views/components/layout.blade.php` — toggle tema geser.
- `resources/css/app.css` — gaya toggle, kartu paket, FAQ, footer.
- `resources/js/app.js` — perilaku toggle dan `aria-checked`.
- `tests/Feature/LandingPageTest.php` — tes beranda dan toggle.

**Tahap B — kanal pembayaran**
- `app/Enums/PaymentChannelType.php`
- `app/Models/PaymentChannel.php`
- `database/migrations/2026_11_11_000009_create_payment_channels_table.php`
- `database/migrations/2026_11_11_000010_add_payment_channel_id_to_payments_table.php`
- `app/Http/Controllers/Admin/PaymentChannelController.php`
- `app/Http/Controllers/Manage/PaymentChannelController.php`
- `resources/views/admin/channels/{index,form}.blade.php`
- `resources/views/manage/channels/{index,form}.blade.php`
- `resources/views/admin/partials/nav.blade.php`
- `tests/Feature/PaymentChannelTest.php`

**Tahap C — pesanan dan langganan**
- `app/Enums/PlanOrderStatus.php`, `app/Enums/SubscriptionStatus.php`
- `app/Models/PlanOrder.php`, `app/Models/KostSubscription.php`, `app/Models/AccountActivation.php`
- Migrasi `000011`–`000013`
- `app/Http/Controllers/PublicSite/PlanOrderController.php`
- `app/Http/Controllers/Admin/PlanOrderController.php`
- `app/Http/Controllers/Auth/ActivationController.php`
- `app/Http/Controllers/Admin/KostController.php`
- `app/Services/AccountActivationService.php`, `app/Services/PlanOrderApproval.php`, `app/Services/KostSubscriptionService.php`
- `app/Mail/PlanOrderReceivedMail.php`, `PlanOrderApprovedMail.php`, `PlanOrderRejectedMail.php`
- `resources/views/public/orders/{create,show}.blade.php`
- `resources/views/admin/orders/{index,show}.blade.php`
- `resources/views/admin/kosts/index.blade.php`
- `resources/views/auth/activate.blade.php`
- `resources/views/emails/plan-order-{received,approved,rejected}.blade.php`
- `tests/Feature/PlanOrderTest.php`, `tests/Feature/AccountActivationTest.php`, `tests/Feature/SubscriptionDisplayTest.php`

---

## Task 0: Baseline

**Files:** none

- [ ] **Step 1: Run the existing suite**

Run: `php artisan test`
Expected: `99 passed` (or the same count reported by the current repository) with no failures.

- [ ] **Step 2: Confirm the worktree is clean except for the design document**

Run: `git status --short`
Expected: only `docs/superpowers/` is untracked/modified.

- [ ] **Step 3: Commit the design and plan**

```bash
git add docs/superpowers
git commit -m "docs(plan): desain dan rencana halaman pemilik kos, kanal bayar, langganan"
```

Expected: the design document and this plan are tracked; no application code changed.

---

## Task 1: Theme Switch with Sun and Moon Icons

**Files:**
- Modify: `resources/views/components/layout.blade.php`
- Modify: `resources/css/app.css`
- Modify: `resources/js/app.js`
- Test: `tests/Feature/LandingPageTest.php` (create)

**Interfaces:**
- Consumes: existing theme bootstrap script in `layout.blade.php` that reads `localStorage.getItem('theme')` and `prefers-color-scheme`.
- Produces: markup containing `[data-theme-toggle]`, `role="switch"`, `aria-checked`, `.theme-switch-sun`, and `.theme-switch-moon`; `app.js` keeps `aria-checked` in sync.

- [ ] **Step 1: Write the failing test**

```php
public function test_theme_toggle_is_a_switch_with_sun_and_moon_icons(): void
{
    $this->get('/')
        ->assertOk()
        ->assertSee('data-theme-toggle', false)
        ->assertSee('role="switch"', false)
        ->assertSee('aria-checked', false)
        ->assertSee('theme-switch-sun', false)
        ->assertSee('theme-switch-moon', false)
        ->assertSee("localStorage.getItem('theme')", false)
        ->assertSee('prefers-color-scheme');
}
```

- [ ] **Step 2: Run the test to verify it fails**

Run: `php artisan test --filter=test_theme_toggle_is_a_switch_with_sun_and_moon_icons`
Expected: FAIL because `role="switch"` and the icon classes are absent.

- [ ] **Step 3: Replace the text button in `layout.blade.php`**

Replace the existing `<button ... data-theme-toggle ...>Tema</button>` with a button that:

- has `type="button"`, `class="theme-switch"`, `data-theme-toggle`, `role="switch"`, `aria-checked="false"`, and `aria-label="Mode gelap"`;
- contains two inline SVG icons: `.theme-switch-sun` on the left and `.theme-switch-moon` on the right;
- contains `<span class="theme-switch-thumb" aria-hidden="true"></span>`.

Keep the existing `<script>` in `<head>` unchanged so `PublicKostTest::test_layout_has_theme_toggle_and_saved_preference` still passes.

- [ ] **Step 4: Add CSS for the switch**

In `resources/css/app.css`, add a `.theme-switch` block with:

- `position: relative`, `width: 64px`, `height: 32px`, `border-radius: 999px`, `border: 1px solid var(--line)`, `background: var(--panel)`, `cursor: pointer`, `flex: none`;
- `.theme-switch-icon` absolutely positioned, 16×16, centered vertically, `pointer-events: none`;
- sun at `left: 8px`, moon at `right: 8px`;
- `.theme-switch-thumb` 24×24, `border-radius: 999px`, `background: var(--accent-9)`, positioned at `left: 4px`, `top: 3px`, with `transition: transform 160ms ease`;
- `.dark .theme-switch-thumb { transform: translateX(30px); }`;
- sun visible in light mode, moon visible in dark mode (use opacity).

- [ ] **Step 5: Update `resources/js/app.js`**

After toggling `root.classList.toggle('dark')`, set on every `[data-theme-toggle]`:

```js
button.setAttribute('aria-checked', dark ? 'true' : 'false');
button.setAttribute('aria-label', dark ? 'Mode terang' : 'Mode gelap');
```

Also run the same sync once on page load before attaching listeners.

- [ ] **Step 6: Run the focused test**

Run: `php artisan test --filter=LandingPageTest`
Expected: PASS.

- [ ] **Step 7: Run the public-page regression**

Run: `php artisan test --filter=PublicKostTest`
Expected: PASS, including the saved-preference test.

- [ ] **Step 8: Commit**

```bash
git add resources/views/components/layout.blade.php resources/css/app.css resources/js/app.js tests/Feature/LandingPageTest.php
git commit -m "feat(theme): toggle geser dengan ikon matahari dan bulan"
```

---

## Task 2: Owner Landing Page, Services, Plans, FAQ, Contact, Footer

**Files:**
- Modify: `config/kelola.php`
- Modify: `resources/views/public/home.blade.php`
- Modify: `resources/css/app.css`
- Modify: `.env.example`
- Test: `tests/Feature/LandingPageTest.php`

**Interfaces:**
- Consumes: `config('kelola.owner')`, `config('kelola.plans')`, `config('kelola.landing.services')`, `config('kelola.landing.faq')`.
- Produces: plan CTA URLs `url('/pesan/{months}')`; owner contact values used again by order emails and views. Plan array shape:

```php
['months' => 3, 'label' => '3 bulan', 'price' => 450000, 'note' => '...']
```

- [ ] **Step 1: Write the failing test**

```php
public function test_homepage_shows_owner_contact_services_plans_faq_and_footer(): void
{
    $this->get('/')
        ->assertOk()
        ->assertSee('Jasa untuk pemilik kos')
        ->assertSee('3 bulan')
        ->assertSee('6 bulan')
        ->assertSee('12 bulan')
        ->assertSee('Rp450.000')
        ->assertSee('Rp800.000')
        ->assertSee('Rp1.400.000')
        ->assertSee('Pertanyaan yang sering diajukan')
        ->assertSee('<details', false)
        ->assertSee(config('kelola.owner.email'))
        ->assertSee(config('kelola.owner.name'))
        ->assertSee('href="'.url('/pesan/3').'"', false)
        ->assertSee('<footer', false);
}
```

- [ ] **Step 2: Run it to verify it fails**

Run: `php artisan test --filter=test_homepage_shows_owner_contact_services_plans_faq_and_footer`
Expected: FAIL because the sections and config values do not exist.

- [ ] **Step 3: Add config**

In `config/kelola.php`, add:

```php
'owner' => [
    'name' => env('OWNER_NAME', 'Nama Pemilik Sistem'),
    'email' => env('OWNER_EMAIL', 'pemilik@contoh.test'),
    'whatsapp' => env('OWNER_WHATSAPP', '6280000000000'),
    'instagram' => env('OWNER_INSTAGRAM', 'contohpemilik'),
    'facebook' => env('OWNER_FACEBOOK', 'contohpemilik'),
    'address' => env('OWNER_ADDRESS', 'Alamat pemilik sistem belum diisi'),
],
'plans' => [
    ['months' => 3, 'label' => '3 bulan', 'price' => 450000, 'note' => 'Cocok untuk mencoba dan menata data awal.'],
    ['months' => 6, 'label' => '6 bulan', 'price' => 800000, 'note' => 'Untuk kos yang mulai rutin menagih.'],
    ['months' => 12, 'label' => '12 bulan', 'price' => 1400000, 'note' => 'Paling hemat untuk operasional setahun.'],
],
'landing' => [
    'services' => [
        ['title' => 'Kamar dan fasilitas', 'description' => 'Catat kamar, harga, fasilitas kamar, dan fasilitas umum.'],
        ['title' => 'Penghuni dan sewa', 'description' => 'Data penghuni, masa sewa, dan layanan tambahan dalam satu tempat.'],
        ['title' => 'Tagihan otomatis', 'description' => 'Tagihan bulanan dibuat otomatis dan dikirim lewat email.'],
        ['title' => 'Pembayaran banyak kanal', 'description' => 'Transfer bank, virtual account, e-wallet, QRIS, atau tunai dengan bukti dan QR.'],
        ['title' => 'Impor CSV/XLSX', 'description' => 'Pindahkan data lama dengan pratinjau sebelum disimpan.'],
        ['title' => 'Laporan dan ekspor', 'description' => 'Lihat okupansi dan unduh laporan untuk pembukuan.'],
    ],
    'faq' => [
        ['question' => 'Apakah harus punya akun dulu?', 'answer' => 'Tidak. Pilih paket, isi data kos, lalu bayar. Akun dibuat setelah pembayaran dikonfirmasi.'],
        ['question' => 'Bagaimana cara membayar?', 'answer' => 'Pilih kanal yang tersedia, bayar sesuai instruksi, lalu unggah bukti di halaman pesanan.'],
        ['question' => 'Berapa lama akun aktif?', 'answer' => 'Akun aktif setelah tautan aktivasi dipakai. Masa aktif dihitung sesuai paket yang dibeli.'],
        ['question' => 'Apakah data kos saya terlihat kos lain?', 'answer' => 'Tidak. Setiap pengelola hanya bisa membuka kos yang terhubung ke akunnya.'],
    ],
],
'activation_expire_days' => (int) env('ACTIVATION_EXPIRE_DAYS', 7),
```

Add the matching `OWNER_*` and `ACTIVATION_EXPIRE_DAYS` placeholders to `.env.example`.

- [ ] **Step 4: Rewrite `resources/views/public/home.blade.php`**

Keep the existing public-kost query output exactly as it is (the `@forelse ($kosts as $kost)` block), but wrap it in a section titled `Kos yang membuka pintu`. Add, in this order:

1. Hero: heading about managing a kos, short paragraph, primary link to `#paket`, secondary `mailto:` link to `config('kelola.owner.email')`.
2. Public kost list (existing block).
3. Services section heading `Jasa untuk pemilik kos`, cards from `config('kelola.landing.services')`.
4. Plans section `id="paket"`, heading `Paket langganan`, one card per `config('kelola.plans')`, price formatted with `number_format`, CTA `href="{{ url('/pesan/'.$plan['months']) }}"`.
5. Steps: `Pilih paket`, `Bayar`, `Konfirmasi`, `Akun aktif`.
6. FAQ section heading `Pertanyaan yang sering diajukan`, each item as `<details><summary>...</summary><p>...</p></details>`.
7. Contact section: email as primary, WhatsApp link `https://wa.me/{{ $owner['whatsapp'] }}`, Instagram and Facebook links built from config values.
8. `<footer class="site-footer">` with owner name, address, email, social links, and `© {{ date('Y') }}`.

Use only existing CSS classes plus new `.landing-*`, `.plan-card`, `.faq-item`, and `.site-footer` classes added to `app.css`. Do not hardcode contact values or prices in Blade.

- [ ] **Step 5: Add the new CSS**

Add responsive grid styles for services and plans, `details` summary cursor, footer border/spacing, and a `.landing-hero` block. Reuse `var(--panel)`, `var(--line)`, `var(--text-muted)`, and `var(--accent-9)`.

- [ ] **Step 6: Run the focused tests**

Run: `php artisan test --filter=LandingPageTest`
Expected: PASS.

- [ ] **Step 7: Run the public-page regression**

Run: `php artisan test --filter=PublicKostTest`
Expected: PASS; the public kost list is still rendered.

- [ ] **Step 8: Commit**

```bash
git add config/kelola.php resources/views/public/home.blade.php resources/css/app.css .env.example tests/Feature/LandingPageTest.php
git commit -m "feat(landing): info pemilik kos, jasa, paket, Q&A, dan footer"
```

---

## Task 3: Payment Channel Schema, Enum, and Model

**Files:**
- Create: `app/Enums/PaymentChannelType.php`
- Create: `app/Models/PaymentChannel.php`
- Create: `database/migrations/2026_11_11_000009_create_payment_channels_table.php`
- Create: `database/migrations/2026_11_11_000010_add_payment_channel_id_to_payments_table.php`
- Modify: `app/Models/Kost.php`
- Modify: `app/Models/Payment.php`
- Test: `tests/Feature/PaymentChannelTest.php` (create)

**Interfaces:**
- Consumes: existing `kosts` and `payments` tables.
- Produces:
  - `PaymentChannelType` cases `BankTransfer`, `VirtualAccount`, `Ewallet`, `Qris`; `label(): string`.
  - `PaymentChannel` fillable: `kost_id`, `type`, `label`, `provider`, `account_name`, `account_number`, `instructions`, `qr_path`, `is_active`, `sort_order`.
  - Scopes `active(): Builder`, `forPlatform(): Builder`.
  - `qrDataUri(): ?string`.
  - `Kost::paymentChannels(): HasMany`, `Payment::paymentChannel(): BelongsTo`.

- [ ] **Step 1: Write the failing schema/model test**

```php
public function test_channels_are_scoped_to_kost_or_platform(): void
{
    $global = PaymentChannel::create([
        'kost_id' => null,
        'type' => 'bank_transfer',
        'label' => 'Transfer BRI',
        'account_name' => 'Pemilik Sistem',
        'account_number' => '0000000000',
        'is_active' => true,
        'sort_order' => 1,
    ]);

    $kost = Kost::create([
        'name' => 'Kos Melati',
        'slug' => 'kos-melati',
        'address' => 'Jl. Melati 1',
        'gender_policy' => 'mixed',
        'is_public' => true,
    ]);

    $local = PaymentChannel::create([
        'kost_id' => $kost->id,
        'type' => 'qris',
        'label' => 'QRIS Kos Melati',
        'is_active' => true,
        'sort_order' => 2,
    ]);

    $this->assertNull($global->kost);
    $this->assertTrue($local->kost->is($kost));
    $this->assertSame(2, PaymentChannel::query()->active()->count());
    $this->assertSame(1, PaymentChannel::query()->forPlatform()->count());
    $this->assertSame(1, $kost->paymentChannels()->count());
    $this->assertSame('Transfer Bank', $global->type->label());
}

public function test_qris_is_returned_as_private_data_uri(): void
{
    Storage::fake('local');
    Storage::disk('local')->put('payment-qris/1/qr.png', 'fake-image-bytes');

    $channel = PaymentChannel::create([
        'kost_id' => null,
        'type' => 'qris',
        'label' => 'QRIS',
        'qr_path' => 'payment-qris/1/qr.png',
        'is_active' => true,
    ]);

    $this->assertStringStartsWith('data:', $channel->qrDataUri());
    $this->get('/storage/payment-qris/1/qr.png')->assertNotFound();
}
```

- [ ] **Step 2: Run it to verify it fails**

Run: `php artisan test --filter=test_channels_are_scoped_to_kost_or_platform`
Expected: FAIL because `PaymentChannel` and the table do not exist.

- [ ] **Step 3: Create the enum and migrations**

`PaymentChannelType`:

```php
enum PaymentChannelType: string
{
    case BankTransfer = 'bank_transfer';
    case VirtualAccount = 'virtual_account';
    case Ewallet = 'ewallet';
    case Qris = 'qris';

    public function label(): string { /* Transfer Bank, Virtual Account, E-Wallet, QRIS */ }
}
```

`payment_channels` columns: `id`, nullable `kost_id` with `cascadeOnDelete` (menghapus kos menghapus kanalnya, bukan mengubahnya menjadi kanal global), `type`, `label`, nullable `provider`, nullable `account_name`, nullable `account_number`, nullable `instructions` text, nullable `qr_path`, boolean `is_active` default true, unsigned integer `sort_order` default 0, timestamps, index `['kost_id', 'is_active']`.

Add nullable `payment_channel_id` to `payments` with `nullOnDelete`.

- [ ] **Step 4: Create `PaymentChannel` and relations**

`PaymentChannel` uses `$fillable` from the Interfaces block and casts `type` to the enum, `is_active` to boolean, `sort_order` to integer.

```php
public function scopeActive(Builder $query): Builder
{
    return $query->where('is_active', true);
}

public function scopeForPlatform(Builder $query): Builder
{
    return $query->whereNull('kost_id');
}

public function qrDataUri(): ?string
{
    // return null when qr_path is null or missing; otherwise
    // "data:".Storage::disk('local')->mimeType($path).";base64,".base64_encode(...)
}
```

Add `paymentChannels()` to `Kost`, add `payment_channel_id` to `Payment::$fillable`, and add `paymentChannel()` to `Payment`.

- [ ] **Step 5: Run the focused test**

Run: `php artisan test --filter=PaymentChannelTest`
Expected: PASS.

- [ ] **Step 6: Run the schema regression**

Run: `php artisan test --filter=DatabaseSchemaTest`
Expected: PASS.

- [ ] **Step 7: Commit**

```bash
git add app/Enums/PaymentChannelType.php app/Models/PaymentChannel.php app/Models/Kost.php app/Models/Payment.php database/migrations/2026_11_11_000009_create_payment_channels_table.php database/migrations/2026_11_11_000010_add_payment_channel_id_to_payments_table.php tests/Feature/PaymentChannelTest.php
git commit -m "feat(payment): skema kanal pembayaran manual per kos dan global"
```

---

## Task 4: Super Admin Global Payment Channels

**Files:**
- Create: `app/Http/Controllers/Admin/PaymentChannelController.php`
- Create: `resources/views/admin/channels/index.blade.php`
- Create: `resources/views/admin/channels/form.blade.php`
- Create: `resources/views/admin/partials/nav.blade.php`
- Modify: `routes/web.php`
- Modify: `resources/views/admin/managers/index.blade.php`
- Modify: `resources/views/admin/managers/form.blade.php`
- Test: `tests/Feature/PaymentChannelTest.php`

**Interfaces:**
- Consumes: `PaymentChannel`, `PaymentChannelType`.
- Produces routes:
  - `GET /admin/channels` → `admin.channels.index`
  - `GET /admin/channels/create` → `admin.channels.create`
  - `POST /admin/channels` → `admin.channels.store`
  - `GET /admin/channels/{channel}/edit` → `admin.channels.edit`
  - `PUT /admin/channels/{channel}` → `admin.channels.update`
  - `PUT /admin/channels/{channel}/deactivate` → `admin.channels.deactivate`
- Controller methods: `index()`, `create()`, `store(Request)`, `edit(PaymentChannel)`, `update(Request, PaymentChannel)`, `deactivate(PaymentChannel)`.

- [ ] **Step 1: Write the failing tests**

```php
public function test_super_admin_creates_global_channel(): void
{
    $admin = User::factory()->create(['role' => 'super_admin']);

    $this->actingAs($admin)->post('/admin/channels', [
        'type' => 'bank_transfer',
        'label' => 'Transfer BRI',
        'provider' => 'BRI',
        'account_name' => 'Pemilik Sistem',
        'account_number' => '0000000000',
        'instructions' => 'Transfer sesuai nominal, lalu unggah bukti.',
        'is_active' => '1',
        'sort_order' => 1,
    ])->assertRedirect('/admin/channels');

    $this->assertDatabaseHas('payment_channels', [
        'kost_id' => null,
        'label' => 'Transfer BRI',
        'is_active' => true,
    ]);
}

public function test_manager_cannot_open_global_channel_admin(): void
{
    $manager = User::factory()->create(['role' => 'manager']);

    $this->actingAs($manager)->get('/admin/channels')->assertForbidden();
}
```

- [ ] **Step 2: Run them to verify they fail**

Run: `php artisan test --filter=test_super_admin_creates_global_channel`
Expected: FAIL with 404 because the route does not exist.

- [ ] **Step 3: Add routes and controller**

Inside the existing `auth` + `role:super_admin` group:

```php
Route::resource('channels', AdminPaymentChannelController::class)->except(['show', 'destroy']);
Route::put('channels/{channel}/deactivate', [AdminPaymentChannelController::class, 'deactivate'])
    ->name('channels.deactivate');
```

Controller rules:

```php
'type' => ['required', Rule::enum(PaymentChannelType::class)],
'label' => ['required', 'string', 'max:120'],
'provider' => ['nullable', 'string', 'max:120'],
'account_name' => ['nullable', 'string', 'max:120'],
'account_number' => ['nullable', 'string', 'max:60'],
'instructions' => ['nullable', 'string', 'max:2000'],
'qr' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
'is_active' => ['nullable', 'boolean'],
'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
```

Always set `kost_id` to `null`. On create/update with a QR file, store it at `payment-qris/global` on disk `local`; on update, delete the previous file when replaced.

Guard every edit/update/deactivate with `abort_unless($channel->kost_id === null, 404);`.

- [ ] **Step 4: Create the views**

`admin/channels/index.blade.php` shows a table of label, type label, provider/account, active chip, and actions `Ubah` + `Nonaktifkan`. Include `@include('admin.partials.nav')` at the top.

`admin/channels/form.blade.php` renders all fields, a file input for QR, an `is_active` checkbox, and `@csrf` + `@method('PUT')` when editing.

Create `admin/partials/nav.blade.php` with only links that already exist in this task:

```blade
<div class="subnav">
    <a href="{{ route('admin.managers.index') }}" class="nav-link {{ request()->routeIs('admin.managers.*') ? 'active' : '' }}">Akun pengelola</a>
    <a href="{{ route('admin.channels.index') }}" class="nav-link {{ request()->routeIs('admin.channels.*') ? 'active' : '' }}">Kanal pembayaran</a>
</div>
```

Add the include to `admin/managers/index.blade.php` and `admin/managers/form.blade.php`. Do not add links to orders or kosts yet; those routes do not exist.

- [ ] **Step 5: Run the focused tests**

Run: `php artisan test --filter=PaymentChannelTest`
Expected: PASS.

- [ ] **Step 6: Commit**

```bash
git add app/Http/Controllers/Admin/PaymentChannelController.php resources/views/admin/channels resources/views/admin/partials/nav.blade.php resources/views/admin/managers routes/web.php tests/Feature/PaymentChannelTest.php
git commit -m "feat(payment): super admin mengelola kanal pembayaran global"
```

---

## Task 5: Manager Payment Channels per Kost

**Files:**
- Create: `app/Http/Controllers/Manage/PaymentChannelController.php`
- Create: `resources/views/manage/channels/index.blade.php`
- Create: `resources/views/manage/channels/form.blade.php`
- Modify: `resources/views/manage/partials/nav.blade.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/PaymentChannelTest.php`

**Interfaces:**
- Consumes: `PaymentChannel`, `PaymentChannelType`, `kost.owner` middleware.
- Produces routes inside the existing `/manage/kosts/{kost}` group:
  - `manage.kosts.channels.index`, `.create`, `.store`, `.edit`, `.update`, `.deactivate`.
- Controller methods take `Kost $kost` first, then `PaymentChannel $channel` where relevant.

- [ ] **Step 1: Write the failing tests**

```php
public function test_manager_creates_channel_for_own_kost(): void
{
    $manager = User::factory()->create(['role' => 'manager']);
    $kost = /* create kost and attach manager */;

    $this->actingAs($manager)->post("/manage/kosts/{$kost->id}/channels", [
        'type' => 'ewallet',
        'label' => 'DANA Kos Melati',
        'provider' => 'DANA',
        'account_name' => 'Siti',
        'account_number' => '08123456789',
        'is_active' => '1',
        'sort_order' => 1,
    ])->assertRedirect("/manage/kosts/{$kost->id}/channels");

    $this->assertDatabaseHas('payment_channels', [
        'kost_id' => $kost->id,
        'label' => 'DANA Kos Melati',
    ]);
}

public function test_manager_cannot_touch_channel_of_another_kost(): void
{
    // manager owns kost A; channel belongs to kost B
    $this->actingAs($manager)
        ->put("/manage/kosts/{$kostA->id}/channels/{$channelB->id}", [
            'type' => 'bank_transfer',
            'label' => 'Diubah',
        ])
        ->assertNotFound();

    $this->assertSame('Kanal B', $channelB->fresh()->label);
}
```

- [ ] **Step 2: Run them to verify they fail**

Run: `php artisan test --filter=test_manager_creates_channel_for_own_kost`
Expected: FAIL with 404.

- [ ] **Step 3: Add routes**

Inside the existing `kost.owner` group in `routes/web.php`:

```php
Route::get('/channels', [ManagePaymentChannelController::class, 'index'])->name('channels.index');
Route::get('/channels/create', [ManagePaymentChannelController::class, 'create'])->name('channels.create');
Route::post('/channels', [ManagePaymentChannelController::class, 'store'])->name('channels.store');
Route::get('/channels/{channel}/edit', [ManagePaymentChannelController::class, 'edit'])->name('channels.edit');
Route::put('/channels/{channel}', [ManagePaymentChannelController::class, 'update'])->name('channels.update');
Route::put('/channels/{channel}/deactivate', [ManagePaymentChannelController::class, 'deactivate'])->name('channels.deactivate');
```

Use the same validation as Task 4, but force `kost_id = $kost->id`. QR files go to `payment-qris/{kost_id}`.

- [ ] **Step 4: Guard ownership**

Add a private `ensureBelongs(Kost $kost, PaymentChannel $channel): void` that aborts 404 unless `$channel->kost_id === $kost->id`. Call it in `edit`, `update`, and `deactivate`.

- [ ] **Step 5: Create views and nav link**

Copy the structure of the admin channel views, with headings mentioning the kos name and a back link to the kos. Add to `manage/partials/nav.blade.php`:

```blade
<a href="{{ route('manage.kosts.channels.index', $kost) }}" class="nav-link {{ request()->routeIs('manage.kosts.channels.*') ? 'active' : '' }}">Kanal Bayar</a>
```

- [ ] **Step 6: Run the focused tests**

Run: `php artisan test --filter=PaymentChannelTest`
Expected: PASS.

- [ ] **Step 7: Commit**

```bash
git add app/Http/Controllers/Manage/PaymentChannelController.php resources/views/manage/channels resources/views/manage/partials/nav.blade.php routes/web.php tests/Feature/PaymentChannelTest.php
git commit -m "feat(payment): pengelola mengatur kanal pembayaran kosnya"
```

---

## Task 6: Resident Channel Selection and Payment Snapshot

**Files:**
- Modify: `app/Http/Controllers/Resident/InvoiceController.php`
- Modify: `app/Http/Controllers/Resident/PaymentController.php`
- Modify: `resources/views/resident/invoices/show.blade.php`
- Modify: `app/Http/Controllers/Manage/PaymentController.php`
- Modify: `resources/views/manage/payments/index.blade.php`
- Modify: `resources/views/manage/payments/show.blade.php`
- Modify: `app/Models/Payment.php` (relation already added in Task 3)
- Test: `tests/Feature/PaymentChannelTest.php`

**Interfaces:**
- Consumes: `Kost::paymentChannels()`, `PaymentChannel::active()`, `PaymentChannel::qrDataUri()`.
- Produces: `InvoiceController@show` passes `channels`; `PaymentController@store` accepts `payment_channel_id`, the literal `cash`, or legacy `method`, and stores both `payment_channel_id` and `method` snapshot.

- [ ] **Step 1: Write the failing tests**

```php
public function test_resident_only_sees_active_channels_of_own_kost(): void
{
    // own active channel appears; own inactive and other-kost channel do not
    $this->actingAs($residentUser)
        ->get("/resident/invoices/{$invoice->id}")
        ->assertOk()
        ->assertSee('Transfer BRI')
        ->assertDontSee('Kanal Nonaktif')
        ->assertDontSee('Kanal Kos Lain');
}

public function test_resident_payment_uses_channel_snapshot(): void
{
    Storage::fake('local');

    $this->actingAs($residentUser)->post("/resident/invoices/{$invoice->id}/payments", [
        'payment_channel_id' => (string) $channel->id,
        'proof' => UploadedFile::fake()->image('bukti.jpg'),
    ])->assertRedirect();

    $payment = Payment::firstOrFail();
    $this->assertSame($channel->id, $payment->payment_channel_id);
    $this->assertSame('Transfer BRI', $payment->method);
}

public function test_resident_cannot_use_channel_from_another_kost(): void
{
    Storage::fake('local');

    $this->actingAs($residentUser)->post("/resident/invoices/{$invoice->id}/payments", [
        'payment_channel_id' => (string) $otherChannel->id,
        'proof' => UploadedFile::fake()->image('bukti.jpg'),
    ])->assertSessionHasErrors('payment_channel_id');

    $this->assertDatabaseCount('payments', 0);
}
```

- [ ] **Step 2: Run them to verify they fail**

Run: `php artisan test --filter=test_resident_payment_uses_channel_snapshot`
Expected: FAIL because the controller ignores `payment_channel_id`.

- [ ] **Step 3: Pass active channels to the invoice view**

In `InvoiceController@show`, add:

```php
'channels' => $invoice->kost->paymentChannels()
    ->active()
    ->orderBy('sort_order')
    ->orderBy('label')
    ->get(),
```

- [ ] **Step 4: Update the resident payment form**

Keep the legacy bank details block. Replace the method `<select>` with one select named `payment_channel_id`:

- `<option value="">Pilih kanal pembayaran</option>`
- one option per `$channels` with `value="{{ $channel->id }}"` and text `{{ $channel->label }} — {{ $channel->type->label() }}`
- one option `value="cash"` labelled `Tunai ke pengelola`

When a channel is selected, show provider/account/instructions. For QRIS with `qrDataUri()`, render `<img src="{{ $channel->qrDataUri() }}" alt="QRIS {{ $channel->label }}">`. If `$channels` is empty, show the legacy bank details and the cash option.

- [ ] **Step 5: Update the server validation and storage**

In `Resident\PaymentController@store`:

```php
$data = $request->validate([
    'payment_channel_id' => ['nullable', 'string', 'required_without:method'],
    'method' => ['nullable', 'string', 'max:60', 'required_without:payment_channel_id'],
    'proof' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
]);

$channel = null;
$selection = $data['payment_channel_id'] ?? null;

if ($selection === 'cash') {
    $method = 'Tunai ke pengelola';
} elseif ($selection !== null) {
    $channel = PaymentChannel::query()
        ->whereKey($selection)
        ->where('kost_id', $invoice->kost_id)
        ->where('is_active', true)
        ->first();

    if ($channel === null) {
        throw ValidationException::withMessages([
            'payment_channel_id' => 'Kanal pembayaran tidak tersedia untuk kos ini.',
        ]);
    }

    $method = $channel->label;
} else {
    $method = $data['method'];
}
```

Store `'payment_channel_id' => $channel?->id` and `'method' => $method` in the payment row. Keep the existing transaction and invoice status update.

- [ ] **Step 6: Show the channel on the manager payment pages**

In `Manage\PaymentController@index` and `@show`, add `'paymentChannel'` to the eager loads. In `manage/payments/index.blade.php`, replace the `Metode` column with `Kanal` showing `$payment->paymentChannel?->label ?? $payment->method`. In `manage/payments/show.blade.php`, show a row:

```blade
Kanal: {{ $payment->paymentChannel?->label ?? $payment->method }}
@if ($payment->paymentChannel)
    ({{ $payment->paymentChannel->type->label() }})
@endif
```

Do not replace the existing `method` display; it is the snapshot that survives deactivation.

- [ ] **Step 7: Add a snapshot-after-deactivation test**

```php
public function test_payment_keeps_label_after_channel_deactivated(): void
{
    $channel->update(['is_active' => false]);

    $this->actingAs($manager)
        ->get("/manage/kosts/{$kost->id}/payments/{$payment->id}")
        ->assertOk()
        ->assertSee('Transfer BRI');
}
```

- [ ] **Step 8: Run the focused tests and the legacy payment regression**

Run: `php artisan test --filter=PaymentChannelTest`
Expected: PASS.

Run: `php artisan test --filter=InvoicePaymentTest`
Expected: PASS; a payment created with only `method=transfer` still works.

- [ ] **Step 9: Commit**

```bash
git add app/Http/Controllers/Resident/InvoiceController.php app/Http/Controllers/Resident/PaymentController.php app/Http/Controllers/Manage/PaymentController.php app/Models/Payment.php resources/views/resident/invoices/show.blade.php resources/views/manage/payments/index.blade.php resources/views/manage/payments/show.blade.php tests/Feature/PaymentChannelTest.php
git commit -m "feat(payment): penghuni memilih kanal dan menyimpan snapshot label"
```

---

## Task 7: Plan Order, Subscription, and Activation Schema

**Files:**
- Create: `app/Enums/PlanOrderStatus.php`
- Create: `app/Enums/SubscriptionStatus.php`
- Create: `app/Models/PlanOrder.php`
- Create: `app/Models/KostSubscription.php`
- Create: `app/Models/AccountActivation.php`
- Create: `database/migrations/2026_11_11_000011_create_plan_orders_table.php`
- Create: `database/migrations/2026_11_11_000012_create_kost_subscriptions_table.php`
- Create: `database/migrations/2026_11_11_000013_create_account_activations_table.php`
- Modify: `app/Models/Kost.php`
- Modify: `app/Models/User.php`
- Test: `tests/Feature/PlanOrderTest.php` (create)

**Interfaces:**
- Consumes: `kosts`, `users`, `payment_channels`.
- Produces:
  - `PlanOrderStatus`: `PendingPayment`, `Submitted`, `Approved`, `Rejected`; `label(): string`.
  - `SubscriptionStatus`: `Active`, `Expired`; `label(): string`.
  - `PlanOrder` fillable from the spec table; casts `status`, `reviewed_at`, `amount`, `plan_months`; relations `paymentChannel`, `reviewer`, `user`, `kost`, `subscription(): HasOne`.
  - `KostSubscription` casts dates and status; `isActive(): bool`; relations `kost`, `planOrder`.
  - `AccountActivation` casts `expires_at`, `used_at`; `isUsable(): bool`; relation `user`.
  - `Kost::subscriptions(): HasMany`, `latestSubscription(): ?KostSubscription`, `currentSubscription(): ?KostSubscription`.
  - `User::planOrders(): HasMany`.

- [ ] **Step 1: Write the failing schema/model test**

```php
public function test_plan_order_and_subscription_relations(): void
{
    $kost = /* create kost */;
    $order = PlanOrder::create([
        'code' => Str::random(32),
        'plan_months' => 3,
        'plan_label' => '3 bulan',
        'amount' => 450000,
        'full_name' => 'Siti',
        'email' => 'siti@example.test',
        'phone' => '08123456789',
        'kost_name' => 'Kos Melati',
        'kost_address' => 'Jl. Melati 1',
        'status' => 'pending_payment',
        'kost_id' => $kost->id,
    ]);

    $subscription = KostSubscription::create([
        'kost_id' => $kost->id,
        'plan_order_id' => $order->id,
        'plan_months' => 3,
        'starts_on' => today(),
        'ends_on' => today()->addMonthsNoOverflow(3)->subDay(),
        'status' => 'active',
    ]);

    $activation = AccountActivation::create([
        'user_id' => User::factory()->create()->id,
        'token_hash' => hash('sha256', 'token'),
        'expires_at' => now()->addDays(7),
    ]);

    $this->assertSame(PlanOrderStatus::PendingPayment, $order->status);
    $this->assertTrue($order->subscription->is($subscription));
    $this->assertTrue($subscription->isActive());
    $this->assertTrue($kost->currentSubscription()->is($subscription));
    $this->assertTrue($activation->isUsable());
}
```

- [ ] **Step 2: Run it to verify it fails**

Run: `php artisan test --filter=test_plan_order_and_subscription_relations`
Expected: FAIL because the models and tables do not exist.

- [ ] **Step 3: Create the migrations**

`plan_orders`:

```php
$table->id();
$table->string('code', 64)->unique();
$table->unsignedInteger('plan_months');
$table->string('plan_label');
$table->unsignedBigInteger('amount');
$table->string('full_name');
$table->string('email');
$table->string('phone', 40);
$table->string('kost_name');
$table->text('kost_address');
$table->text('note')->nullable();
$table->foreignId('payment_channel_id')->nullable()->constrained()->nullOnDelete();
$table->string('method')->nullable();
$table->string('proof_path')->nullable();
$table->string('status')->default('pending_payment');
$table->string('reject_reason')->nullable();
$table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
$table->timestamp('reviewed_at')->nullable();
$table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
$table->foreignId('kost_id')->nullable()->constrained()->nullOnDelete();
$table->timestamps();
$table->index('status');
```

`kost_subscriptions`:

```php
$table->id();
$table->foreignId('kost_id')->constrained()->cascadeOnDelete();
$table->foreignId('plan_order_id')->nullable()->constrained()->nullOnDelete();
$table->unsignedInteger('plan_months');
$table->date('starts_on');
$table->date('ends_on');
$table->string('status')->default('active');
$table->timestamps();
$table->index(['kost_id', 'ends_on']);
```

`account_activations`:

```php
$table->id();
$table->foreignId('user_id')->constrained()->cascadeOnDelete();
$table->string('token_hash', 64)->unique();
$table->timestamp('expires_at');
$table->timestamp('used_at')->nullable();
$table->timestamps();
```

- [ ] **Step 4: Create models and relations**

Implement the Interfaces block. `PlanOrder` uses `protected $fillable` with every column except `id`/timestamps. `KostSubscription` casts `starts_on` and `ends_on` to `date`, `status` to `SubscriptionStatus`. `AccountActivation` casts `expires_at` and `used_at` to `datetime`.

`Kost::currentSubscription()`:

```php
public function currentSubscription(): ?KostSubscription
{
    if ($this->relationLoaded('subscriptions')) {
        return $this->subscriptions
            ->filter(fn (KostSubscription $subscription) => $subscription->ends_on->gte(today()))
            ->sortByDesc('ends_on')
            ->first();
    }

    return $this->subscriptions()
        ->where('ends_on', '>=', today())
        ->orderByDesc('ends_on')
        ->first();
}

public function latestSubscription(): ?KostSubscription
{
    if ($this->relationLoaded('subscriptions')) {
        return $this->subscriptions->sortByDesc('ends_on')->first();
    }

    return $this->subscriptions()->orderByDesc('ends_on')->first();
}
```

- [ ] **Step 5: Run the focused test**

Run: `php artisan test --filter=PlanOrderTest`
Expected: PASS.

- [ ] **Step 6: Commit**

```bash
git add app/Enums/PlanOrderStatus.php app/Enums/SubscriptionStatus.php app/Models/PlanOrder.php app/Models/KostSubscription.php app/Models/AccountActivation.php app/Models/Kost.php app/Models/User.php database/migrations/2026_11_11_000011_create_plan_orders_table.php database/migrations/2026_11_11_000012_create_kost_subscriptions_table.php database/migrations/2026_11_11_000013_create_account_activations_table.php tests/Feature/PlanOrderTest.php
git commit -m "feat(subscription): skema pesanan, langganan per kos, dan token aktivasi"
```

---

## Task 8: Public Order Form, Status Page, and Proof Upload

**Files:**
- Create: `app/Http/Controllers/PublicSite/PlanOrderController.php`
- Create: `app/Mail/PlanOrderReceivedMail.php`
- Create: `resources/views/emails/plan-order-received.blade.php`
- Create: `resources/views/public/orders/create.blade.php`
- Create: `resources/views/public/orders/show.blade.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/PlanOrderTest.php`

**Interfaces:**
- Consumes: `config('kelola.plans')`, `PaymentChannel::active()->forPlatform()`, `PlanOrder`, `PlanOrderStatus`.
- Produces routes:
  - `GET /pesan/{plan}` → `public.orders.create` (numeric only)
  - `POST /pesan` → `public.orders.store` (`throttle:6,1`)
  - `GET /pesanan/{order:code}` → `public.orders.show`
  - `POST /pesanan/{order:code}/bukti` → `public.orders.proof` (`throttle:10,1`)
- Controller methods: `create(int $plan)`, `store(Request)`, `show(PlanOrder $order)`, `storeProof(Request, PlanOrder $order)`.
- Mailable: `PlanOrderReceivedMail(public PlanOrder $order)`, view `emails.plan-order-received`.

- [ ] **Step 1: Write the failing order-creation test**

```php
public function test_owner_can_create_order_with_price_snapshot(): void
{
    Mail::fake();

    $channel = PaymentChannel::create([
        'kost_id' => null,
        'type' => 'bank_transfer',
        'label' => 'Transfer BRI',
        'account_name' => 'Pemilik Sistem',
        'account_number' => '0000000000',
        'is_active' => true,
        'sort_order' => 1,
    ]);

    $this->post('/pesan', [
        'plan_months' => 3,
        'full_name' => 'Siti',
        'email' => 'siti@example.test',
        'phone' => '08123456789',
        'kost_name' => 'Kos Melati',
        'kost_address' => 'Jl. Melati 1',
        'payment_channel_id' => $channel->id,
    ])->assertRedirect();

    $order = PlanOrder::firstOrFail();

    $this->assertSame(32, strlen($order->code));
    $this->assertSame(450000, $order->amount);
    $this->assertSame('3 bulan', $order->plan_label);
    $this->assertSame('Transfer BRI', $order->method);
    $this->assertSame(PlanOrderStatus::PendingPayment, $order->status);
    $this->assertSame('siti@example.test', $order->email);
    Mail::assertSent(PlanOrderReceivedMail::class);
}
```

Add validation and proof tests:

```php
public function test_order_rejects_invalid_plan_and_non_platform_channel(): void
{
    $kostChannel = /* channel with kost_id */;

    $this->post('/pesan', [
        'plan_months' => 5,
        'payment_channel_id' => $kostChannel->id,
        /* required fields */
    ])->assertSessionHasErrors(['plan_months', 'payment_channel_id']);

    $this->assertDatabaseCount('plan_orders', 0);
}

public function test_owner_uploads_and_replaces_proof_after_rejection(): void
{
    Storage::fake('local');
    $order = /* pending order */;

    $this->post("/pesanan/{$order->code}/bukti", [
        'proof' => UploadedFile::fake()->image('bukti.jpg'),
    ])->assertRedirect();

    $this->assertSame(PlanOrderStatus::Submitted, $order->fresh()->status);
    Storage::disk('local')->assertExists($order->fresh()->proof_path);

    $order->update(['status' => 'rejected', 'reject_reason' => 'Nominal kurang']);

    $this->post("/pesanan/{$order->code}/bukti", [
        'proof' => UploadedFile::fake()->image('bukti-baru.png'),
    ])->assertRedirect();

    $this->assertSame(PlanOrderStatus::Submitted, $order->fresh()->status);
    $this->assertNull($order->fresh()->reject_reason);
}
```

- [ ] **Step 2: Run them to verify they fail**

Run: `php artisan test --filter=test_owner_can_create_order_with_price_snapshot`
Expected: FAIL with 404.

- [ ] **Step 3: Add public routes**

Before the `guest` group in `routes/web.php`:

```php
Route::get('/pesan/{plan}', [PublicPlanOrderController::class, 'create'])
    ->whereNumber('plan')
    ->name('public.orders.create');
Route::post('/pesan', [PublicPlanOrderController::class, 'store'])
    ->middleware('throttle:6,1')
    ->name('public.orders.store');
Route::get('/pesanan/{order:code}', [PublicPlanOrderController::class, 'show'])
    ->name('public.orders.show');
Route::post('/pesanan/{order:code}/bukti', [PublicPlanOrderController::class, 'storeProof'])
    ->middleware('throttle:10,1')
    ->name('public.orders.proof');
```

- [ ] **Step 4: Implement `create()` and `store()`**

`create(int $plan)`:

- build `$plans = collect(config('kelola.plans'))->keyBy('months');`
- `abort_unless($plans->has($plan), 404);`
- load `PaymentChannel::query()->active()->forPlatform()->orderBy('sort_order')->orderBy('label')->get();`
- return `view('public.orders.create', ['plan' => $plans[$plan], 'plans' => $plans->values(), 'channels' => $channels]);`

`store(Request $request)` validation:

```php
'plan_months' => ['required', 'integer', Rule::in(array_keys($plans->all()))],
'full_name' => ['required', 'string', 'max:120'],
'email' => ['required', 'string', 'email', 'max:255'],
'phone' => ['required', 'string', 'max:40'],
'kost_name' => ['required', 'string', 'max:120'],
'kost_address' => ['required', 'string', 'max:500'],
'note' => ['nullable', 'string', 'max:1000'],
'payment_channel_id' => [
    'required',
    'integer',
    Rule::exists('payment_channels', 'id')->whereNull('kost_id')->where('is_active', true),
],
```

Create the order with `code => Str::random(32)`, `email => Str::lower(...)`, plan snapshot, `amount => $plan['price']`, `method => $channel->label`, `status => PlanOrderStatus::PendingPayment`.

Send `PlanOrderReceivedMail` in a `try/catch`, `report()` on failure, and still redirect to `url('/pesanan/'.$order->code)` with a status message. Do not send mail inside the DB transaction.

- [ ] **Step 5: Create the order form view**

`public/orders/create.blade.php`:

- shows every plan as a selectable card or select; the `$plan` passed in is selected;
- fields `full_name`, `email`, `phone`, `kost_name`, `kost_address`, `note`;
- a `payment_channel_id` select with active global channels; if empty, show a notice and do not render a submit button that can pass validation;
- a summary showing plan label and `Rp{{ number_format($plan['price'], 0, ',', '.') }}`;
- `@csrf` and `action="{{ route('public.orders.store') }}"`.

- [ ] **Step 6: Implement `show()` and `storeProof()`**

`show(PlanOrder $order)` loads `paymentChannel` and returns `view('public.orders.show', [...])`.

`storeProof(Request $request, PlanOrder $order)`:

```php
if (! in_array($order->status, [PlanOrderStatus::PendingPayment, PlanOrderStatus::Rejected], true)) {
    throw ValidationException::withMessages([
        'proof' => 'Bukti tidak bisa diunggah pada status pesanan ini.',
    ]);
}
```

Validate `proof` exactly as the resident payment proof (`jpg,jpeg,png,pdf`, max 4096). Store at `plan-order-proofs/{$order->id}` on disk `local`. Delete the previous file if it exists. Update `proof_path`, `status => Submitted`, `reject_reason => null`. Redirect back with a status message.

- [ ] **Step 7: Create the status view**

`public/orders/show.blade.php` shows:

- order code, status label, full name, email, kos name/address;
- plan label, amount, method label, note;
- channel instructions and QR data URI when available;
- rejection reason when rejected;
- proof upload form when `pending_payment` or `rejected`;
- a message when `submitted` (`Menunggu konfirmasi pemilik sistem`);
- when `approved`: a message that the activation link was emailed, plus the owner contact email;
- `@csrf` on every form.

Because the route parameter is `{order:code}`, generate form actions and links with `route('public.orders.proof', $order->code)` and `route('public.orders.show', $order->code)`. Passing the model directly would use its numeric id and produce a 404.

- [ ] **Step 8: Create the received email**

`PlanOrderReceivedMail` subject `Pesanan diterima — {plan_label}` and view `emails.plan-order-received`. The view includes order code, plan, amount, status, and a button to `url('/pesanan/'.$order->code)`. Use the same inline style as `emails/invoice-issued.blade.php`.

- [ ] **Step 9: Run the focused tests**

Run: `php artisan test --filter=PlanOrderTest`
Expected: PASS.

- [ ] **Step 10: Commit**

```bash
git add app/Http/Controllers/PublicSite/PlanOrderController.php app/Mail/PlanOrderReceivedMail.php resources/views/emails/plan-order-received.blade.php resources/views/public/orders routes/web.php tests/Feature/PlanOrderTest.php
git commit -m "feat(order): formulir pesanan publik, halaman status, dan unggah bukti"
```

---

## Task 9: Super Admin Order Inbox and Notification Badge

**Files:**
- Create: `app/Http/Controllers/Admin/PlanOrderController.php`
- Create: `resources/views/admin/orders/index.blade.php`
- Create: `resources/views/admin/orders/show.blade.php`
- Modify: `resources/views/admin/partials/nav.blade.php`
- Modify: `resources/views/components/layout.blade.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/PlanOrderTest.php`

**Interfaces:**
- Consumes: `PlanOrder`, `PlanOrderStatus`.
- Produces routes:
  - `GET /admin/orders` → `admin.orders.index` (optional query `status`)
  - `GET /admin/orders/{order}` → `admin.orders.show`
  - `GET /admin/orders/{order}/proof` → `admin.orders.proof`
- Controller methods: `index(Request)`, `show(PlanOrder)`, `proof(PlanOrder)`.

- [ ] **Step 1: Write the failing tests**

```php
public function test_super_admin_sees_submitted_orders_and_badge(): void
{
    $admin = User::factory()->create(['role' => 'super_admin']);
    $order = /* submitted order */;

    $this->actingAs($admin)
        ->get('/admin/orders?status=submitted')
        ->assertOk()
        ->assertSee($order->code)
        ->assertSee($order->full_name)
        ->assertSee('Transfer BRI');

    $this->actingAs($admin)
        ->get('/admin/managers')
        ->assertOk()
        ->assertSee('Pesanan')
        ->assertSee('1');
}

public function test_manager_cannot_open_order_inbox_or_download_proof(): void
{
    $manager = User::factory()->create(['role' => 'manager']);
    $order = /* submitted order with proof */;

    $this->actingAs($manager)->get('/admin/orders')->assertForbidden();
    $this->actingAs($manager)->get("/admin/orders/{$order->id}/proof")->assertForbidden();
}
```

- [ ] **Step 2: Run them to verify they fail**

Run: `php artisan test --filter=test_super_admin_sees_submitted_orders_and_badge`
Expected: FAIL with 404.

- [ ] **Step 3: Add admin routes**

Inside the super-admin group:

```php
Route::get('orders', [AdminPlanOrderController::class, 'index'])->name('orders.index');
Route::get('orders/{order}/proof', [AdminPlanOrderController::class, 'proof'])->name('orders.proof');
Route::get('orders/{order}', [AdminPlanOrderController::class, 'show'])->name('orders.show');
```

Declare the proof route before the show route.

- [ ] **Step 4: Implement the controller**

`index(Request $request)`:

- `$status = $request->query('status');`
- if `$status` is a valid `PlanOrderStatus` value, filter; otherwise show all;
- eager load `paymentChannel`;
- order by `created_at` descending;
- pass counts: `$counts = PlanOrder::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');`
- paginate 20 and keep the query string with `->withQueryString()`.

`show(PlanOrder $order)` loads `paymentChannel`, `reviewer`, `user`, `kost`, `subscription`.

`proof(PlanOrder $order)` aborts 404 when `proof_path` is null or missing on disk `local`, then returns `Storage::disk('local')->download(...)`.

- [ ] **Step 5: Create the index and detail views**

Index: filter chips/links for all statuses with counts, a table of code, name, email, kos, plan, amount, status chip, and `Lihat`. Empty state text `Belum ada pesanan`.

Detail: customer data, kos data, plan/amount, method, channel instructions, proof link, status, rejection reason, reviewed by/at, activation state (`user_id` and latest activation via `$order->user?->id`), and buttons for actions that exist. In this task only render a disabled note `Persetujuan dikerjakan pada tahap berikutnya`; Task 10 adds the approve button and Task 12 adds reject/resend.

- [ ] **Step 6: Add navigation and badge**

Add to `admin/partials/nav.blade.php`:

```blade
<a href="{{ route('admin.orders.index') }}" class="nav-link {{ request()->routeIs('admin.orders.*') ? 'active' : '' }}">Pesanan</a>
```

Compute the submitted count only in the layout, so the shared partial does not depend on a variable that only some pages pass. In `layout.blade.php`, inside the authenticated nav and only for super admins:

```blade
@if (auth()->user()?->isSuperAdmin())
    @php($submittedOrders = \App\Models\PlanOrder::query()
        ->where('status', \App\Enums\PlanOrderStatus::Submitted->value)
        ->count())
    <a href="{{ route('admin.orders.index', ['status' => 'submitted']) }}" class="nav-link">
        Pesanan
        @if ($submittedOrders > 0)
            <span class="chip chip-paid">{{ $submittedOrders }}</span>
        @endif
    </a>
@endif
```

Do not query this for guests or non-super-admins.

- [ ] **Step 7: Run the focused tests**

Run: `php artisan test --filter=PlanOrderTest`
Expected: PASS.

- [ ] **Step 8: Commit**

```bash
git add app/Http/Controllers/Admin/PlanOrderController.php resources/views/admin/orders resources/views/admin/partials/nav.blade.php resources/views/components/layout.blade.php routes/web.php tests/Feature/PlanOrderTest.php
git commit -m "feat(order): kotak masuk pesanan dan notifikasi untuk super admin"
```

---

## Task 10: Approve Order, Create Account/Kost, and Send Activation Email

**Files:**
- Create: `app/Services/PlanOrderApproval.php`
- Create: `app/Services/AccountActivationService.php`
- Create: `app/Mail/PlanOrderApprovedMail.php`
- Create: `resources/views/emails/plan-order-approved.blade.php`
- Modify: `app/Http/Controllers/Admin/PlanOrderController.php`
- Modify: `resources/views/admin/orders/show.blade.php`
- Modify: `routes/web.php`
- Modify: `app/Models/Kost.php` (add static `uniqueSlug`)
- Modify: `app/Http/Controllers/Manage/KostController.php` (use `Kost::uniqueSlug`)
- Test: `tests/Feature/PlanOrderTest.php`

**Interfaces:**
- Consumes: `PlanOrder`, `PlanOrderStatus`, `UserRole::Manager`, `AccountActivation`.
- Produces:
  - `PlanOrderApproval::approve(PlanOrder $order, User $reviewer): ?array` returning `['order' => PlanOrder, 'token' => string, 'expires_at' => \Carbon\CarbonInterface]`, or `null` when the order is already approved.
  - `AccountActivationService::issue(User $user): string` (raw token).
  - `Kost::uniqueSlug(string $name): string` static.
  - `PUT /admin/orders/{order}/approve` → `admin.orders.approve`.
  - `PlanOrderApprovedMail(PlanOrder $order, string $token, \Carbon\CarbonInterface $expiresAt)`.

- [ ] **Step 1: Write the failing approval tests**

```php
public function test_approval_creates_manager_kost_activation_and_sends_email(): void
{
    Mail::fake();
    $admin = User::factory()->create(['role' => 'super_admin']);
    $order = /* submitted order with email siti@example.test */;

    $this->actingAs($admin)
        ->put("/admin/orders/{$order->id}/approve")
        ->assertRedirect("/admin/orders/{$order->id}");

    $manager = User::where('email', 'siti@example.test')->firstOrFail();
    $this->assertSame(UserRole::Manager, $manager->role);
    $this->assertNotNull($manager->kosts()->first());

    $order->refresh();
    $this->assertSame(PlanOrderStatus::Approved, $order->status);
    $this->assertSame($manager->id, $order->user_id);
    $this->assertNotNull($order->kost_id);
    $this->assertDatabaseHas('kost_managers', [
        'kost_id' => $order->kost_id,
        'user_id' => $manager->id,
    ]);
    $this->assertDatabaseCount('account_activations', 1);
    Mail::assertSent(PlanOrderApprovedMail::class);
}

public function test_double_approval_does_not_duplicate_user_or_kost(): void
{
    // approve twice
    $this->assertSame(1, User::where('email', 'siti@example.test')->count());
    $this->assertSame(1, Kost::where('name', 'Kos Melati')->count());
    $this->assertSame(1, AccountActivation::count());
}

public function test_approval_refuses_existing_email_without_changing_account(): void
{
    $existing = User::factory()->create([
        'email' => 'siti@example.test',
        'role' => 'resident',
        'password' => 'SandiLama123',
    ]);
    $oldHash = $existing->password;
    $order = /* submitted order with same email */;

    $this->actingAs($admin)
        ->put("/admin/orders/{$order->id}/approve")
        ->assertSessionHasErrors('email');

    $this->assertSame($oldHash, $existing->fresh()->password);
    $this->assertSame(UserRole::Resident, $existing->fresh()->role);
    $this->assertSame(PlanOrderStatus::Submitted, $order->fresh()->status);
    $this->assertNull($order->fresh()->user_id);
}
```

- [ ] **Step 2: Run them to verify they fail**

Run: `php artisan test --filter=test_approval_creates_manager_kost_activation_and_sends_email`
Expected: FAIL with 404.

- [ ] **Step 3: Add `Kost::uniqueSlug` and reuse it**

Move the slug loop from `Manage\KostController::uniqueSlug` into:

```php
public static function uniqueSlug(string $name): string
{
    // Str::slug($name) ?: 'kos', then suffix -2, -3, ... until unique
}
```

Update `Manage\KostController@store` to call `Kost::uniqueSlug($data['name'])`. Run `php artisan test --filter=ManageKostTest` after this change.

- [ ] **Step 4: Implement `AccountActivationService::issue`**

```php
public function issue(User $user): string
{
    AccountActivation::query()
        ->where('user_id', $user->id)
        ->whereNull('used_at')
        ->update(['used_at' => now()]);

    $raw = Str::random(64);

    AccountActivation::create([
        'user_id' => $user->id,
        'token_hash' => hash('sha256', $raw),
        'expires_at' => now()->addDays((int) config('kelola.activation_expire_days')),
    ]);

    return $raw;
}
```

Also add `find(string $raw): ?AccountActivation` that looks up by `hash('sha256', $raw)` with `user` loaded.

- [ ] **Step 5: Implement `PlanOrderApproval::approve`**

Inside `DB::transaction`:

1. Lock the order with `PlanOrder::query()->whereKey($order->id)->lockForUpdate()->firstOrFail()`.
2. If status is `Approved`, return `null`.
3. If status is not `Submitted`, throw `ValidationException::withMessages(['order' => 'Pesanan belum memiliki bukti pembayaran.'])`.
4. If `User::whereRaw('LOWER(email) = ?', [Str::lower($order->email)])->exists()`, throw `ValidationException::withMessages(['email' => 'Email ini sudah dipakai akun lain. Selesaikan manual.'])`. The lower-case comparison keeps SQLite tests and MySQL production behavior aligned.
5. Create the manager:

```php
$user = User::create([
    'name' => $order->full_name,
    'email' => $order->email,
    'password' => Str::random(40),
    'role' => UserRole::Manager,
]);
```

If the unique `users.email` constraint still throws because of a race, catch `Illuminate\Database\QueryException` around the transaction and rethrow it as a validation error on `email`; never fall back to updating the existing account.

6. Create the kos:

```php
$kost = Kost::create([
    'name' => $order->kost_name,
    'slug' => Kost::uniqueSlug($order->kost_name),
    'address' => $order->kost_address,
    'gender_policy' => 'mixed',
    'is_public' => false,
]);
$kost->managers()->attach($user);
```

7. Update the order: `status => Approved`, `reviewed_by`, `reviewed_at => now()`, `reject_reason => null`, `user_id`, `kost_id`.
8. `$token = app(AccountActivationService::class)->issue($user);`
9. Return `['order' => $locked->refresh(), 'token' => $token, 'expires_at' => now()->addDays((int) config('kelola.activation_expire_days'))]`.

`approve` must never update an existing user. It only creates a new one after the email check.

- [ ] **Step 6: Add the approve endpoint**

In `Admin\PlanOrderController`:

```php
public function approve(Request $request, PlanOrder $order, PlanOrderApproval $approval): RedirectResponse
```

Do not add a mailer service. Import `Illuminate\Http\Request`, `Illuminate\Support\Facades\Mail`, and `App\Mail\PlanOrderApprovedMail`, then send the mailable directly:

```php
try {
    Mail::to($result['order']->email)->send(
        new PlanOrderApprovedMail($result['order'], $result['token'], $result['expires_at'])
    );
} catch (\Throwable $exception) {
    report($exception);

    return redirect()
        ->route('admin.orders.show', $order)
        ->with('warning', 'Pesanan disetujui, tetapi email aktivasi gagal dikirim. Gunakan kirim ulang.');
}
```

Controller flow:

- call `$result = $approval->approve($order, $request->user());`
- if `$result === null`, redirect back with `Pesanan ini sudah disetujui.`;
- send `PlanOrderApprovedMail` in a `try/catch`; on failure redirect with a warning and keep the approved status;
- on success redirect with `Pesanan disetujui. Email aktivasi dikirim ke {email}.`

Add the route inside the super-admin group:

```php
Route::put('orders/{order}/approve', [AdminPlanOrderController::class, 'approve'])->name('orders.approve');
```

- [ ] **Step 7: Create the approved email**

`PlanOrderApprovedMail` subject `Pembayaran disetujui — aktivasi akun Kelola Kos`. The view includes:

- greeting and order code;
- plan, amount, kos name;
- activation button `url('/aktivasi/'.$token)`;
- expiry text `Tautan berlaku sampai {{ $expiresAt->format('d/m/Y H:i') }}`;
- instruction that the recipient creates their own password;
- no password value anywhere.

- [ ] **Step 8: Add the approve button to the detail view**

Replace the placeholder note with a form:

```blade
<form method="POST" action="{{ route('admin.orders.approve', $order) }}">
    @csrf
    @method('PUT')
    <button type="submit" class="btn btn-primary">Setujui dan buat akun</button>
</form>
```

Show it only when `$order->status === \App\Enums\PlanOrderStatus::Submitted`. For an approved order show the manager email and kos name instead.

- [ ] **Step 9: Run the focused tests**

Run: `php artisan test --filter=PlanOrderTest`
Expected: PASS.

Run: `php artisan test --filter=ManageKostTest`
Expected: PASS after the slug refactor.

- [ ] **Step 10: Commit**

```bash
git add app/Services/PlanOrderApproval.php app/Services/AccountActivationService.php app/Mail/PlanOrderApprovedMail.php resources/views/emails/plan-order-approved.blade.php app/Http/Controllers/Admin/PlanOrderController.php resources/views/admin/orders/show.blade.php app/Models/Kost.php app/Http/Controllers/Manage/KostController.php routes/web.php tests/Feature/PlanOrderTest.php
git commit -m "feat(order): persetujuan membuat akun, kos, dan email aktivasi"
```

---

## Task 11: Activation Page and Per-Kost Subscription Start

**Files:**
- Create: `app/Http/Controllers/Auth/ActivationController.php`
- Create: `app/Services/KostSubscriptionService.php`
- Create: `resources/views/auth/activate.blade.php`
- Modify: `app/Services/AccountActivationService.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/AccountActivationTest.php` (create)

**Interfaces:**
- Consumes: `AccountActivationService::find()`, `AccountActivation::isUsable()`, `PlanOrder`, `KostSubscriptionService`.
- Produces:
  - `GET /aktivasi/{token}` → `activation.edit`
  - `POST /aktivasi/{token}` → `activation.update` (`throttle:6,1`)
  - `KostSubscriptionService::startForOrder(PlanOrder $order): KostSubscription`
  - `AccountActivationService::consume(AccountActivation $activation, string $password): void`

- [ ] **Step 1: Write the failing activation tests**

```php
public function test_activation_sets_password_verifies_email_and_starts_subscription(): void
{
    $kost = /* create kost */;
    $manager = User::factory()->create([
        'role' => 'manager',
        'email' => 'siti@example.test',
        'email_verified_at' => null,
    ]);
    $manager->kosts()->attach($kost);

    $order = PlanOrder::create([
        'code' => Str::random(32),
        'plan_months' => 3,
        'plan_label' => '3 bulan',
        'amount' => 450000,
        /* required customer fields */
        'status' => 'approved',
        'user_id' => $manager->id,
        'kost_id' => $kost->id,
    ]);

    $raw = app(AccountActivationService::class)->issue($manager);

    $this->post("/aktivasi/{$raw}", [
        'password' => 'SandiBaru123',
        'password_confirmation' => 'SandiBaru123',
    ])->assertRedirect('/login');

    $this->assertTrue(Hash::check('SandiBaru123', $manager->fresh()->password));
    $this->assertNotNull($manager->fresh()->email_verified_at);

    $subscription = $kost->currentSubscription();
    $this->assertNotNull($subscription);
    $this->assertSame(today()->toDateString(), $subscription->starts_on->toDateString());
    $this->assertSame(today()->addMonthsNoOverflow(3)->subDay()->toDateString(), $subscription->ends_on->toDateString());
}

public function test_activation_token_is_single_use_and_expires(): void
{
    $raw = app(AccountActivationService::class)->issue($manager);

    $this->post("/aktivasi/{$raw}", [
        'password' => 'SandiBaru123',
        'password_confirmation' => 'SandiBaru123',
    ])->assertRedirect('/login');

    $this->post("/aktivasi/{$raw}", [
        'password' => 'SandiLain123',
        'password_confirmation' => 'SandiLain123',
    ])->assertNotFound();

    $expiredRaw = app(AccountActivationService::class)->issue($manager);
    AccountActivation::where('user_id', $manager->id)->latest('id')->first()
        ->update(['expires_at' => now()->subDay()]);

    $this->get("/aktivasi/{$expiredRaw}")->assertNotFound();
}

public function test_renewal_starts_after_current_subscription_ends(): void
{
    $current = KostSubscription::create([
        'kost_id' => $kost->id,
        'plan_months' => 3,
        'starts_on' => today()->subMonth(),
        'ends_on' => today()->addDays(10),
        'status' => 'active',
    ]);

    // approved order + activation
    $subscription = $kost->fresh()->currentSubscription();

    $this->assertSame(today()->addDays(11)->toDateString(), $subscription->starts_on->toDateString());
    $this->assertSame(SubscriptionStatus::Expired, $current->fresh()->status);
}
```

- [ ] **Step 2: Run them to verify they fail**

Run: `php artisan test --filter=test_activation_sets_password_verifies_email_and_starts_subscription`
Expected: FAIL with 404.

- [ ] **Step 3: Add activation routes**

Before the `guest` group:

```php
Route::get('/aktivasi/{token}', [ActivationController::class, 'edit'])->name('activation.edit');
Route::post('/aktivasi/{token}', [ActivationController::class, 'update'])
    ->middleware('throttle:6,1')
    ->name('activation.update');
```

- [ ] **Step 4: Implement `KostSubscriptionService::startForOrder`**

```php
public function startForOrder(PlanOrder $order): KostSubscription
{
    if ($order->subscription()->exists()) {
        return $order->subscription()->first();
    }

    $kost = $order->kost;
    abort_if($kost === null, 404);

    $startsOn = today();
    $latest = $kost->subscriptions()->orderByDesc('ends_on')->first();

    if ($latest !== null && $latest->ends_on->gte(today())) {
        $startsOn = $latest->ends_on->copy()->addDay();
        $latest->update(['status' => SubscriptionStatus::Expired]);
    }

    $endsOn = $startsOn->copy()->addMonthsNoOverflow($order->plan_months)->subDay();

    return $kost->subscriptions()->create([
        'plan_order_id' => $order->id,
        'plan_months' => $order->plan_months,
        'starts_on' => $startsOn,
        'ends_on' => $endsOn,
        'status' => SubscriptionStatus::Active,
    ]);
}
```

- [ ] **Step 5: Implement `consume` and the activation controller**

`AccountActivationService::consume(AccountActivation $activation, string $password): void` updates the user password and `email_verified_at`, then sets `used_at`.

`ActivationController@edit(string $token)`:

- `$activation = app(AccountActivationService::class)->find($token);`
- `abort_unless($activation !== null && $activation->isUsable(), 404);`
- return `view('auth.activate', ['token' => $token, 'email' => $activation->user->email]);`

`ActivationController@update(Request $request, string $token)`:

- find and validate usability again;
- validate `password` with `['required', 'string', 'confirmed', Password::min(10)->letters()->numbers()]`;
- inside `DB::transaction`: lock the activation row, recheck `isUsable()`, call `consume()`, then find the latest approved order for `$activation->user_id` with `whereDoesntHave('subscription')` and call `KostSubscriptionService::startForOrder($order)`;
- redirect to `route('login')` with `Akun aktif. Silakan masuk dengan sandi baru.`

- [ ] **Step 6: Create the activation view**

`auth/activate.blade.php` uses `x-layout`, shows the email and a password + confirmation form, posts to `route('activation.update', $token)`, and includes `@csrf`. Copy mentions `Minimal 10 karakter, ada huruf dan angka.`

- [ ] **Step 7: Run the focused tests**

Run: `php artisan test --filter=AccountActivationTest`
Expected: PASS.

- [ ] **Step 8: Run the login regression**

Run: `php artisan test --filter=AuthTest`
Expected: PASS.

- [ ] **Step 9: Commit**

```bash
git add app/Http/Controllers/Auth/ActivationController.php app/Services/KostSubscriptionService.php app/Services/AccountActivationService.php resources/views/auth/activate.blade.php routes/web.php tests/Feature/AccountActivationTest.php
git commit -m "feat(activation): sandi baru, token sekali pakai, dan langganan per kos"
```

---

## Task 12: Reject Order and Resend Activation Email

**Files:**
- Create: `app/Mail/PlanOrderRejectedMail.php`
- Create: `resources/views/emails/plan-order-rejected.blade.php`
- Modify: `app/Services/PlanOrderApproval.php`
- Modify: `app/Http/Controllers/Admin/PlanOrderController.php`
- Modify: `resources/views/admin/orders/show.blade.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/PlanOrderTest.php`

**Interfaces:**
- Consumes: existing approval service and mail setup.
- Produces:
  - `PlanOrderApproval::reject(PlanOrder $order, User $reviewer, string $reason): void`
  - `PlanOrderApproval::resend(PlanOrder $order): array` returning `['order' => PlanOrder, 'token' => string, 'expires_at' => CarbonInterface]`
  - `PUT /admin/orders/{order}/reject` → `admin.orders.reject`
  - `POST /admin/orders/{order}/resend` → `admin.orders.resend`

- [ ] **Step 1: Write the failing tests**

```php
public function test_reject_saves_reason_and_allows_new_proof(): void
{
    Mail::fake();
    $admin = User::factory()->create(['role' => 'super_admin']);
    $order = /* submitted order */;

    $this->actingAs($admin)->put("/admin/orders/{$order->id}/reject", [
        'reject_reason' => 'Nominal belum sesuai.',
    ])->assertRedirect("/admin/orders/{$order->id}");

    $order->refresh();
    $this->assertSame(PlanOrderStatus::Rejected, $order->status);
    $this->assertSame('Nominal belum sesuai.', $order->reject_reason);
    $this->assertNull($order->user_id);
    Mail::assertSent(PlanOrderRejectedMail::class);
}

public function test_resend_replaces_activation_token(): void
{
    Mail::fake();
    $admin = User::factory()->create(['role' => 'super_admin']);
    $order = /* approved order with activation */;
    $oldToken = app(AccountActivationService::class)->issue($order->user);

    $this->actingAs($admin)
        ->post("/admin/orders/{$order->id}/resend")
        ->assertRedirect("/admin/orders/{$order->id}");

    $this->get("/aktivasi/{$oldToken}")->assertNotFound();
    Mail::assertSent(PlanOrderApprovedMail::class);
}
```

- [ ] **Step 2: Run them to verify they fail**

Run: `php artisan test --filter=test_reject_saves_reason_and_allows_new_proof`
Expected: FAIL with 404.

- [ ] **Step 3: Implement reject**

`PlanOrderApproval::reject` runs in a transaction with `lockForUpdate`:

- if status is not `Submitted`, throw `ValidationException::withMessages(['order' => 'Pesanan ini sudah ditinjau.'])`;
- update `status => Rejected`, `reject_reason`, `reviewed_by`, `reviewed_at => now()`;
- never create a user or kos.

Controller validates `reject_reason => required|string|max:255`, calls the service, sends `PlanOrderRejectedMail` in `try/catch`, redirects with status or warning.

- [ ] **Step 4: Implement resend**

`PlanOrderApproval::resend`:

- abort 404 unless status is `Approved` and `user_id` is set;
- call `AccountActivationService::issue($order->user)`;
- return raw token and expiry.

Controller sends `PlanOrderApprovedMail` in `try/catch`; on failure redirect with warning. A resend must not create a new user, kos, or subscription.

- [ ] **Step 5: Create the rejected email and detail buttons**

`PlanOrderRejectedMail` subject `Pembayaran pesanan ditolak — {plan_label}`. The view shows the reason, order code, amount, and a button back to `url('/pesanan/'.$order->code)` to upload a new proof.

In `admin/orders/show.blade.php`:

- show reject form only for `Submitted`, with a required `reject_reason` textarea/input and `@method('PUT')`;
- show resend form only for `Approved`, with `@csrf` and `POST` to `admin.orders.resend`;
- show the rejection reason and reviewed-at text.

- [ ] **Step 6: Run the focused tests**

Run: `php artisan test --filter=PlanOrderTest`
Expected: PASS.

- [ ] **Step 7: Commit**

```bash
git add app/Mail/PlanOrderRejectedMail.php resources/views/emails/plan-order-rejected.blade.php app/Services/PlanOrderApproval.php app/Http/Controllers/Admin/PlanOrderController.php resources/views/admin/orders/show.blade.php routes/web.php tests/Feature/PlanOrderTest.php
git commit -m "feat(order): penolakan beralasan dan kirim ulang email aktivasi"
```

---

## Task 13: Subscription Status Display, Admin Kost List, and Local Example Channel

**Files:**
- Modify: `resources/views/manage/kosts/show.blade.php`
- Modify: `app/Http/Controllers/Manage/KostController.php`
- Modify: `resources/views/manage/home.blade.php`
- Modify: `app/Http/Controllers/Manage/ManageHomeController.php`
- Create: `app/Http/Controllers/Admin/KostController.php`
- Create: `resources/views/admin/kosts/index.blade.php`
- Modify: `resources/views/admin/partials/nav.blade.php`
- Modify: `routes/web.php`
- Modify: `database/seeders/DatabaseSeeder.php`
- Test: `tests/Feature/SubscriptionDisplayTest.php` (create)

**Interfaces:**
- Consumes: `Kost::currentSubscription()`, `Kost::latestSubscription()`, `SubscriptionStatus`.
- Produces route `GET /admin/kosts` → `admin.kosts.index`; controller `Admin\KostController@index(): View`.

- [ ] **Step 1: Write the failing tests**

```php
private function kostWithManager(): Kost
{
    $manager = User::factory()->create(['role' => 'manager']);
    $kost = Kost::create([
        'name' => 'Kos Melati',
        'slug' => 'kos-melati-'.uniqid(),
        'address' => 'Jl. Melati 1',
        'gender_policy' => 'mixed',
        'is_public' => true,
    ]);
    $kost->managers()->attach($manager);

    return $kost;
}

public function test_manager_sees_subscription_end_and_expiry_reminder(): void
{
    $kost = $this->kostWithManager();
    $manager = $kost->managers->first();

    KostSubscription::create([
        'kost_id' => $kost->id,
        'plan_months' => 3,
        'starts_on' => today()->subMonths(2),
        'ends_on' => today()->addDays(10),
        'status' => 'active',
    ]);

    $this->actingAs($manager)
        ->get("/manage/kosts/{$kost->id}")
        ->assertOk()
        ->assertSee('Aktif sampai')
        ->assertSee(today()->addDays(10)->format('d/m/Y'))
        ->assertSee('Segera berakhir');
}

public function test_expired_subscription_does_not_block_access(): void
{
    $kost = $this->kostWithManager();
    $manager = $kost->managers->first();

    KostSubscription::create([
        'kost_id' => $kost->id,
        'plan_months' => 3,
        'starts_on' => today()->subMonths(3),
        'ends_on' => today()->subDay(),
        'status' => 'active',
    ]);

    $this->actingAs($manager)
        ->get("/manage/kosts/{$kost->id}")
        ->assertOk()
        ->assertSee('Langganan berakhir');
}

public function test_super_admin_sees_kost_subscription_list(): void
{
    $admin = User::factory()->create(['role' => 'super_admin']);
    $kost = $this->kostWithManager();
    $manager = $kost->managers->first();

    KostSubscription::create([
        'kost_id' => $kost->id,
        'plan_months' => 3,
        'starts_on' => today()->subMonths(2),
        'ends_on' => today()->addDays(10),
        'status' => 'active',
    ]);

    $this->actingAs($admin)
        ->get('/admin/kosts')
        ->assertOk()
        ->assertSee($kost->name)
        ->assertSee(today()->addDays(10)->format('d/m/Y'));

    $this->actingAs($manager)->get('/admin/kosts')->assertForbidden();
}

public function test_two_managers_can_open_the_same_kost(): void
{
    $kost = $this->kostWithManager();
    $second = User::factory()->create(['role' => 'manager']);
    $kost->managers()->attach($second);

    $this->actingAs($second)
        ->get("/manage/kosts/{$kost->id}")
        ->assertOk()
        ->assertSee($kost->name);
}
```

- [ ] **Step 2: Run them to verify they fail**

Run: `php artisan test --filter=SubscriptionDisplayTest`
Expected: FAIL because the pages do not show subscription data and `/admin/kosts` does not exist.

- [ ] **Step 3: Show subscription on the manager kos page**

In `Manage\KostController@show`, pass:

```php
'subscription' => $kost->currentSubscription(),
'latestSubscription' => $kost->latestSubscription(),
```

Add a glass card after the stats:

- if `$subscription`: `Aktif sampai {{ $subscription->ends_on->format('d/m/Y') }}`;
- if `$subscription` ends within 30 days: chip `Segera berakhir`;
- if no current but `$latestSubscription`: chip `Langganan berakhir`, text with the last end date, and `Hubungi pemilik sistem untuk perpanjangan.`;
- if none: `Belum ada langganan aktif.`
- Never redirect or abort based on subscription state.

- [ ] **Step 4: Show subscription on the manager kos list**

`ManageHomeController@index` eager loads `kosts` with `subscriptions`. Each card in `manage/home.blade.php` shows the current end date or `Belum ada langganan`. Do not block access.

- [ ] **Step 5: Create the admin kos list**

Controller:

```php
public function index(): View
{
    return view('admin.kosts.index', [
        'kosts' => Kost::query()
            ->with(['managers', 'subscriptions'])
            ->orderBy('name')
            ->get(),
    ]);
}
```

View table: kos name, managers, current end date, status chip (`Aktif`, `Segera berakhir` when ≤30 days, `Berakhir`, `Belum ada langganan`). Add a `Hubungi` mailto link to the owner email for renewal.

Route inside the super-admin group:

```php
Route::get('kosts', [AdminKostController::class, 'index'])->name('kosts.index');
```

Add `Kos & langganan` to `admin/partials/nav.blade.php`.

- [ ] **Step 6: Seed an inactive example global channel**

In `DatabaseSeeder`, inside `if (app()->environment('local'))`, add an `updateOrCreate` for a global `PaymentChannel` with label `Contoh Transfer Bank`, `kost_id => null`, `is_active => false`, placeholder account number `0000000000`, and instructions `Kanal contoh. Aktifkan dan ganti data sebelum dipakai.`

This keeps the demo honest: no fake active payment destination is shipped.

- [ ] **Step 7: Run the focused tests**

Run: `php artisan test --filter=SubscriptionDisplayTest`
Expected: PASS.

- [ ] **Step 8: Run the full suite**

Run: `php artisan test`
Expected: all tests pass, including the original 99 tests.

- [ ] **Step 9: Commit**

```bash
git add app/Http/Controllers/Manage/KostController.php app/Http/Controllers/Manage/ManageHomeController.php resources/views/manage/kosts/show.blade.php resources/views/manage/home.blade.php app/Http/Controllers/Admin/KostController.php resources/views/admin/kosts/index.blade.php resources/views/admin/partials/nav.blade.php routes/web.php database/seeders/DatabaseSeeder.php tests/Feature/SubscriptionDisplayTest.php
git commit -m "feat(subscription): tampilkan masa aktif kos dan daftar langganan super admin"
```

---

## Final Verification

- [ ] **Step 1: Run the full test suite**

Run: `php artisan test`
Expected: no failures; total count is the original 99 plus the new tests.

- [ ] **Step 2: Build frontend assets**

Run: `npm run build`
Expected: Vite build completes without errors.

- [ ] **Step 3: Migrate and seed the local MySQL database**

Run: `php artisan migrate --force`
Expected: migrations `000009`–`000013` run successfully.

Run: `php artisan db:seed --force`
Expected: super admin exists and the inactive example channel is present in local.

- [ ] **Step 4: Check the routes**

Run: `php artisan route:list --path=pesan`, `php artisan route:list --path=pesanan`, `php artisan route:list --path=aktivasi`, `php artisan route:list --path=admin/orders`, `php artisan route:list --path=channels`
Expected: all public, admin, and manager channel routes are registered once.

- [ ] **Step 5: Manual smoke test**

1. Open `/` in light and dark mode; toggle the switch and reload; the choice persists.
2. Confirm the services, plans, FAQ, contact, and footer show values from `config/kelola.php`.
3. Activate the example global channel in `/admin/channels` and fill a real account.
4. Submit an order from `/pesan/3`.
5. Upload proof from the order status page.
6. Verify the super admin sees the badge and approves the order.
7. Open the activation link from the log mailer, set a password, and log in as the new manager.
8. Confirm the new kos shows its subscription end date and the manager can open it.
9. Create a manager payment channel and pay an invoice as a resident; confirm the manager sees the channel label.
10. Deactivate the channel and confirm the old payment still shows its label.

- [ ] **Step 6: Push**

```bash
git push origin main
```

Verify with `git ls-remote origin main` because PowerShell treats git stderr as an error.
