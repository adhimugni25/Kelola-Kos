# Desain: grafik garis di beranda KelolaKos

## Tujuan

Hapus carousel slide fitur dan empat demo kamar/tagihan/bukti bayar/impor yang terasa kurang menarik. Ganti bagian fitur dengan satu grafik garis yang memberi konteks visual tentang produk, serta perbarui sambutan agar menjelaskan layanan dengan lebih profesional.

## Pengalaman

- Hero menyebut KelolaKos sebagai sistem untuk membantu pemilik mengelola kamar, penghuni, tagihan, dan pembayaran secara teratur.
- Bagian fitur menampilkan grafik garis SVG responsif dengan dua seri ilustratif: mitra kos dan pemesanan kamar.
- Data ditandai jelas sebagai “Simulasi, bukan data aktual”; tidak diklaim sebagai hasil KelolaKos.
- Hapus kontrol carousel dan empat demo. Pertahankan navigasi anchor `#fitur` dan bagian halaman lainnya.

## Pendekatan

1. SVG inline: tajam pada berbagai ukuran layar, tanpa dependensi baru, serta dapat diberi label aksesibel. Dipilih sebagai pendekatan profesional yang diminta pengguna.
2. Grafik CSS: lebih sedikit markup, tetapi sulit memberi sumbu, titik, dan pembacaan aksesibel dengan rapi.

## Batasan

- Jangan menambahkan Chart.js atau dependensi lain.
- Grafik hanya ilustrasi tren; hindari klaim angka tentang pertumbuhan atau penurunan kesalahan nyata.
- Tetap mengikuti palet tema terang/gelap dan struktur visual landing yang ada.

## Arah visual dan alasan keputusan

Membaca halaman ini sebagai landing page layanan operasional kos untuk pemilik/pengelola kos, dengan bahasa visual yang tenang dan informatif, dial ENERGY 2 / RHYTHM 2 / MOTION 1. Grafik menjadi fokus karena menyampaikan tren, garis aksen membedakan dua kategori; panel membingkai visual agar mudah dipindai; tipografi sans yang sudah dipakai situs menjaga keterbacaan; jarak lebar memberi ruang pada grafik. Data simulasi sengaja tidak diberi sumbu angka atau nilai absolut. Hover paket rekomendasi hanya memberi umpan balik saat diarahkan, sedangkan penanda teks tetap netral agar rekomendasi tidak tampak sebagai promosi berlebihan.
