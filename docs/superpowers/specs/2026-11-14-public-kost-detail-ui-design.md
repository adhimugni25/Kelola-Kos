# Rancangan UI Detail Kos Publik

## Tujuan

Membuat halaman detail kos sebelum booking lebih profesional, elegan, dan mudah dipindai. Pengunjung harus dapat memahami identitas kos, pilihan kamar, fasilitas, layanan tambahan, dan tindakan berikutnya tanpa kebingungan.

## Keputusan

- Header detail memakai layout hero dua kolom pada desktop dan satu kolom pada mobile.
- CTA booking diletakkan dalam panel terpisah agar tetap menjadi tindakan utama.
- Kamar tersedia menggunakan grid card responsif dengan gambar 4:3 yang sudah tersedia pada model Room.
- Informasi kamar dipadatkan menjadi kode, nama, harga, fasilitas, dan deskripsi singkat.
- Fasilitas umum menggunakan grid compact. Layanan pribadi tetap berupa tabel karena data harga dan catatan lebih mudah dibandingkan dalam baris.
- Tidak menambah gambar kos fiktif, statistik, atau konten yang tidak tersedia.

## Batasan

- Tidak mengubah route, authorization, query, status kamar, atau booking flow.
- Tidak menambah dependency frontend atau tabel database.
- Tetap mendukung light/dark mode, keyboard focus, dan target sentuh minimal 44px.
- Gambar kamar menggunakan endpoint yang sudah ada dan placeholder saat gambar tidak tersedia.
