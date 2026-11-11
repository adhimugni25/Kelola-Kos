# DESIGN — Kelola Kos

Tampilan web. Dasar Laravel + PHP. Halaman boleh Blade, dengan JavaScript dan Tailwind bila dipakai. Bukan aplikasi terpisah di luar Laravel.

Tiga area: publik (tanpa login), penghuni, pengelola. Super admin hanya satu area kecil. Setiap layar di dalam area kos memuat nama kos yang sedang dibuka, supaya pengelola yang pegang lebih dari satu kos tidak salah tempat.

## Sistem desain

Gaya: **glassmorphism dengan aksen lime.** Palet diambil dari Radix Colors dengan seed `#BBFF00` (skala bernama `lime`), tersedia versi terang dan gelap. Panel kaca tembus pandang di atas latar netral, garis tipis, blur.

Dua tema: terang dan gelap. Tema awal mengikuti preferensi sistem, bisa diganti tombol di header, dan pilihan disimpan untuk kunjungan berikutnya. Tidak ada tema yang dipaksa. Kelas tema dipasang sebelum halaman digambar supaya tidak berkedip tema salah.

Status tetap dikenali lewat teks dan bentuk, bukan warna saja.

### Warna aksen (Radix lime, seed `#BBFF00`)

| Langkah | Light | Dark | Dipakai untuk |
|---|---|---|---|
| 1 | `#FBFDF9` | `#0F1309` | latar halaman |
| 2 | `#F6FCF0` | `#151A0D` | panel padat |
| 3 | `#E7FBCC` | `#1F290F` | tint lembut, baris terpilih |
| 4 | `#D8F6AE` | `#293811` | tint hover tabel |
| 5 | `#C9EE92` | `#334512` | tint aktif |
| 6 | `#B9E07C` | `#3D5313` | border beraksen |
| 7 | `#A5CF62` | `#496414` | border kuat |
| 8 | `#8BBA28` | `#577712` | ring fokus |
| 9 | `#B2F600` | `#BBFF00` | tombol utama, chip lunas |
| 10 | `#A8EC00` | `#B6F33B` | hover aksi utama |
| 11 | `#5A7F00` | `#AFEB2F` | tautan, ikon aktif |
| 12 | `#324214` | `#DAFCAA` | teks aksen di latar terang/gelap |

Nilai khusus: `contrast` `#1D250F` (teks di atas langkah 9), `surface` light `#F4FBECCC` / dark `#19230A80`, `indicator` light `#B2F600` / dark `#BBFF00`.

Alpha untuk kaca berwarna: light `a3 #87EB0033`, `a6 #77C30083`; dark `a3 #9BFD001A`, `a6 #B0FF1947`.

### Warna netral dan permukaan

| Token | Light | Dark |
|---|---|---|
| `bg` | `#FBFDF9` | `#0F1309` |
| `panel` | `rgba(255,255,255,0.55)` | `rgba(255,255,255,0.04)` |
| `panel-hover` | `rgba(255,255,255,0.75)` | `rgba(255,255,255,0.08)` |
| `line` | `rgba(50,66,20,0.14)` | `rgba(255,255,255,0.12)` |
| `text` | `#1E1F24` | `#EEEEF0` |
| `text-muted` | `#62636C` | `#B2B3BD` |
| `text-faint` | `#8B8D98` | `#797B86` |
| `danger` | `#E5484D` | `#E5484D` |

Latar halaman memakai gradient sangat tipis dari `lime-3` ke transparan, bukan gradient dua warna. Tidak ada warna merek lain di luar lime dan `danger`.

Teks di atas `lime-9` selalu `contrast` (`#1D250F`), jangan putih. `lime-11` dipakai untuk tautan di tema masing-masing; jangan memakai `lime-9` sebagai warna teks karena kontrasnya rendah di latar terang.

Token semantik dipasang sebagai CSS variable, bukan nilai tersebar di Blade:

