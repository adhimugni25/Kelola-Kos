# Deploy Otomatis ke Hostinger — Design

Tanggal: 2026-11-12
Status: disetujui 2026-11-12. Implementasi dan setup hosting dijadwalkan
13-14 November 2026, setelah paket hosting aktif.

## Tujuan

Setiap perubahan yang di-merge ke branch `main` otomatis ter-deploy ke
`https://KelolaKos.site`, termasuk:

- kode aplikasi (controller, view, route),
- dependency Composer,
- asset hasil build Vite (`public/build`),
- migrasi database baru.

Alurnya: kerja di branch `feat/...` atau `fix/...` → push → merge ke `main`
setelah disetujui → GitHub Actions menjalankan test, build, deploy, dan
migrasi.

## Non-goals

- Zero-downtime deployment (shared hosting tidak mendukung rilis atomik).
- Rollback database otomatis saat deploy gagal.
- Staging / multi-environment.
- VPS atau queue worker permanen.

## Konstrain

- Paket **Hostinger Premium** (bulanan). Paket Single tidak punya SSH/rsync,
  jadi tidak bisa dipakai.
- PHP 8.3+ di web dan CLI, MySQL, SSH port `65002`, `rsync` tersedia.
- Laravel 13, Vite, `QUEUE_CONNECTION=database`, scheduler butuh cron.
- `vendor/` dan `public/build/` tidak di-commit (lihat `.gitignore`).
- Aturan kerja: deploy hanya dari `main`; branch fitur tidak pernah deploy.

## Pendekatan

| Jalur | Isi | Keputusan |
|---|---|---|
| **A. GitHub Actions + rsync/SSH** | Build di runner, kirim lewat rsync, jalankan Artisan di server | **Dipilih** |
| B. Git auto-deploy bawaan Hostinger | Hostinger tarik file dari repo, tanpa build step | Ditolak: tidak ada `composer install`, `npm run build`, atau `migrate` |
| C. VPS | Kontrol penuh, worker permanen | Ditolak: biaya dan beban operasional tidak sepadan |

Jalur A dipilih karena memenuhi syarat "fitur baru otomatis terupdate",
termasuk perubahan skema database, tanpa meng-commit `vendor` atau asset
hasil build.

## Keputusan Desain

1. **Branch deploy:** `main`. Push ke branch lain hanya menjalankan test,
   tidak deploy.
2. **Build di GitHub runner**, bukan di hosting:
   - `composer install --no-dev --optimize-autoloader`
   - `npm ci && npm run build`
   - `vendor/` dan `public/build/` ikut dikirim. Ini menghindari masalah
     Composer/memory/PHP CLI yang sering muncul di shared hosting.
3. **Layout di server:**
   - Aplikasi: `/home/<user>/domains/kelolakos.site/app`
   - `public_html` dibuat sebagai symlink ke `app/public` (sekali saja).
   - Fallback bila symlink ditolak: aplikasi di dalam `public_html` dan
     `.htaccess` root me-rewrite ke `public/`.
4. **Rsync mengecualikan** `.env`, `storage/`, `bootstrap/cache/*.php`,
   `.git/`, `.github/`, `node_modules/`, `tests/`, `docs/`, `*.sqlite`,
   `public/hot`, `public/storage`. `storage/` wajib dikecualikan agar bukti
   transfer dan file upload tidak terhapus oleh `--delete`.
5. **Post-deploy di server** (satu skrip SSH):
   - `artisan down --retry=15` lalu `artisan up`
   - `artisan migrate --force`
   - `artisan optimize` (config/route/view cache; kalau route cache tidak
     kompatibel, turun ke config + view cache)
   - `artisan storage:link`
   - `artisan queue:restart`
6. **PHP CLI di server** dipanggil eksplisit lewat `/opt/alt/php83/usr/bin/php`
   (disimpan di secret `SSH_PHP_BIN`) karena PHP di shell SSH bisa berbeda
   dari PHP website.
7. **Test gate:** job `test` (`php artisan test`) harus lulus sebelum job
   `deploy` jalan.
8. **Migrasi berjalan otomatis.** Rollback = revert commit lalu push ulang.
   Migrasi tidak di-rollback otomatis; backup mingguan Hostinger dipakai
   sebagai jaring pengaman.
9. **Cron di hPanel** (setup manual, sekali):
   - tiap menit: `schedule:run`
   - tiap menit: `queue:work --stop-when-empty --max-time=50`
10. **Secrets GitHub:** `SSH_HOST`, `SSH_PORT`, `SSH_USER`,
    `SSH_PRIVATE_KEY`, `DEPLOY_PATH`, `SSH_PHP_BIN`.

## Setup Manual Sekali

1. Beli Premium bulanan, pasang domain `KelolaKos.site`, aktifkan SSL.
2. Set PHP website ke 8.3.
3. Buat database MySQL + user, catat kredensial.
4. Buat direktori `app`, isi `.env` production (`APP_ENV=production`,
   `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`, kredensial DB, mail),
   lalu `artisan key:generate`.
5. Buat folder `storage/framework/{cache,sessions,views}` dan `storage/logs`,
   set permission `775`.
6. Jadikan `public_html` symlink ke `app/public`.
7. Generate SSH key, pasang public key di hPanel, isi secrets GitHub.
8. Tambah dua cron job di hPanel.
9. Jalankan workflow sekali lewat `workflow_dispatch`, cek situs.
10. Buat akun super admin production (tanpa menaruh password di repo).

## Risiko dan Mitigasi

| Risiko | Mitigasi |
|---|---|
| `rsync --delete` menghapus bukti transfer/upload | `storage/` dikecualikan; uji `--dry-run` sebelum deploy pertama |
| Migrasi destruktif langsung jalan | Review migrasi di PR; backup mingguan; `down`/`up` membatasi jendela |
| Symlink `public_html` tidak diizinkan | Fallback `.htaccess` rewrite ke `public/` |
| PHP CLI server lebih lama dari PHP website | Panggil binary eksplisit dari secret `SSH_PHP_BIN` |
| Harga paket bulanan lebih mahal dari promo | Estimasi Rp110–120 ribu/bulan + PPN; cek biaya setup saat checkout |
| Merge ke `main` langsung production | Branch protection / review sebelum merge |

## Verifikasi

- `php artisan test` dan `npm run build` hijau di lokal dan di CI.
- Deploy pertama sukses dan halaman login tampil.
- Perubahan kecil (misal teks di halaman login) di branch → merge → situs
  berubah tanpa langkah manual.
- Satu migrasi uji (tabel sementara) terbukti jalan otomatis, lalu dihapus.
- Upload bukti transfer lama tidak hilang setelah deploy berikutnya.

## Yang Diserahkan ke Builder

- Nama persis file workflow dan skrip deploy.
- Isi `.htaccess` fallback.
- Perintah cron lengkap dengan path user.
- Urutan langkah setup yang bisa diikuti tanpa menebak.
