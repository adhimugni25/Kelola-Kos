# Kelola Kos

Kelola Kos adalah aplikasi web untuk mengelola operasional kos dalam satu platform. Pengelola mengatur kos yang menjadi tanggung jawabnya, penghuni mengakses sewa dan tagihannya sendiri, sedangkan super admin mengelola akun pengelola.

> README ini menjelaskan fitur dan kontrol yang terlihat pada source code. Status hosting, hasil pengujian keamanan manual, dan kredensial demo harus diisi setelah diverifikasi; dokumen ini tidak menyatakan hal-hal tersebut sudah berhasil.

## Daftar isi

- [Fitur](#fitur)
- [Teknologi](#teknologi)
- [Menjalankan secara lokal](#menjalankan-secara-lokal)
- [Konfigurasi environment](#konfigurasi-environment)
- [URL dan akun uji](#url-dan-akun-uji)
- [Keamanan dan self-testing](#keamanan-dan-self-testing)
- [Penggunaan AI](#penggunaan-ai)
- [Dokumen laporan tugas](#dokumen-laporan-tugas)

## Fitur

- **Publik:** melihat kos yang tersedia, detail kos, mendaftar sebagai penghuni, dan memulai pemesanan.
- **Penghuni:** memesan kamar dan layanan, melihat tagihan serta bukti pembayaran, mengirim bukti pembayaran, dan mengelola langganan pribadi.
- **Pengelola:** mengelola kos, kamar, fasilitas, layanan, penghuni, kanal pembayaran, dan pembayaran; melihat laporan dan ekspor CSV; mengimpor kamar, penghuni, serta tagihan melalui CSV/XLSX; memindai QR pembayaran.
- **Super admin:** mengelola akun pengelola, daftar kos, kanal pembayaran, dan pesanan paket.

## Teknologi

- PHP 8.3+ dan Laravel 13.
- Blade, Tailwind CSS 4, Vite, dan JavaScript.
- MySQL untuk produksi; SQLite dapat digunakan untuk pengembangan atau pengujian lokal.
- Leaflet untuk peta, Endroid QR Code untuk QR pembayaran, PHPUnit untuk tes.

## Menjalankan secara lokal

### Prasyarat

- PHP 8.3+ dengan ekstensi yang dibutuhkan Laravel dan driver database pilihan.
- Composer.
- Node.js dan npm.

### Instalasi

```bash
git clone https://github.com/adhimugni25/Kelola-Kos.git
cd Kelola-Kos
composer install
```

Buat file environment lokal:

```powershell
# Windows PowerShell
Copy-Item .env.example .env
```

```bash
# macOS / Linux
cp .env.example .env
```

Atur koneksi database dan nilai environment lokal yang diperlukan (lihat [Konfigurasi environment](#konfigurasi-environment)). Kemudian:

```bash
php artisan key:generate
php artisan migrate
npm install
npm run build
php artisan serve
```

Buka alamat lokal yang dicetak `php artisan serve` (umumnya `http://127.0.0.1:8000`). Saat mengembangkan CSS atau JavaScript, jalankan `npm run dev` di terminal terpisah. Alternatifnya, skrip `composer setup` tersedia untuk menyiapkan dependency, environment, migrasi, dan build; pastikan konfigurasi database lokal benar sebelum menjalankannya.

Jalankan tes otomatis dengan:

```bash
php artisan test
```

## Konfigurasi environment

Gunakan `.env.example` sebagai daftar nama konfigurasi. Isi nilai yang sesuai pada `.env` lokal atau environment server; jangan menaruh nilai rahasia di README, source code, prompt AI, atau repository.

| Keperluan | Nama variabel (contoh) |
|---|---|
| Aplikasi | `APP_NAME`, `APP_ENV`, `APP_KEY`, `APP_DEBUG`, `APP_URL` |
| Database | `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` |
| Sesi dan layanan | `SESSION_*`, `CACHE_STORE`, `QUEUE_CONNECTION`, `MAIL_*` |
| Super admin awal dan tanda tangan bukti | `SUPER_ADMIN_NAME`, `SUPER_ADMIN_EMAIL`, `SUPER_ADMIN_PASSWORD`, `RECEIPT_HMAC_KEY` |
| Informasi pemilik dan aktivasi | `OWNER_*`, `ACTIVATION_EXPIRE_DAYS` |
| Penyimpanan dan aset | `FILESYSTEM_DISK`, `AWS_*`, `REDIS_*`, `VITE_APP_NAME` |

Buat `APP_KEY` dengan `php artisan key:generate`. Untuk produksi, gunakan `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` HTTPS, cookie sesi aman, serta secret yang disediakan melalui environment hosting. Jangan menyalin nilai rahasia ke dokumentasi.

## URL dan akun uji

| Informasi | Nilai |
|---|---|
| Aplikasi publik | Belum dicantumkan. Tambahkan URL HTTPS aktif setelah deployment diverifikasi. |
| Repository | <https://github.com/adhimugni25/Kelola-Kos> |
| Akun uji | Belum dicantumkan. Bagikan secara aman kepada dosen; jangan mempublikasikan password di README. |

## Keamanan dan self-testing

Kontrol yang tampak pada aplikasi meliputi autentikasi dan middleware role, pemeriksaan kepemilikan kos, validasi input dan unggahan di server, perlindungan CSRF pada form, throttling pada beberapa route, penyimpanan bukti melalui controller berizin, serta penggunaan konfigurasi environment untuk secret tanda tangan QR. Ini ringkasan implementasi, bukan jaminan bahwa deployment telah lulus audit.

> Tugas meminta setidaknya lima skenario self-testing dengan cara uji, hasil, dan perbaikan. Catat hasil yang benar-benar dijalankan beserta tanggal dan bukti (screenshot atau output tools) pada laporan PDF. Daftar berikut adalah checklist, bukan klaim kelulusan:

| Skenario yang perlu diuji | Cara uji yang disarankan | Hasil / bukti |
|---|---|---|
| SQL injection dan XSS pada form serta parameter URL | Masukkan payload uji aman pada lingkungan uji; periksa validasi, query, dan output yang di-escape | Belum dicatat; isi setelah diuji |
| Akses lintas role dan IDOR | Login sebagai role berbeda; coba membuka resource kos/tagihan milik akun lain | Belum dicatat; isi setelah diuji |
| Password dan pembatasan login | Coba password lemah saat registrasi dan login berulang sesuai kebijakan | Belum dicatat; isi setelah diuji |
| Sesi, logout, dan cookie | Periksa sesi setelah logout serta atribut cookie pada HTTPS | Belum dicatat; isi setelah diuji |
| HTTPS dan security headers | Periksa domain/sertifikat aktif dan header respons di deployment | Belum dicatat; isi setelah diuji |
| Secret repository dan dependency | Periksa riwayat/status Git serta jalankan audit dependency yang sesuai | Belum dicatat; isi setelah diuji |

Temuan dari AI atau scanner harus diverifikasi manual. Laporan perlu mencatat hasil aktual (lolos/gagal), tindakan perbaikan, dan bukti. Jangan mengganti status "belum dicatat" dengan asumsi.

## Penggunaan AI

AI digunakan sebagai asisten untuk memahami dan mengubah kode, menelusuri masalah, memperbaiki tampilan, meninjau tes, serta menyusun dokumentasi. Pengguna tetap bertanggung jawab meninjau perubahan dan menjalankan verifikasi. Jangan memasukkan secret atau data pribadi ke prompt.

| Tahap dan alat | Bagian yang dibantu | Contoh prompt utama |
|---|---|---|
| Perancangan dokumen dan pembangunan awal. OpenCode dengan DeepSeek 4.1 Free | Menyusun dokumen perencanaan dan membantu membangun dasar website | "Rancang aplikasi manajemen kos berbasis web. Susun kebutuhan, peran pengguna, fitur utama, dan struktur awal yang sesuai dengan Laravel." |
| Tampilan dan fitur kompleks. OpenCode dengan GPT 6.1 Sol | Membuat antarmuka dan fitur yang membutuhkan implementasi lebih kompleks | "Bangun tampilan dan fitur untuk aplikasi Kelola Kos mengikuti kebutuhan produk dan pola kode yang sudah ada. Pastikan alur pengelola dan penghuni mudah digunakan." |
| Debugging dan pengembangan lanjutan. OpenCode dengan DeepSeek 4.1 Free, GPT 6 Luna, serta OpenRouter | Mencari penyebab masalah, memperbaiki bug, dan meningkatkan fitur maupun tampilan yang sudah ada | "Periksa dashboard pengelola dan penghuni pada tampilan mobile. Pertahankan identitas visual yang ada, buat susunannya lebih padat dan nyaman dilihat, tambahkan tes yang relevan, lalu verifikasi perubahan." |
| Penyusunan README pada sesi ini. OpenCode dengan GPT 6 Luna | Menyesuaikan README dengan instruksi tugas dan informasi proyek | "Baca instruksi tugas dan dokumentasi proyek, lalu susun README berbahasa Indonesia yang mencakup fitur, teknologi, instalasi lokal, environment tanpa nilai rahasia, URL, penggunaan AI, dan status self-testing tanpa mengarang hasil." |

Contoh prompt di atas diringkas dari permintaan yang tercatat di percakapan dan keterangan pemilik proyek; redaksinya tidak selalu sama persis dengan prompt awal. OpenRouter dicantumkan sebagai layanan yang digunakan untuk mengakses model, bukan sebagai nama model. Jika laporan meminta nama model spesifik yang dipakai melalui OpenRouter, tambahkan nama tersebut berdasarkan riwayat sesi. Tinjau hasil AI, terutama kode autentikasi, kontrol akses, query database, dan keamanan. Verifikasi dengan tes otomatis atau pengujian manual sebelum melaporkan hasil.

## Dokumen laporan tugas

README ini bukan pengganti laporan PDF. Laporan tugas juga memerlukan identitas mahasiswa, URL aplikasi dan repository, akun uji yang dibagikan dengan aman, penjelasan aplikasi/arsitektur/keamanan, rencana pengembangan, rincian AI dan verifikasinya, minimal lima hasil self-testing dengan bukti, serta screenshot yang diminta pada instruksi tugas.

Dokumen proyek:

- [PRD](docs/prd.md)
- [Skema database](docs/SCHEMA.md)
- [Alur dan desain](docs/DESIGN.md)
