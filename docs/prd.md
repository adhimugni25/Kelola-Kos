# PRD — Sistem Kelola Kos dan Pemesanan Kamar

## Maksud

Satu aplikasi web untuk banyak kos. Pengelola mengurus kamar, penghuni, sewa, dan pembayaran kosnya sendiri. Calon penghuni melihat kos yang memilih tampil di halaman publik, lalu memesan kamar. Pemilik sistem hanya membuat akun pengelola dan tidak melihat data kos.

Tugas mata kuliah Cyber Security: aplikasi harus hidup online (HTTPS, domain publik), dipakai sungguhan, dan aman. Bukan prototipe.

## Siapa memakai

- **Super admin:** pemilik sistem. Membuat akun pengelola. Tidak membuka data kos, kamar, penghuni, tagihan, atau pembayaran.
- **Pengelola:** diundang lewat akun yang dibuat super admin. Mengatur kosnya sendiri: kamar, harga, fasilitas, penghuni, tagihan, persetujuan bayar. Satu pengelola bisa punya lebih dari satu kos. Sandi awal boleh diganti sendiri.
- **Penghuni / pemesan:** daftar sendiri jika belum punya akun. Memesan kamar, membayar, menerima tagihan dan bukti.

## Cara data dipisah

Satu aplikasi Laravel, satu database. Setiap data milik satu kos. Kode kamar tidak diubah sistem: `A1-1` di kos A dan `A1-1` di kos B dua baris berbeda. Identitas kamar adalah pasangan kos + kode kamar, bukan kode saja.

Form data tambahan penghuni diatur per kos. Kos A bisa wajib NIK. Kos B bisa wajib foto KTP. Kos lain bisa tidak meminta keduanya. Kolom inti penghuni tetap sama.

Kebutuhan di luar sewa, penghuni, dan tagihan (contoh absensi karyawan) tidak dibuatkan tabel khusus di versi ini.

## Teknologi

Dasarnya Laravel dan PHP (proyek ini Laravel 13, PHP 8.3). Di dalam rumah itu bebas: Blade, JavaScript, Tailwind, atau alat bawaan Laravel lain. Bukan pindah ke framework di luar Laravel.

## Fitur MVP

1. Halaman publik: daftar kos mitra yang memilih tampil, plus halaman detail kos.
2. Registrasi dan login penghuni. Login pengelola memakai akun dari super admin.
3. Tiga peran: super admin, pengelola, penghuni. Akses ditolak jika peran atau kos tidak cocok.
4. Kelola kamar: tambah, lihat, ubah, hapus. Kode kamar memakai kode yang sudah dipakai kos. Setiap kos punya satu jenis penghuni: khusus putri, khusus putra, atau campur. Diatur pengelola, tampil di halaman publik.
5. Fasilitas:
   - Ikut kamar (AC, lemari): sudah termasuk harga kamar, tidak bisa dilepas.
   - Umum kos (musala, parkir): informasi, biasanya gratis, bukan tagihan.
   - Langganan pribadi (WiFi): per orang per bulan. Bisa mulai, berhenti, atau dipesan tanpa mengubah kamar. Satu kamar dua penghuni bisa punya dua langganan.
6. Sewa pertama: identitas sesuai form kos itu, pilih kamar, pilih langganan pribadi bila mau, pilih lama sewa, bayar per bulan atau sekaligus.
7. Bayar: pilih metode (contoh transfer BRI), unggah foto bukti. Pengelola meninjau. Jika sesuai, status menjadi lunas dan sistem mengirim email bukti beserta QR.
8. QR bukti: cadangan jika status gagal tersimpan atau pengelola lain menagih lagi. Scan menampilkan transaksi yang sama. Jika cocok, status boleh diubah manual.
9. Tagihan bulan berikut: sewa kamar (termasuk fasilitas kamar) plus langganan pribadi yang masih aktif bulan itu. Bulan tanpa WiFi tidak memuat baris WiFi. Email tagihan terkirim otomatis.
10. Impor data yang memang ada di sistem (kamar, penghuni, tagihan) tanpa mengganti kode kamar lama.
11. Satu laporan: rekap tagihan atau okupansi, tampil di aplikasi dan bisa diekspor.
12. Keamanan wajib:
    - Password di-hash (bcrypt atau argon2), bukan teks biasa.
    - Validasi input, cegah SQL injection dan XSS.
    - Sesi aman (cookie HttpOnly, Secure, atau JWT yang setara).
    - Rahasia hanya di environment variable.
    - Pengelola kos A tidak bisa membuka data kos B. Penghuni tidak bisa membuka data penghuni lain.
    - QR tidak bisa dipalsukan (punya tanda yang bisa diperiksa sistem).

## Alur bisnis utama

### A. Kos tampil di publik

Pengelola mengisi data kos dan menandai tampil. Kos muncul di beranda mitra bersama jenisnya (putri, putra, campur). Pengunjung membuka detail, melihat kamar tersedia dan layanan pribadi, lalu menuju daftar atau masuk.

### B. Pesan kamar pertama

Penghuni daftar, lalu mengisi identitas sesuai form kos, memilih kamar, memilih layanan pribadi bila mau, memilih lama sewa, dan memilih bayar per bulan atau sekaligus. Sistem membuat sewa dan tagihan pertama.

### C. Bayar dan tinjau

Penghuni memilih metode, mengunggah foto bukti. Status tagihan menunggu tinjauan. Pengelola membuka antrean, mencocokkan nominal dan bukti, lalu menyetujui. Status menjadi lunas. Sistem mengirim email bukti berisi QR.

### D. Tagihan bulan berikut

Periode baru tiba. Sistem membuat tagihan berisi kamar (bila sewa masih berjalan dan bukan kontrak sekali bayar) plus langganan yang masih aktif. Email tagihan terkirim. Penghuni membayar seperti alur C.

### E. Perbaikan lewat QR

Status gagal tersimpan atau pengelola lain menagih lagi. Penghuni menunjukkan QR dari email bukti. Pengelola yang login memindai. Sistem memeriksa tanda QR. Jika transaksi cocok dan satu kos, pengelola mengubah status menjadi lunas secara manual. Tidak ada pembayaran baru.

### F. Impor dan laporan

Pengelola mengunggah kamar, penghuni, atau tagihan lama. Kode kamar lama dipertahankan. Laporan okupansi dan tagihan per periode bisa diekspor.

## Yang tidak masuk versi tugas ini

- Login Google atau platform lain. Menyusul setelah aplikasi inti online.
- Tabel khusus per kos untuk urusan di luar sewa (karyawan, absensi).
- Super admin yang bisa mengintip operasional kos.
- Mengganti kode kamar lama agar seragam.

## Gagal jika

- Aplikasi hanya tampilan, belum bisa dipakai untuk sewa dan bayar.
- Hanya jalan di localhost, tanpa HTTPS dan domain publik.
- Password tersimpan polos, atau rahasia ikut ke repository.
- Data satu kos bisa dibaca kos lain, atau kode kamar lama ditimpa saat impor.
- QR bisa dibuat ulang di luar sistem lalu lolos saat discan.

## Selesai jika

- Tiga peran bisa masuk dan hanya melihat yang menjadi haknya.
- Satu kos bisa dilalui dari pesan kamar sampai bukti email + QR, termasuk perbaikan status lewat scan.
- Tagihan bulan berikut terbentuk sesuai kamar dan langganan yang masih aktif.
- Aplikasi bisa dibuka publik lewat HTTPS.
- Self-test keamanan tercatat: minimal lima skenario, termasuk akses lintas kos dan lintas penghuni.
