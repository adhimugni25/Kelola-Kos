# Desain — Halaman Pemilik Kos, Kanal Pembayaran, dan Pesanan Langganan

Tanggal: 2026-11-11
Status: menunggu persetujuan sebelum implementasi

## Tujuan

Memberi jalan bagi pemilik kos yang belum punya akun untuk mengenal sistem,
menghubungi pemilik sistem, lalu memesan langganan dan membayar tanpa harus
mendaftar sendiri. Setelah super admin mengonfirmasi, akun pengelola dibuat
dan diaktifkan lewat email.

Sekaligus merapikan halaman utama dan mengganti tombol tema teks menjadi
toggle geser dengan ikon bulan dan matahari.

## Keputusan yang sudah disepakati

- Paket langganan: 3, 6, dan 12 bulan. Harga awal 450.000 / 800.000 /
  1.400.000, disimpan di config agar mudah diganti.
- Pembayaran memakai kanal manual: transfer bank, virtual account, e-wallet,
  dan QRIS. Tidak ada integrasi payment gateway pada tahap ini.
- Kanal diatur pengelola per kos; kanal global untuk pesanan langganan diatur
  super admin.
- Pembayar mengunggah bukti; pengelola atau super admin memverifikasi.
- Email berisi tautan aktivasi, bukan sandi mentah.
- Masa aktif langganan melekat pada **kos**, bukan pada akun pengelola. Satu
  kos boleh punya beberapa akun pengelola lewat pivot `kost_managers` yang
  sudah ada.
- Masa aktif mulai dihitung saat tautan aktivasi dipakai, bukan saat pesanan
  disetujui. Saat habis, akses tidak dikunci; hanya tampil pengingat.
- Pekerjaan dibagi tiga tahap: halaman utama + toggle, kanal pembayaran,
  lalu alur pesanan langganan.

## Ruang lingkup

### Tahap A — Halaman utama dan toggle tema

- Hero dengan penjelasan singkat dan ajakan menghubungi.
- Daftar kos publik yang sudah ada tetap dipertahankan.
- Bagian jasa: kamar dan fasilitas, penghuni dan sewa, tagihan otomatis,
  pembayaran banyak kanal + bukti QR, impor CSV/XLSX, laporan dan ekspor.
- Paket 3/6/12 bulan beserta harga dan tombol pesan.
- Langkah mulai: pilih paket, bayar, konfirmasi, akun aktif.
- Q&A dalam elemen `<details>`.
- Ajakan menghubungi: email utama, media sosial, dan WhatsApp.
- Footer berisi nama pemilik sistem, email, alamat, media sosial, dan hak cipta.
- Toggle tema geser: ikon matahari di kiri, bulan di kanan, knop bergeser,
  `role="switch"`, `aria-checked`, tersimpan di `localStorage`, mengikuti
  preferensi sistem saat pertama dibuka.

Kontak dan paket diambil dari `config/kelola.php`. Nilai awal berupa
placeholder yang jelas dan mudah diganti, bukan data karangan yang terlihat asli.

### Tahap B — Kanal pembayaran

- Tabel `payment_channels` dengan cakupan `kost_id` nullable: `null` berarti
  kanal global milik super admin, selain itu milik kos.
- Jenis: `bank_transfer`, `virtual_account`, `ewallet`, `qris`.
- Kolom: `type`, `label`, `provider`, `account_name`, `account_number`,
  `instructions`, `qr_path`, `is_active`, `sort_order`.
- Pengelola mengelola kanal kosnya di `/manage/kosts/{kost}/channels`.
- Super admin mengelola kanal global di `/admin/channels`.
- Penghuni memilih kanal aktif milik kosnya saat membayar tagihan. Kanal
  disalin ke `payments.method` sebagai label saat itu, dan
  `payments.payment_channel_id` menyimpan rujukannya.
- QRIS disimpan di disk privat dan ditampilkan sebagai data URI; tidak ada
  URL publik langsung.
- Kanal nonaktif tidak muncul untuk pembayar baru, tetapi pembayaran lama
  tetap menampilkan label yang tersimpan.

### Tahap C — Pesanan langganan pemilik kos

Alur:

1. Pemilik kos memilih paket di beranda, mengisi nama, email, telepon, nama
   dan alamat kos, memilih kanal pembayaran global, lalu mengirim pesanan.
2. Sistem membuat `plan_orders` dengan kode publik acak, harga snapshot, dan
   status `pending_payment`.
3. Halaman `/pesanan/{code}` menampilkan ringkasan, instruksi kanal, dan
   formulir unggah bukti. Kode cukup panjang dan acak sebagai kunci akses.
4. Setelah bukti diunggah, status menjadi `submitted`.
5. Dashboard super admin menampilkan jumlah pesanan `submitted`. Halaman
   `/admin/orders` memuat daftar dan detail, termasuk bukti dan riwayat.