```css
:root {
  --bg: #FBFDF9; --text: #1E1F24; --text-muted: #62636C;
  --panel: rgba(255,255,255,0.55); --line: rgba(50,66,20,0.14);
  --accent-9: #B2F600; --accent-10: #A8EC00; --accent-11: #5A7F00;
  --accent-contrast: #1D250F;
}
.dark {
  --bg: #0F1309; --text: #EEEEF0; --text-muted: #B2B3BD;
  --panel: rgba(255,255,255,0.04); --line: rgba(255,255,255,0.12);
  --accent-9: #BBFF00; --accent-10: #B6F33B; --accent-11: #AFEB2F;
  --accent-contrast: #1D250F;
}
```

### Tipografi

| Peran | Font | Ukuran | Berat |
|---|---|---|---|
| Judul halaman | Inter | 32px / 40px | 600 |
| Judul bagian | Inter | 20px / 28px | 600 |
| Isi | Inter | 16px / 24px | 400 |
| Label, tabel | Inter | 14px / 20px | 500 |
| Meta, catatan | Inter | 12px / 16px | 400 |
| Kode kamar, nominal, kode QR | JetBrains Mono | sesuai konteks | 500 |

Nominal uang memakai JetBrains Mono dengan pemisah ribuan titik, contoh `Rp1.250.000`. Kode kamar selalu monospace agar `A1-1` dan `B2-2` tidak tertukar saat dibaca.

### Bentuk dan jarak

- Skala jarak kelipatan 4px: 4, 8, 12, 16, 24, 32, 48, 64.
- Radius: panel 16px, tombol dan input 12px, chip 999px.
- Lebar isi maksimum 1200px, grid 12 kolom, jeda 24px.
- Mobile lebih dulu. Satu kolom di bawah 768px.
- Panel kaca: `panel` + `line` 1px + `backdrop-blur` 20px. Bayangan hanya `0 8px 24px rgba(0,0,0,0.24)`, tidak lebih.
- Tinggi tombol dan input minimum 44px. Sasaran sentuh 44x44px.

### Komponen

- **Tombol utama:** latar `lime-9`, teks `contrast` (`#1D250F`). Hover `lime-10`. Nonaktif 40% opasitas.
- **Tombol kedua:** `panel`, border `line`, teks `text`. Hover `panel-hover`.
- **Tombol bahaya:** border `danger`, teks `danger`, latar transparan. Tidak pernah menjadi tombol utama di form.
- **Input:** latar `panel`, border `line`, teks `text`. Fokus: border `lime-8` + ring 2px alpha `lime-6`. Error: border `danger` dan pesan teks di bawah, bukan hanya warna.
- **Tabel:** kepala `text-muted` 14px, baris dipisah `line`, kode dan angka monospace. Di mobile, tabel berubah jadi daftar kartu, bukan digeser horizontal tanpa petunjuk.
- **Chip status:** `paid` = latar `lime-9` teks `contrast`. `pending_review` = border `line` teks `text`. `unpaid` = teks `text-muted` dengan titik. `rejected` = border `danger` teks `danger`.
- **Kartu kos publik:** foto (bila ada), nama, jenis kos sebagai chip, alamat, rentang harga monospace. Seluruh kartu bisa diklik. Hover: `panel-hover` dan border `lime-6`.
- **Navigasi pengelola:** sidebar kaca, item aktif ditandai latar `panel-hover` dan garis kiri `lime-9`.
- **Modal:** panel kaca, latar belakang `rgba(0,0,0,0.6)` di tema gelap dan `rgba(15,19,9,0.35)` di tema terang. Tutup lewat Escape dan tombol jelas.
- **Pesan kosong:** satu kalimat + satu aksi. Bukan ilustrasi besar.

### Aksesibilitas

- Kontras teks minimal 4.5:1 terhadap latar.
- Fokus keyboard selalu terlihat. Jangan menghapus outline tanpa pengganti.
- Status tidak boleh hanya dibedakan warna.
- Label form selalu ada, bukan hanya placeholder.
- Pesan error menyebut apa yang salah dan bagaimana memperbaikinya.

## Daftar halaman

