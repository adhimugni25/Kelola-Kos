# Rancangan: Gambar Utama Kamar

## Tujuan

Pengguna dapat melihat gambaran kamar sebelum memilihnya dalam alur booking. Pengelola dapat mengunggah satu gambar utama untuk setiap kamar.

## Keputusan desain

- Satu gambar utama per kamar, disimpan pada disk lokal yang sudah digunakan aplikasi.
- Gambar asli boleh memiliki ukuran dan rasio apa pun.
- Area gambar pada card pilihan kamar menggunakan rasio tetap 4:3 dengan `object-fit: cover`, sehingga semua card memiliki tinggi visual yang sama.
- Kamar tanpa gambar menampilkan placeholder informatif dengan ukuran area yang sama.
- Gambar baru menggantikan gambar lama; gambar lama dihapus dari storage.
- Menghapus kamar juga menghapus gambar terkait.

## Batasan

- Tidak mengubah route booking, aturan status kamar, validasi pemilihan kamar, atau alur pembayaran.
- Format upload: JPG, JPEG, PNG, dan WEBP; maksimum 4 MB.
- Tidak menambah dependency frontend.
- Gambar ditampilkan sebagai media dekoratif/informatif dengan `alt` yang sesuai.

## Verifikasi

Feature test mencakup upload gambar saat create/update, penggantian gambar lama, validasi file tidak sah, cleanup saat delete, dan markup gambar/placeholder pada halaman pemilihan kamar. Jalankan Pint, cache Blade, build Vite, test terfokus, dan full PHPUnit suite.
