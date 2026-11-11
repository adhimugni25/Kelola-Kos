# AGENTS — aturan proyek Kelola Kos

Berlaku untuk asisten AI yang mengubah kode di repo ini. Aturan Laravel umum ada di `AGENTS.md` di akar (bawaan kerangka / Laravel Boost). File ini aturan produk. Jika keduanya bentrok pada data kos, peran, atau keamanan, file ini yang menang.

Baca sebelum mengubah aplikasi:

- `docs/prd.md` — apa yang dibuat dan apa yang tidak
- `docs/SCHEMA.md` — tabel dan isolasi data
- `docs/DESIGN.md` — halaman dan alur

Jangan perluas cakupan diam-diam. Yang tidak ada di PRD tidak dibangun.

## Stack

| Bagian | Pilihan |
|---|---|
| Framework | Laravel 13 |
| Bahasa | PHP 8.3 |
| Tampilan | Blade |
| Styling | Tailwind CSS (via Vite) |
| Interaksi | JavaScript ringan / Alpine bila perlu |
| Database | MySQL di produksi, SQLite boleh untuk tes lokal |
| Tes | PHPUnit (`php artisan test`), Pint untuk gaya kode |

Tetap di dalam Laravel. Jangan menambah framework frontend terpisah (React/Vue SPA penuh), jangan memindahkan logika ke layanan di luar aplikasi ini. CSS ditulis lewat kelas Tailwind, bukan file CSS global baru, kecuali token desain di `DESIGN.md`.

## Anti-pattern yang dilarang

- Query tanpa filter `kost_id` pada tabel operasional.
- Mengambil hak akses dari `kost_id` di URL, body, atau hidden input.
- `{!! !!}` untuk data dari pengguna.
- SQL yang dirangkai dari string input. Selalu binding.
- `->get()` lalu memfilter dengan `array_filter` di PHP untuk menyaring kos. Filter di query.
- Menyimpan nominal total tagihan di kolom terpisah dari `invoice_items`.
- Menyimpan status lunas lalu membuat pembayaran baru untuk memperbaiki data.
- Menaruh foto bukti atau KTP di `public/`.
- Menulis secret, token, atau sandi di seeder, tes, README, atau komentar.
- Menormalkan atau memberi awalan baru pada kode kamar.
- Route admin yang hanya disembunyikan di tampilan tetapi tetap bisa dipanggil langsung.
- Menangkap error lalu menelan pesan tanpa log.
- Mengubah migrasi yang sudah dijalankan di produksi. Tambah migrasi baru.
- Memakai `env()` di luar folder `config/`.
- Menulis nilai hex warna langsung di Blade atau komponen. Pakai token CSS dari `DESIGN.md`.

## Peran

Tiga role di `users.role`: `super_admin`, `manager`, `resident`.

- Super admin hanya membuat akun pengelola dan menghubungkan mereka ke kos. Tidak ada route, query, atau tampilan super admin ke kamar, penghuni, sewa, tagihan, pembayaran, atau laporan.
- Pengelola hanya mengakses kos yang ada di `kost_managers`.
- Penghuni hanya mengakses data yang `resident.user_id` sama dengan akunnya.
- Pengelola tidak mendaftar sendiri. Penghuni tidak bisa memilih role saat daftar.

## Isolasi kos

Setiap query ke tabel operasional memuat `kost_id` kos yang sedang dibuka. Berlaku untuk baca, ubah, dan hapus.

Jangan percaya `kost_id` dari body, query string, atau hidden input sebagai bukti hak akses. Sumbernya keanggotaan di `kost_managers` atau kepemilikan resident.

URL yang memuat id kos, kamar, tagihan, atau pembayaran orang lain mengembalikan 404. Bukan 403 yang mengonfirmasi data itu ada.

Kode kamar unik per kos `(kost_id, code)`, bukan global. Impor dan form tidak menormalisasi, tidak mengganti, tidak menambahkan awalan ke kode yang diketik pengelola.

## Uang dan sewa

- Fasilitas kamar tidak punya harga sendiri. Harga ada di `rooms.price_monthly`.
- Fasilitas umum tidak masuk `invoice_items`.
- Langganan pribadi ditagih per bulan hanya jika aktif di periode itu.
- Satu invoice per `(resident_id, period)`. Total dihitung dari `invoice_items`, tidak disimpan terpisah.
- Setujui pembayaran sekali. Email gagal tidak membatalkan status lunas. Sediakan kirim ulang, jangan insert pembayaran kedua.
- Perbaikan lewat QR hanya mengubah status pembayaran yang sudah ada. Tidak membuat `payments` baru.

## QR

Isi QR adalah `public_code`. Simpan HMAC di `payment_receipts.signature`. Kunci HMAC dari environment, bukan dari kode atau database.

Scan menghitung ulang HMAC. Tidak cocok: tolak, tanpa menampilkan data. Cocok tetapi beda kos dengan pengelola yang scan: tolak.

Jangan memuat id numerik mentah sebagai satu-satunya isi QR.

## File

Foto bukti bayar dan foto KTP tidak disimpan di `public/`. Path disimpan di database. Diakses lewat controller yang memeriksa peran dan kos.

Impor hanya CSV atau XLSX, hanya jenis `rooms`, `residents`, `invoices`. Tolak jenis lain. Jangan membuat tabel baru dari kolom asing di file.

## Keamanan

- Password hanya hash bcrypt atau argon2. Jangan log password, token, atau isi file.
- Validasi di server untuk setiap input, termasuk yang sudah dicek di browser.
- Query lewat query builder atau Eloquent. Jangan merangkai SQL dari string input.
- Escape output Blade. Jangan `{!! !!}` untuk data pengguna.
- Form ubah data memakai CSRF.
- Cookie sesi: `HttpOnly`, `Secure`, `SameSite`.
- Secret (database, mail, kunci HMAC, `APP_KEY`) hanya di `.env`. `.env` tidak di-commit. Jangan memasukkan nilai secret ke prompt, tes, seeder, atau README.
- Unggah file: batasi ekstensi dan ukuran. Jangan memakai nama asli sebagai path simpan.

## Yang tidak dibangun

- Login Google atau OAuth lain.
- Tabel karyawan, absensi, atau fitur di luar sewa, penghuni, dan tagihan.
- Kode kamar seragam buatan sistem.
- Halaman scan QR yang publik tanpa login pengelola.

## Setelah mengubah kode

- Migrasi untuk perubahan skema. Jangan edit tabel produksi dengan tangan.
- Tes untuk isolasi: pengelola kos A tidak membaca kos B, penghuni tidak membaca penghuni lain, super admin tidak membaca tagihan.
- Jangan menandai tugas aman tanpa menjalankan tes itu.
