# Keamanan — Bukti Hardening

Dokumen ini mencatat cara uji, hasil, dan perbaikan untuk temuan pada Fase 10.
Semua bukti dapat diulang dengan `php artisan test --filter=SecurityHardeningTest`.

Hasil akhir: **99 tes lulus, 515 asersi** (`php artisan test`).

## Ringkasan kontrol

| Area | Kontrol | Bukti otomatis |
|---|---|---|
| Header | `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`, CSP, HSTS saat HTTPS | `test_responses_carry_baseline_security_headers`, `test_hsts_is_added_only_over_https` |
| Secret | `.env` diabaikan git; hanya `.env.example` kosong yang dilacak | Audit perintah di bawah |
| Berkas privat | KTP dan bukti bayar di `storage/app/private`, diunduh lewat kontroler berizin | `test_uploaded_proofs_live_on_the_private_disk_not_under_public`, `test_ktp_documents_are_private_and_only_visible_to_the_owner_or_kost_manager` |
| SQL injection | Validasi email + query parameter binding Eloquent | `test_sql_injection_payload_cannot_log_in` |
| XSS | Escaping Blade `{{ }}`, tanpa `{!! !!}` | `test_stored_xss_in_kost_name_is_escaped_on_the_public_page` |
| IDOR | Cek kepemilikan kos/penghuni, 404 untuk yang bukan haknya | `test_manager_cannot_touch_another_managers_kost`, `test_resident_cannot_read_another_residents_invoice_or_proof` |
| Sandi | Minimal 10 karakter, huruf dan angka, di-hash bcrypt | `test_weak_registration_password_is_rejected_and_passwords_are_hashed` |
| QR palsu | HMAC-SHA256 + `hash_equals`, tanda bukti lain ditolak | `test_forged_or_tampered_receipt_qr_is_rejected` |
| Rate limit | Login `throttle:5,1` | `test_repeated_failed_logins_are_rate_limited` |

## Skenario 1 — Header keamanan belum ada

**Cara uji.** Minta halaman beranda lalu periksa header respons.

```php
$response = $this->get('/');
$response->assertHeader('X-Content-Type-Options', 'nosniff');
$response->assertHeader('X-Frame-Options', 'DENY');
```

**Sebelum.** Respons tidak membawa satu pun header tersebut; tes gagal dengan
`Header [X-Content-Type-Options] not present on response`.

**Perbaikan.** `App\Http\Middleware\SecurityHeaders` dipasang global lewat
`bootstrap/app.php`. Isinya `X-Content-Type-Options: nosniff`,
`X-Frame-Options: DENY`, `Referrer-Policy`, `Permissions-Policy`, dan CSP yang
mengizinkan aset sendiri, gambar `data:` untuk QR, serta font Bunny. HSTS hanya
ditambahkan ketika request memakai HTTPS.

**Sesudah.** Kedua tes lulus. HSTS diuji lewat `$this->get('https://localhost/')`
dan tidak muncul pada request HTTP biasa.

## Skenario 2 — Secret di repo dan riwayat commit

**Cara uji.** Tanpa mencetak nilai rahasia:

```powershell
git check-ignore -v .env
git ls-files | Select-String '(^|/)\.env'
git log --all --pretty=format: --name-only --diff-filter=A | Sort-Object -Unique | Select-String '(^|/)\.env'
git grep -l -E 'BEGIN [A-Z ]*PRIVATE KEY|AKIA[0-9A-Z]{16}|sk_live_|ghp_[A-Za-z0-9]{36}|xox[baprs]-'
git log --all --oneline -- .env
```

**Hasil.** `.env` diabaikan oleh `.gitignore` baris 3. Hanya `.env.example` yang
pernah dilacak; `.env` tidak pernah masuk riwayat. Tidak ada private key, token
GitHub, token Slack, atau kredensial cloud di pohon berkas maupun riwayat.
Pencarian penugasan non-kosong hanya menemukan `.env.example`
(`MAIL_PASSWORD=null`, nilai contoh, bukan rahasia). `APP_KEY`,
`SUPER_ADMIN_PASSWORD`, dan `RECEIPT_HMAC_KEY` di `.env.example` dibiarkan kosong.

**Catatan produksi.** Isi `.env` di server, jangan di repo:
`APP_KEY`, kredensial database/mail, `SUPER_ADMIN_*`, `RECEIPT_HMAC_KEY`,
`SESSION_SECURE_COOKIE=true`, `SESSION_ENCRYPT=true`, dan `APP_DEBUG=false`.

## Skenario 3 — Foto bukti dan KTP bisa terekspos publik

**Cara uji.**

```php
Storage::disk('local')->assertExists($payment->proof_path);
$this->assertStringContainsString('storage/app/private', config('filesystems.disks.local.root'));
$this->assertFileDoesNotExist(public_path($payment->proof_path));
```

**Sebelum.** Risiko: unggahan disimpan di disk yang dapat diakses langsung lewat
URL. Berkas kini berada di disk `local` dengan root `storage/app/private`, di
luar `public/`.

**Perbaikan dan verifikasi.**
- Bukti bayar disimpan di `payment-proofs/{kost_id}/` pada disk privat.
- KTP dan berkas penghuni disimpan di `resident-files/{kost_id}/`.
- Unduhan hanya lewat `Resident\DocumentController` dan
  `Resident\PaymentController@proof`, yang memeriksa pemilik atau pengelola kos.