| Area | Halaman | Akses |
|---|---|---|
| Publik | Beranda mitra | tanpa login |
| Publik | Detail kos | tanpa login |
| Akun | Daftar penghuni | tanpa login |
| Akun | Masuk | tanpa login |
| Akun | Ubah sandi sendiri | semua peran |
| Super admin | Daftar akun pengelola | `super_admin` |
| Super admin | Buat / ubah akun pengelola | `super_admin` |
| Penghuni | Beranda | `resident` |
| Penghuni | Pesan kamar (5 langkah) | `resident` |
| Penghuni | Tagihan | `resident` |
| Penghuni | Bayar / unggah bukti | `resident` |
| Penghuni | Bukti + QR | `resident` |
| Penghuni | Langganan | `resident` |
| Pengelola | Pilih kos | `manager`, lebih dari satu kos |
| Pengelola | Dasbor | `manager` |
| Pengelola | Data kos | `manager` |
| Pengelola | Kamar | `manager` |
| Pengelola | Fasilitas | `manager` |
| Pengelola | Form penghuni | `manager` |
| Pengelola | Penghuni dan sewa | `manager` |
| Pengelola | Pembayaran masuk | `manager` |
| Pengelola | Scan QR | `manager` |
| Pengelola | Tagihan | `manager` |
| Pengelola | Impor | `manager` |
| Pengelola | Laporan | `manager` |
| Error | 404 / 403 | sesuai konteks |

## Publik

### Beranda mitra

Daftar kos dengan `is_public = true`. Kartu: nama, alamat singkat, jenis kos (putri, putra, atau campur), rentang harga kamar. Kos yang tidak memilih tampil tidak ada di sini, dan URL detailnya juga tidak dibuka publik.

### Detail kos

Nama, alamat, jenis kos (khusus putri, khusus putra, atau campur), deskripsi, fasilitas umum (musala, parkir) sebagai informasi. Daftar kamar tersedia: kode kamar asli, harga per bulan, fasilitas yang sudah termasuk (AC, lemari). Layanan pribadi (WiFi) disebut terpisah: harga per orang per bulan, bukan bagian harga kamar. Tombol pesan menuju login atau daftar.

Tidak ada tombol bayar di halaman ini.

## Akun

### Daftar

Hanya calon penghuni. Nama, email, sandi. Sandi ditolak jika terlalu lemah. Setelah daftar, role `resident`.

### Masuk

Satu form untuk semua peran. Setelah masuk, sistem memindahkan sesuai role.

- Super admin → halaman akun pengelola.
- Pengelola satu kos → dasbor kos itu. Pengelola banyak kos → pilih kos dulu.
- Penghuni → beranda penghuni.

Pengelola tidak punya form daftar. Akun dibuat super admin.

### Super admin

Satu daftar: nama, email, kos yang dihubungkan, tombol buat akun pengelola. Form buat akun: nama, email, sandi awal, pilih kos yang boleh diurus (bisa lebih dari satu). Tidak ada menu kamar, tagihan, penghuni, atau laporan. Mengubah sandi sendiri ada di akun pengelola, bukan di sini.

## Penghuni

### Beranda

Sewa yang sedang berjalan, tagihan bulan ini (status), langganan pribadi yang masih aktif. Tagihan belum lunas menonjol.

### Pesan kamar

Langkah berurutan, satu kos:

1. Identitas sesuai form kos itu. Kolom inti: nama lengkap, telepon, email. Kolom tambahan hanya yang didefinisikan kos (NIK, foto KTP, atau tidak ada).
2. Pilih kamar tersedia. Kode dan harga kamar. Fasilitas kamar tampil sebagai keterangan, tidak bisa dicentang lepas.
3. Layanan pribadi. Centang bila mau. Jumlah langganan per orang (satu penghuni, satu WiFi; penghuni lain pesan sendiri). Boleh dilewati.
4. Lama sewa (bulan) dan cara bayar: per bulan, atau sekaligus.
5. Ringkasan nominal, lalu lanjut ke bayar tagihan pertama.

### Tagihan

Daftar tagihan milik akun ini saja. Buka satu tagihan: periode, baris (kamar, WiFi, atau hanya salah satu), total, status.

### Bayar

Pilih metode yang disediakan kos (contoh transfer BRI: nama bank, nomor rekening, atas nama). Unggah satu foto bukti. Setelah kirim, status tagihan `pending_review`. Penghuni tidak bisa mengubah status sendiri.

### Bukti

Setelah disetujui, penghuni melihat bukti dan QR di aplikasi, serta menerima email yang sama. Isi email: kos, kamar atau layanan, periode, nominal, status lunas, QR.

