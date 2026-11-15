# Desain: slideshow fitur beranda

## Tujuan

Bagian “Yang bisa dilakukan” saat ini menampilkan lima demo sekaligus sehingga
terasa padat. Ganti menjadi slideshow yang menonjolkan satu fitur setiap kali,
lebih mudah dipahami di desktop maupun ponsel.

## Pengalaman yang dipilih

- Tampilkan satu fitur per slide dalam satu kartu besar; pertahankan demo grafik,
  kamar, tagihan, bukti bayar, dan impor yang sudah ada.
- Slide berpindah otomatis dengan jeda yang tenang. Sediakan tombol sebelumnya/
  berikutnya dan indikator yang dapat dipilih langsung.
- Hentikan auto-geser saat pengguna memfokuskan atau berinteraksi dengan slideshow;
  jangan melanjutkan otomatis setelah pilihan manual. Hormati `prefers-reduced-motion`
  dengan menonaktifkan auto-geser dan animasi transisi.
- Navigasi tetap bisa dipakai dengan keyboard, memiliki nama aksesibel, dan tidak
  menyampaikan slide aktif hanya lewat warna.

## Warna

- Dark mode memakai latar hitam/arang netral (tanpa cast hijau), panel terpisah jelas,
  dan teks utama maupun sekunder yang terbaca.
- Light mode tetap terang dengan batas panel yang jelas.
- Perbaiki kontras teks, status, batang grafik, legenda, dan indikator slideshow di
  kedua tema; warna tidak menjadi satu-satunya pembeda status.

## Batasan

- Tanpa dependensi JavaScript atau chart baru; tetap menggunakan Blade, CSS, dan JS
  vanilla yang ada.
- Tidak mengubah bagian kos, paket, FAQ, kontak, footer, atau URL anchor.
- Konten demo tetap data contoh, bukan data atau testimoni nyata.

## Pendekatan

1. Satu kartu penuh bergantian dengan tombol dan indikator (dipilih): paling ringkas
   dan mudah dibaca di layar kecil.
2. Kartu aktif dengan intipan slide berikutnya: lebih menunjukkan adanya konten lain,
   tetapi lebih padat pada ponsel.

Pendekatan pertama dipilih pengguna karena lebih sederhana. Implementasi dan interval
auto-geser akan mengikuti keputusan ini; angka interval dapat ditetapkan saat rencana
implementasi.
