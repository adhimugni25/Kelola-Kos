# Rancangan: Persetujuan Pesanan Memulai Langganan Kos

## Tujuan

Pisahkan kontak pemesan dari akun pengelola. Email yang diberikan saat memesan hanya menjadi kontak untuk pesanan; akun pengelola dibuat terpisah oleh superadmin melalui menu Pengelola.

## Alur yang Dipilih

1. Pemesan mengirim pesanan dan bukti pembayaran. Email, nama, dan telepon di pesanan tetap menjadi informasi kontak.
2. Superadmin meninjau dan menyetujui pesanan. Dalam transaksi yang sama, aplikasi mengubah status pesanan menjadi `approved`, membuat kos, dan memulai langganan kos berdasarkan paket pesanan.
3. Persetujuan tidak membuat akun `users`, tidak menghubungkan akun ke kos, dan tidak mengirim tautan aktivasi akun.
4. Superadmin kemudian membuat akun pengelola melalui menu Pengelola dan memilih kos yang sudah dibuat.
5. Akun pengelola tetap menggunakan email dan kata sandi yang ditentukan superadmin, sesuai alur pengelolaan akun yang ada.

## Cakupan

- Ubah layanan persetujuan pesanan agar pembuatan kos dan langganan berjalan atomik/idempoten.
- Hentikan pembuatan akun pengelola dan token aktivasi dari persetujuan pesanan.
- Pertahankan email kontak pesanan untuk pemberitahuan pesanan; email persetujuan tidak boleh menyebut tautan aktivasi akun.
- Tampilkan langganan aktif pada kos setelah pesanan disetujui.
- Tambahkan tes bahwa persetujuan tidak membuat akun/aktivasi, membuat langganan, dan approval kedua tidak menduplikasi kos/langganan.
- Pesanan lama yang sudah disetujui tidak dimutasi otomatis.

## Bukan Tujuan

- Tidak mengubah email kontak pemesan menjadi email akun.
- Tidak mengubah autentikasi, aktivasi untuk alur akun lain, atau kebijakan pembuatan akun di menu Pengelola.
- Tidak mengubah struktur tabel kecuali penyelidikan menemukan kebutuhan skema yang sudah disetujui; pilihan awal adalah memakai tabel dan relasi yang ada.
- Tidak membuat backfill atau memperbaiki pesanan lama secara otomatis.

## Pendekatan

Gunakan relasi `PlanOrder`–`Kost`–`KostSubscription` yang sudah ada. Layanan approval dalam transaksi membuat kos lalu memanggil `KostSubscriptionService::startForOrder()` sebelum mengembalikan hasil. Hapus dependensi aktivasi akun dari approval dan sesuaikan email/halaman admin agar mengarahkan superadmin membuat pengelola secara terpisah. Perpanjangan kos yang sudah memiliki langganan tetap mengikuti logika layanan langganan.

## Verifikasi

- Approval berhasil: status `approved`, kos dan langganan aktif ada, `users`/`account_activations` tidak bertambah, email kontak tidak dipakai untuk akun.
- Approval berulang tidak menggandakan kos/langganan.
- Persetujuan tetap idempoten dan kegagalan transaksi tidak meninggalkan data parsial.
- Email kontak pemesan tetap tersimpan dan dipakai untuk pemberitahuan pesanan.
- Jalankan tes terkait, seluruh suite, dan pemeriksaan format.