6. Super admin menyetujui atau menolak dengan alasan.
   - Setujui: dalam transaksi, pesanan dikunci, akun pengelola dibuat, kos
     dibuat dari nama dan alamat pesanan, akun dihubungkan ke kos lewat
     `kost_managers`, token aktivasi dibuat, status `approved`, lalu email
     dikirim. Bila email sudah dipakai akun lain, persetujuan ditolak dan
     super admin harus menyelesaikannya manual.
   - Tolak: status `rejected`, alasan tampil di halaman pesanan, dan pemesan
     boleh mengunggah bukti baru tanpa membuat pesanan baru.
7. Email berisi ringkasan pembayaran dan tautan aktivasi berlaku 7 hari.
8. Halaman aktivasi meminta sandi baru (minimal 10 karakter, huruf dan angka).
   Token di-hash, sekali pakai; setelah berhasil, email pengelola dianggap
   terverifikasi dan tautan tidak bisa dipakai lagi.
9. Saat aktivasi berhasil, langganan kos dimulai: `kost_subscriptions` dibuat
   dengan `starts_on` hari itu dan `ends_on` sesuai paket. Bila kos sudah
   punya langganan aktif, masa aktif diperpanjang dari tanggal berakhirnya.

Persetujuan bersifat idempoten: menekan dua kali tidak membuat dua akun atau
dua kos.

## Model data

### plan_orders

| Kolom | Tipe | Catatan |
|---|---|---|
| id | bigint PK | |
| code | string unik | kunci halaman publik |
| plan_months | unsigned int | 3, 6, atau 12 |
| plan_label | string | snapshot |
| amount | unsigned bigint | snapshot harga |
| full_name | string | |
| email | string | |
| phone | string | |
| kost_name | string | |
| kost_address | text | |
| note | text nullable | |
| payment_channel_id | FK nullable | kanal global saat memesan |
| method | string nullable | snapshot label kanal |
| proof_path | string nullable | disk privat |
| status | enum | `pending_payment`, `submitted`, `approved`, `rejected` |
| reject_reason | string nullable | |
| reviewed_by | FK users nullable | |
| reviewed_at | timestamp nullable | |
| user_id | FK users nullable | akun pengelola yang dibuat |
| kost_id | FK kosts nullable | kos yang dibuat saat persetujuan |
| timestamps | | |

### kost_subscriptions

Masa aktif langganan per kos. Satu kos bisa punya banyak baris riwayat
perpanjangan; hanya satu yang aktif pada satu waktu.

| Kolom | Tipe | Catatan |
|---|---|---|
| id | bigint PK | |
| kost_id | FK kosts | cascade |
| plan_order_id | FK plan_orders nullable | asal pesanan |
| plan_months | unsigned int | snapshot |
| starts_on | date | |
| ends_on | date | |
| status | enum | `active`, `expired` |
| timestamps | | |

### account_activations

| Kolom | Tipe | Catatan |
|---|---|---|
| id | bigint PK | |
| user_id | FK users | cascade |
| token_hash | string unik | hash SHA-256 token mentah |
| expires_at | timestamp | 7 hari |
| used_at | timestamp nullable | |
| timestamps | | |

### payments (tambahan)

- `payment_channel_id` FK nullable ke `payment_channels`.
- `method` tetap dipakai sebagai snapshot label.

### payment_channels

Sudah dijelaskan pada Tahap B.

## Konfigurasi

`config/kelola.php` ditambah:

- `owner`: nama, email, whatsapp, instagram, facebook, alamat.
- `plans`: daftar paket dengan `months`, `label`, `price`, `note`.
- `activation_expire_days`: 7.

Semua nilai dapat ditimpa lewat `.env` bila perlu. Harga dan kontak tidak
di-hardcode di Blade.

## Antarmuka

### Beranda

Urutan section: hero, daftar kos publik, jasa, paket, cara mulai, Q&A,
ajakan menghubungi, footer. Gaya tetap glassmorphism dan palet lime yang ada.
Toggle tema diletakkan di topbar menggantikan tombol "Tema".

### Pesanan

- Form pesanan: paket terpilih, data pemesan, kanal pembayaran, ringkasan
  harga, tombol kirim.
- Halaman status: kode pesanan, status, instruksi, unggah bukti, alasan
  penolakan, dan instruksi aktivasi bila disetujui.
- Semua form memakai `@csrf`.

### Super admin

- Badge jumlah `submitted` di navigasi/dashboard.
- Daftar pesanan dengan filter status sederhana.
- Detail pesanan: data pemesan, paket, bukti, tombol setujui/tolak,
  dan tombol kirim ulang email aktivasi.
- Daftar kos menampilkan masa aktif langganan dan peringatan bila tinggal
  30 hari atau kurang.

### Pengelola

- Halaman kanal pembayaran: daftar, tambah, ubah, nonaktifkan.
- Halaman pembayaran yang sudah ada tetap, dengan kolom kanal.
- Dasbor menampilkan masa aktif kos dan pengingat perpanjangan. Tidak ada
  pemblokiran akses saat langganan habis.
