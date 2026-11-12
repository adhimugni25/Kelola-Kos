# KelolaKos

Aplikasi manajemen kos multi-tenant berbasis Laravel. Satu aplikasi melayani banyak kos. Pengelola mengurus kos yang menjadi tanggung jawabnya, penghuni hanya mengakses data miliknya, dan super admin mengelola akun pengelola.

Proyek ini dibuat untuk tugas mata kuliah Cyber Security. Fitur dan catatan keamanan di bawah merangkum implementasi saat ini, bukan klaim bahwa aplikasi telah di-deploy atau lulus pengujian keamanan.

## Fitur

### Publik
- Landing page, daftar kos yang tampil untuk publik, dan halaman detail kos.
- Registrasi penghuni, pemesanan paket, unggah bukti pesanan, serta aktivasi akun.

### Penghuni
- Memesan kamar dan memilih layanan yang tersedia.
- Melihat tagihan dan bukti pembayaran.
- Mengirim bukti pembayaran dan mengelola langganan pribadi.

### Pengelola
- Mengelola kos, kamar, fasilitas, layanan, penghuni, dan kanal pembayaran.
- Meninjau pembayaran, mengirim ulang pemberitahuan, serta memindai QR pembayaran.
- Melihat laporan dan mengekspor data ke CSV.
- Mengimpor data kamar, penghuni, dan tagihan melalui CSV atau XLSX.
- Mengelola data lokasi kos dan melihat peta mitra.

### Super admin
- Mengelola akun pengelola, melihat daftar kos, dan mengelola kanal pembayaran serta pesanan paket.

## Teknologi

- PHP 8.3+ dan Laravel 13.
- Blade, Tailwind CSS 4, Vite, dan JavaScript.
- MySQL untuk deployment; SQLite dapat digunakan untuk pengembangan atau pengujian lokal.
- Leaflet untuk peta, Endroid QR Code untuk QR pembayaran, dan PHPUnit untuk pengujian.

## Kebutuhan sistem

- PHP 8.3 atau lebih baru dan Composer.
- Node.js dan npm.
- Ekstensi PHP yang diperlukan Laravel dan driver database yang dipilih.
- MySQL untuk penggunaan produksi; SQLite dapat dipakai secara lokal jika driver SQLite tersedia.

## Instalasi lokal

```bash
git clone <URL-REPOSITORY>
cd kelola-kos

composer install
copy .env.example .env          # Windows PowerShell
# macOS/Linux: cp .env.example .env
```

Atur koneksi database pada `.env` sebelum migrasi. Untuk SQLite, pastikan berkas database tersedia dan driver SQLite aktif.

```bash
php artisan key:generate
php artisan migrate
npm install
npm run build
php artisan serve
```

Buka URL lokal yang ditampilkan oleh `php artisan serve` (umumnya `http://127.0.0.1:8000`). Untuk pengembangan aset, jalankan `npm run dev` di terminal terpisah.

Skrip `composer setup` juga tersedia dan menjalankan migrasi, instalasi dependency frontend, serta build. Konfigurasikan database lokal terlebih dahulu sebelum memakai skrip tersebut.

## URL dan akun

| Informasi | Nilai |
|---|---|
| Aplikasi publik | Belum dicantumkan; isi setelah deployment HTTPS diverifikasi. |
| Repository | Belum dicantumkan; isi URL repository yang benar. |
| Akun demo | Belum didokumentasikan. Jangan masukkan kredensial rahasia ke README publik. |

## Variabel lingkungan

Gunakan `.env.example` sebagai daftar variabel dan simpan nilai aktual hanya di `.env` lokal atau konfigurasi environment pada server. Jangan commit secret.

| Kelompok | Variabel |
|---|---|
| Aplikasi | `APP_NAME`, `APP_ENV`, `APP_KEY`, `APP_DEBUG`, `APP_URL`, locale |
| Database | `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` |
| Sesi, cache, antrean | `SESSION_*`, `CACHE_STORE`, `QUEUE_CONNECTION` |
| Email | `MAIL_*` |
| Admin awal dan tanda tangan bukti | `SUPER_ADMIN_NAME`, `SUPER_ADMIN_EMAIL`, `SUPER_ADMIN_PASSWORD`, `RECEIPT_HMAC_KEY` |
| Informasi pemilik dan aktivasi | `OWNER_*`, `ACTIVATION_EXPIRE_DAYS` |
| Penyimpanan dan aset | `FILESYSTEM_DISK`, `AWS_*`, `REDIS_*`, `VITE_APP_NAME` |

Nama variabel dicantumkan tanpa nilai rahasia. Buat `APP_KEY` dengan Artisan dan simpan seluruh kredensial hanya di environment yang sesuai.

## Menjalankan pengujian

```bash
php artisan test
```

Perintah di atas menjalankan tes otomatis. Hasil tes keamanan manual harus dicatat terpisah bersama tanggal dan bukti aktual. Skenario self-test yang relevan:

1. Kredensial login yang salah ditolak dan halaman terproteksi meminta autentikasi.
2. Role pengguna tidak dapat mengakses route milik role lain.
3. Pengelola tidak dapat membuka data kos lain dengan mengubah ID pada URL.
4. Penghuni tidak dapat membuka tagihan, pembayaran, atau dokumen milik penghuni lain.
5. Request perubahan data tanpa token CSRF valid ditolak.
6. Unggahan dengan tipe berkas yang tidak diizinkan ditolak.
7. Percobaan login berulang dibatasi oleh rate limit.

Skenario di atas adalah daftar pemeriksaan, bukan pernyataan bahwa pengujian sudah dilakukan atau lulus.

## Keamanan yang diterapkan

- Route dibatasi berdasarkan autentikasi dan role.
- Route pengelola menggunakan middleware pemeriksaan kepemilikan kos.
- Login, aktivasi, pemesanan, dan unggahan bukti memiliki throttle pada route terkait.
- Bukti pembayaran dan dokumen diakses melalui controller, bukan URL file publik langsung.
- Unggahan bukti divalidasi berdasarkan tipe dan ukuran pada server.
- Kunci tanda tangan QR pembayaran dikonfigurasi melalui `RECEIPT_HMAC_KEY`.
- Middleware keamanan menambahkan header terkait keamanan. Konfigurasi deployment tetap perlu diperiksa.

Poin-poin ini mendeskripsikan kontrol yang tampak pada kode; tidak menggantikan audit konfigurasi produksi atau pengujian keamanan.

## Deployment

URL deployment belum tersedia pada README ini. Setelah aplikasi dipasang di server, dokumentasikan URL HTTPS yang dapat diakses dan verifikasi konfigurasi lingkungan produksi. Minimal, gunakan `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` dengan HTTPS, cookie sesi aman di HTTPS, database produksi, serta secret yang disimpan di environment server dan bukan di repository.

## Dokumentasi proyek

- [PRD](docs/prd.md)
- [Skema database](docs/SCHEMA.md)
- [Alur dan desain](docs/DESIGN.md)

## Lisensi

Lisensi proyek belum dicantumkan secara eksplisit. Tetapkan lisensi sebelum mendistribusikan aplikasi.
