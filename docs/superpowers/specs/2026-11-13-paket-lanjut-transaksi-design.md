# Rancangan: Paket Dipilih lalu Lanjut Transaksi

## Tujuan

Membuat alur halaman publik lebih jelas: pengunjung memilih satu paket terlebih dahulu, kemudian menekan tombol paket untuk masuk ke form pesanan yang akan diproses oleh superadmin.

## Cakupan

- Kartu paket tetap dapat dipilih dengan klik kartu atau keyboard.
- Satu kartu memiliki status pilihan yang terlihat jelas melalui highlight, status teks, dan status ARIA.
- Tombol pada kartu terpilih memakai label aksi utama `Lanjutkan dengan paket ...`.
- Tombol pada kartu lain tetap mengarahkan langsung ke form paket tersebut dengan label `Pesan ...`.
- URL tujuan tetap `/pesan/{bulan}` sehingga alur pembuatan pesanan, unggah bukti, dan persetujuan superadmin tidak berubah.
- Tes markup/aksesibilitas dan build frontend diperbarui atau ditambahkan sesuai kebutuhan.

## Bukan Tujuan

- Tidak mengubah tabel, status pesanan, pembayaran, atau proses persetujuan superadmin.
- Tidak membuat pengguna login sebelum mengirim pesanan.
- Tidak mengubah harga, durasi, atau paket yang tersedia.

## Pendekatan yang Dipilih

Kartu tetap memakai pola `radiogroup`/`radio` agar pengunjung bisa membandingkan paket sebelum melanjutkan. JavaScript memperbarui kelas terpilih, `aria-checked`, status teks, dan label tombol saat pilihan berpindah. Tautan tombol tetap terpisah dari kontrol radio agar navigasi ke form transaksi tidak tercampur dengan aksi memilih.

Pendekatan menjadikan seluruh kartu sebagai tautan tidak dipilih karena melewati tahap pemilihan yang diinginkan pengguna. Perubahan hanya berada pada presentasi dan interaksi halaman publik.

## Keputusan Implementasi

- Paket pertama tetap menjadi pilihan awal.
- Tombol pilihan awal menampilkan aksi `Lanjutkan dengan paket 3 bulan`.
- Semua status tetap dapat dipahami tanpa mengandalkan warna saja.
- Setelah implementasi, jalankan tes fitur terkait, seluruh test suite, build Vite, dan `git diff --check`.