### Langganan

Daftar WiFi (atau layanan pribadi lain) milik penghuni. Mulai atau berhenti berlaku bulan depan, bukan menghapus tagihan yang sudah terbit.

## Pengelola

Semua layar di bawah terikat kos yang sedang dibuka. Pindah kos lewat pemilih, bukan dengan mengetik id kos di URL. Id kos orang lain di URL ditolak.

### Dasbor

Kamar terisi / kosong, tagihan belum lunas, pembayaran menunggu tinjauan.

### Data kos

Nama, alamat, deskripsi, tampil di halaman publik atau tidak, jenis kos (khusus putri, khusus putra, campur), rekening pembayaran. Jenis kos satu untuk seluruh lokasi, bukan per kamar.

### Kamar

Tabel kode, harga, status, fasilitas kamar. Form tambah/ubah memakai kode yang diketik pengelola, tidak diganti sistem. Hapus ditolak jika masih ada sewa aktif.

### Fasilitas

Tiga daftar terpisah, supaya tidak tercampur:

- Fasilitas kamar: menempel ke kamar, tanpa harga sendiri.
- Fasilitas umum: nama + catatan, tanpa harga.
- Layanan pribadi: nama, harga per orang per bulan, catatan (voucher atau cara lain), aktif/nonaktif.

### Form penghuni

Daftar isian tambahan kos ini. Tambah isian: label, tipe teks atau file, wajib atau tidak. Kos lain tidak melihat daftar ini.

### Penghuni dan sewa

Daftar penghuni kos ini. Buka satu penghuni: data inti, jawaban form, sewa, langganan. Bukan daftar kos lain.

### Pembayaran masuk

Antrean bukti berstatus menunggu. Buka satu: foto bukti, tagihan, nominal, penghuni. Tombol setujui atau tolak (alasan singkat). Setujui menyimpan status lunas, lalu mengirim email + QR. Jika email gagal, status tetap lunas dan pengelola bisa kirim ulang. Jangan setujui dua kali.

### Scan QR

Ada di dalam area pengelola, bukan halaman publik. Kamera atau tempel kode. Sistem cek tanda QR.

- Tanda tidak cocok: tolak, jangan tampilkan data.
- Transaksi kos lain: tolak.
- Cocok: tampilkan kos, penghuni, periode, baris tagihan, nominal, status sekarang, siapa yang terakhir meninjau.

Jika status belum lunas tetapi buktinya transaksi yang sama, tombol ubah jadi lunas. Aksi ini tidak membuat pembayaran baru. Nama pengelola dan waktu tercatat.

### Tagihan

Daftar per periode. Yang dibuat sistem (bulan berikut) muncul di sini. Pengelola boleh membuat tagihan layanan saja (WiFi tanpa kamar) bila ada pesanan seperti itu.

### Impor

Pilih jenis: kamar, penghuni, atau tagihan. Unggah CSV atau XLSX. Pratinjau beberapa baris sebelum masuk database. Kode kamar ditulis apa adanya. File selain jenis itu ditolak. Hasil: berhasil, atau gagal beserta catatan.

### Laporan

Satu halaman rekap: okupansi kamar, dan tagihan per periode (lunas, menunggu, belum bayar) beserta nominal. Filter bulan. Tombol ekspor CSV. Data hanya kos yang sedang dibuka.

## Email

Dua surat otomatis:

1. **Tagihan terbit.** Periode, baris, total, jatuh tempo, ajakan bayar lewat aplikasi.
2. **Bukti lunas.** Isi yang sama dengan halaman bukti, plus QR.

Tidak ada surat yang memuat sandi atau path file bukti.

## Aturan tampilan yang mengikat keamanan

- Foto bukti dan foto KTP tidak ditaruh di folder publik. Dibuka lewat aplikasi, hanya pemilik data atau pengelola kos itu.
- Pesan error tidak mengulang input mentah ke halaman.
- Form yang mengubah data memakai perlindungan CSRF.
- Tombol setujui, tolak, dan ubah status manual tidak muncul untuk penghuni.

## Di luar desain versi ini

- Login Google atau platform lain.
- Halaman karyawan atau absensi.
- Layar super admin untuk operasional kos.