- Rute pengelola baru `manage/kosts/{kost}/documents/{fieldValue}` dibatasi
  `kost.owner` dan mencocokkan `resident.kost_id`; pengelola kos lain mendapat 404.
- Jenis berkas dibatasi `jpg,jpeg,png,pdf` dengan ukuran maksimal (KTP 2 MB,
  bukti 4 MB).

**Sesudah.** Tes membuktikan berkas ada di disk privat, tidak ada di
`public/`, pemilik bisa mengunduh, penghuni lain 404, pengelola pemilik kos bisa
mengunduh, pengelola lain 404.

## Skenario 4 — SQL injection pada login

**Cara uji.**

```php
$this->post('/login', [
    'email' => "' OR 1=1 --",
    'password' => "' OR 1=1 --",
])->assertSessionHasErrors('email');
$this->assertGuest();
```

**Hasil.** Validasi `email` menolak payload sebelum query dijalankan. Login tetap
memakai `Auth::attempt` dengan parameter binding, bukan string SQL yang
disusun manual. Tidak ada error 500 dan sesi tidak berubah menjadi terautentikasi.

**Tambahan.** Lima percobaan gagal diikuti percobaan keenam menghasilkan HTTP
429 dari `throttle:5,1`, sehingga tebakan sandi tidak bisa dilakukan tanpa batas.

## Skenario 5 — XSS tersimpan pada nama kos

**Cara uji.** Buat kos bernama `<script>alert('xss')</script>`, buka halaman
publiknya, lalu pastikan tag mentah tidak muncul.

```php
$response->assertDontSee($payload, false);
$response->assertSee('&lt;script&gt;alert(&#039;xss&#039;)&lt;/script&gt;', false);
```

**Hasil.** Blade meng-escape keluaran `{{ }}`. Audit view tidak menemukan
`{!! !!}`, `innerHTML`, atau `document.write`. Tes lulus: payload tampil sebagai
teks, bukan skrip.

## Skenario 6 — IDOR lintas kos dan lintas penghuni

**Cara uji.**

```php
$this->actingAs($managerB)->get("/manage/kosts/{$kostA->id}/rooms")->assertNotFound();
$this->actingAs($other)->get("/resident/invoices/{$invoice->id}")->assertNotFound();
$this->actingAs($other)->get("/resident/payments/{$payment->id}/proof")->assertNotFound();
```

**Hasil.** Middleware `kost.owner` mengembalikan 404 untuk kos yang tidak dikelola.
Kontroler penghuni membandingkan `resident.user_id` dengan `auth()->id()` dan
mengembalikan 404, bukan 403 yang membocorkan keberadaan data. Impor dan laporan
memakai pola yang sama (`ImportController::ensureBelongs`, query `kost->invoices()`),
sudah diuji pada `ImportReportTest`.

**Perbaikan tambahan.** Dokumen KTP sebelumnya hanya punya rute di grup
`role:resident` sehingga pengelola mendapat 403 meski kontroler menyiapkan izin
pengelola. Ditambahkan rute pengelola yang eksplisit dan terikat kos.

## Skenario 7 — Sandi lemah dan penyimpanan sandi

**Cara uji.** Daftar dengan `pendek1` lalu dengan `RahasiaKuat123`.

**Hasil.** Pendaftaran pertama gagal pada validasi `password`
(`Password::min(10)->letters()->numbers()`), tidak ada user yang dibuat. Yang
kedua berhasil, nilai kolom `password` tidak sama dengan teks asli, dan
`Hash::check` membuktikan hash bcrypt cocok. Penggantian sandi memakai aturan
yang sama. Login tidak pernah mencatat sandi ke log.

## Skenario 8 — QR bukti palsu atau dipakai ulang

**Cara uji.**

```php
$this->get('/bukti/'.$receipt->public_code.'?sig=palsu')->assertNotFound();
$this->get('/bukti/'.$receipt->public_code.'?sig='.$otherReceipt->signature)->assertNotFound();
$this->get('/bukti/'.$receipt->public_code.'?sig='.$receipt->signature)->assertOk();
```

**Hasil.** Tanda dihitung ulang dengan
`hash_hmac('sha256', public_code.'|'.payment_id, RECEIPT_HMAC_KEY)` dan
dibandingkan memakai `hash_equals`. Tanda palsu dan tanda milik bukti lain
ditolak 404. Scan pengelola juga menolak bukti milik kos lain dan tidak
menampilkan transaksi. Halaman bukti yang sah tetap terbuka.

## Skenario 9 — CSRF dan sesi

**Verifikasi.** Middleware `ValidateCsrfToken` aktif pada grup `web` (bawaan
Laravel); semua formulir memakai `@csrf`. Pengujian fitur menonaktifkan CSRF
secara otomatis, jadi keberadaannya diverifikasi dari konfigurasi dan view,
bukan dari tes serangan.

Login memanggil `session()->regenerate()`; logout memanggil
`invalidate()` dan `regenerateToken()`. Cookie sesi `http_only=true` dan
`same_site=lax` secara bawaan. Untuk produksi HTTPS set
`SESSION_SECURE_COOKIE=true` dan `SESSION_ENCRYPT=true`.

## Cara mengulang

```powershell
php artisan test --filter=SecurityHardeningTest
php artisan test
```

Jika ada tes yang gagal, jangan menganggap kontrol keamanan berlaku sampai
kegagalan dijelaskan dan tes kembali lulus.
