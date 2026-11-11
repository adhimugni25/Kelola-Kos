# PLAN — Kelola Kos

Checklist pengerjaan dari database sampai online. Dasar: `docs/prd.md`, `docs/SCHEMA.md`, `docs/DESIGN.md`, `docs/AGENTS.md`. Jangan mengerjakan yang ada di bagian "tidak masuk versi ini".

Satu aplikasi Laravel 13, PHP 8.3, Tailwind CSS, satu database. Setiap fase selesai hanya jika isolasi kos diuji: kos lain tidak terbaca.

## Fase 1 — Database

- [x] `.env` lokal: database, mail, `APP_KEY`, kunci HMAC QR. Tidak di-commit.
- [x] Migrasi `users` dengan `role` (`super_admin`, `manager`, `resident`).
- [x] Migrasi `kosts` (`gender_policy`, `is_public`, rekening), `kost_managers`.
- [x] Migrasi `rooms` unik `(kost_id, code)`, `room_facilities`, `shared_facilities`, `personal_services`.
- [x] Migrasi `resident_field_definitions`, `resident_field_values`.
- [x] Migrasi `residents`, `leases`, `service_subscriptions`.
- [x] Migrasi `invoices`, `invoice_items`, `payments`, `payment_receipts`.
- [x] Migrasi `imports`.
- [x] Index sesuai `SCHEMA.md`. Foreign key dan aturan hapus.
- [x] Model Eloquent beserta relasi.
- [x] Seeder super admin (sandi dari env) dan satu kos contoh untuk pengembangan.

Selesai jika `php artisan migrate:fresh --seed` jalan bersih dan dua kos boleh punya kode kamar `A1-1` bersamaan.

## Fase 2 — Autentikasi dan peran

- [x] Registrasi hanya membuat `resident`. Role lain ditolak server.
- [x] Login satu form, arahkan sesuai role.
- [x] Hash sandi bcrypt/argon2, tolak sandi lemah.
- [x] Middleware peran: `super_admin`, `manager`, `resident`.
- [x] Cookie sesi `HttpOnly`, `Secure`, `SameSite`. CSRF aktif.
- [x] Ubah sandi sendiri.
- [x] Rate limit login.

Selesai jika penghuni baru tidak bisa menjadi pengelola lewat manipulasi form, dan login berlebih dibatasi.

## Fase 3 — Kos dan master data

- [x] Super admin: daftar, buat, ubah akun pengelola. Hubungkan ke kos. Tanpa menu operasional.
- [x] Pengelola: pilih kos bila lebih dari satu.
- [x] Pengelola: data kos (nama, alamat, jenis putri/putra/campur, tampil publik, rekening).
- [x] CRUD kamar. Kode disimpan apa adanya. Hapus ditolak jika sewa aktif.
- [x] CRUD fasilitas kamar, fasilitas umum, layanan pribadi.
- [x] CRUD definisi form penghuni.

Selesai jika pengelola kos A mendapat 404 saat membuka kos B, dan super admin tidak punya route kamar atau tagihan.

## Fase 4 — Halaman publik

- [x] Beranda mitra hanya kos `is_public = true`, dengan jenis kos dan rentang harga.
- [x] Detail kos: kamar tersedia, fasilitas umum, layanan pribadi terpisah.
- [x] Kos tersembunyi tidak bisa dibuka lewat URL.
- [x] Tampilan mengikuti token di `DESIGN.md` (glassmorphism, aksen lime Radix).
- [x] Tema terang dan gelap berjalan, tombol ganti tema, pilihan tersimpan, tanpa kedip tema salah.

Selesai jika pengunjung tanpa login hanya melihat kos yang memilih tampil.

## Fase 5 — Penghuni, sewa, langganan

- [x] Penghuni mengisi identitas sesuai form kos (NIK, foto KTP, atau tanpa tambahan).
- [x] File KTP ke disk privat, diakses lewat controller berizin.
- [x] Alur pesan 5 langkah: identitas, kamar, layanan, durasi, cara bayar.
- [x] Simpan `leases` dan `service_subscriptions`.
- [x] Kamar berubah status saat sewa aktif.
- [x] Penghuni melihat dan mengubah langganannya (mulai/berhenti bulan depan).