- Beberapa akun pengelola boleh terhubung ke kos yang sama; pengaturan akun
  tetap dilakukan super admin.

## Keamanan

- Kode pesanan 32 karakter acak, tidak berurutan.
- Form pesanan dan unggah bukti dibatasi rate limit.
- Bukti pesanan disimpan di `storage/app/private` dan hanya dibuka super admin
  lewat kontroler berizin.
- QRIS disimpan privat dan dikirim sebagai data URI.
- Validasi unggahan: jpg, jpeg, png, pdf, maksimal 4 MB.
- Token aktivasi di-hash, sekali pakai, kedaluwarsa.
- Persetujuan tidak pernah mengubah akun yang sudah ada. Jika email sudah
  terpakai, persetujuan berhenti dan super admin menyelesaikannya manual.
- Pembuatan akun, kos, dan langganan dibungkus transaksi dan kunci baris.
- Email tidak pernah memuat sandi mentah.
- Kanal kos lain tidak bisa dipakai untuk tagihan kos sendiri; validasi
  kepemilikan dilakukan di server.

## Email

1. **Pesanan diterima** — kode, paket, total, status, tautan halaman pesanan.
2. **Pembayaran disetujui** — ringkasan, tautan aktivasi, masa berlaku.
3. **Pembayaran ditolak** — alasan dan tautan unggah ulang.

Pengiriman email gagal tidak membatalkan persetujuan; kesalahan dicatat dan
super admin bisa mengirim ulang.

## Non-goals

- Integrasi payment gateway, webhook, atau pembuatan VA/QRIS dinamis.
- Perpanjangan otomatis atau penagihan berulang langganan.
- CMS untuk mengubah teks beranda tanpa deploy.
- Pemblokiran akses saat langganan kos habis.
- Pengelola mengundang admin lain sendiri; penambahan akun tetap lewat super
  admin.
- Verifikasi dokumen usaha pemilik kos.

## Risiko dan penanganan

- **Email masuk spam atau tidak dibaca.** Sediakan kirim ulang dan tampilkan
  status aktivasi di halaman pesanan.
- **Harga berubah setelah pesanan.** Harga disimpan sebagai snapshot.
- **Kanal dihapus setelah dipakai.** Pembayaran menyimpan label snapshot.
- **Pesanan ganda dari orang yang sama.** Tidak digabung otomatis; super admin
  dapat menolak salah satunya. Kode berbeda tetap aman.
- **Aktivasi tautan diteruskan.** Token sekali pakai dan kedaluwarsa membatasi
  penyalahgunaan.
- **Langganan habis tetapi akses tetap terbuka.** Ini disengaja agar demo tidak
  terhenti; super admin tetap melihat masa aktif dan bisa menindaklanjuti.
- **Email sudah dipakai akun lain.** Persetujuan ditolak; tidak ada perubahan
  peran atau sandi otomatis.
- **Beberapa pengelola pada satu kos.** Pivot `kost_managers` sudah mendukung;
  yang perlu dijaga adalah tampilan masa aktif tetap per kos, bukan per akun.

## Rencana pengujian

- Beranda menampilkan jasa, paket, Q&A, kontak, footer, dan toggle dengan ikon.
- Toggle menyimpan pilihan dan menghormati preferensi sistem.
- Pesanan: validasi, harga snapshot, kode acak, status awal.
- Unggah bukti: tipe dan ukuran, tersimpan privat, status berubah.
- Super admin: badge, daftar, detail, setujui membuat akun + kos + email,
  klik dua kali tidak menggandakan, tolak menyimpan alasan, kirim ulang email.
- Persetujuan dengan email yang sudah terdaftar ditolak tanpa mengubah akun.
- Aktivasi: set sandi, token sekali pakai, kedaluwarsa ditolak, langganan kos
  dimulai, dan perpanjangan menambah dari tanggal berakhir.
- Masa aktif kos tampil di dasbor pengelola dan daftar kos super admin; tidak
  memblokir akses saat habis.
- Dua akun pengelola yang terhubung ke kos yang sama sama-sama bisa membuka
  pengelolaan kos.
- Kanal: CRUD terisolasi per kos, kanal nonaktif tidak muncul, snapshot pada
  pembayaran, QRIS tampil dari berkas privat.
- Penghuni tidak bisa memakai kanal kos lain.
- Regresi: 99 tes lama tetap lulus.

## Yang perlu diputuskan atau diisi pemilik

- Nama pemilik sistem, email kontak, nomor WhatsApp, akun media sosial, dan
  alamat untuk footer.
- Nomor rekening/VA/e-wallet dan gambar QRIS sebenarnya.
- Alamat email pengirim dan konfigurasi SMTP produksi.

Sementara itu dipakai placeholder di config dan kanal contoh yang jelas
ditandai belum aktif.