Selesai jika kos A wajib NIK, kos B wajib foto KTP, kos C tanpa isian tambahan, ketiganya jalan.

## Fase 6 — Tagihan dan pembayaran

- [x] Tagihan pertama saat pesan: `monthly` atau `upfront`.
- [x] `invoices` unik per `(resident_id, period)`, total dari `invoice_items`.
- [x] Tagihan layanan saja tanpa baris kamar.
- [x] Unggah foto bukti, status `pending_review`.
- [x] Pengelola menyetujui atau menolak. Setujui hanya sekali.
- [x] Setujui: status lunas, kirim email bukti.
- [x] Email gagal tidak membatalkan lunas. Ada kirim ulang.

Selesai jika satu penghuni bisa dari unggah bukti sampai lunas, dan penghuni lain tidak melihat tagihan itu.

## Fase 7 — QR dan email

- [x] Buat `payment_receipts` saat setujui: `public_code` + HMAC dari kunci env.
- [x] Halaman bukti dan email memuat QR yang sama.
- [x] Halaman scan khusus pengelola yang login.
- [x] Tanda salah: tolak tanpa data. Beda kos: tolak. Cocok: tampilkan transaksi.
- [x] Ubah status manual pada pembayaran yang ada, catat pengelola dan waktu.
- [x] Email tagihan terbit dan email bukti lunas memakai template yang sama dengan halaman.

Selesai jika QR palsu ditolak dan pengelola kos lain tidak bisa membuka transaksi itu.

## Fase 8 — Tagihan otomatis

- [x] Perintah terjadwal untuk periode berikutnya.
- [x] Isi: kamar aktif (kecuali `upfront`) plus layanan yang masih aktif.
- [x] Email tagihan dari perintah yang sama.
- [x] Jalankan dua kali tidak menggandakan tagihan.

Selesai jika penjadwalan ganda menghasilkan periode yang sama tanpa duplikat.

## Fase 9 — Impor dan laporan

- [ ] Impor CSV/XLSX untuk kamar, penghuni, tagihan. Pratinjau sebelum simpan.
- [ ] Kode kamar tidak diubah. Tolak tipe file lain.
- [ ] Laporan okupansi dan tagihan per periode.
- [ ] Ekspor CSV dari query yang sama, tetap terfilter kos.

Selesai jika file kos A yang diunggah pengelola B ditolak, dan ekspor tidak memuat kos lain.

## Fase 10 — Hardening keamanan

- [ ] Security header dasar.
- [ ] Tidak ada secret di repo. Cek riwayat commit.
- [ ] Foto bukti dan KTP di luar `public/`.
- [ ] Uji SQL injection, XSS, IDOR lintas kos dan lintas penghuni, sandi lemah, QR palsu.
- [ ] Catat minimal lima skenario: cara uji, hasil, perbaikan sebelum/sesudah.

Selesai jika setiap temuan punya bukti perbaikan, bukan hanya pernyataan aman.

## Fase Akhir — Testing dan deployment

- [ ] `php artisan test` lulus. Pint bersih. `npm run build` lulus.
- [ ] Hosting dengan domain (FQDN), bukan IP, bukan localhost.
- [ ] HTTPS dengan sertifikat valid. `APP_DEBUG=false`.
- [ ] Env produksi terpisah. Mail produksi teruji.
- [ ] README: deskripsi, fitur, teknologi, cara jalan lokal, variabel env tanpa nilai, URL aplikasi, ringkasan AI, ringkasan self-test.
- [ ] Akun uji pengelola dan penghuni siap untuk dosen.
- [ ] Commit bertahap mencerminkan pengerjaan.
- [ ] Cek ulang aplikasi tetap aktif sampai penilaian.

Selesai jika URL publik membuka beranda, login kedua peran, dan alur bukti + QR bisa dicoba.

## Urutan yang tidak boleh dibalik

1. Fase 1 dan 2 sebelum CRUD kamar.
2. Fase 3 dan 4 sebelum alur sewa.
3. Fase 6 sebelum QR. QR hanya terbit dari pembayaran yang disetujui.
4. Uji isolasi sebelum deploy, bukan sesudah.

## Sengaja belakangan

Login Google atau platform lain. Setelah inti hidup di HTTPS.
