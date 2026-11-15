# Desain Responsif Area Pengelola dan Penghuni

## Tujuan

Membuat area pengelola tetap optimal untuk pekerjaan laptop, tetapi nyaman ketika dibuka lewat HP. Area penghuni mengutamakan penggunaan mobile, khususnya memilih kamar, menyelesaikan pemesanan, mengirim pembayaran, dan membaca tagihan.

## Pendekatan

1. Perbaikan per area pengguna, dimulai dari pengelola lalu penghuni. Setiap alur dapat diuji utuh dan perubahan desktop lebih mudah dijaga.
2. Perbaikan per jenis komponen lintas area. Konsisten, tetapi lebih sulit memvalidasi pengalaman tiap pengguna.

Dipilih pendekatan pertama karena tugas pengguna dan pola layar berbeda: pengelola bekerja dengan data operasional, penghuni mengikuti alur transaksi.

## Cakupan

- Pengelola: navigasi, dashboard, daftar operasional, tabel, dan formulir utama responsif; desktop tetap menjadi layout utama.
- Penghuni: dashboard, pemesanan kamar, pembayaran, dan tagihan mobile-first.
- Pertahankan endpoint, validasi bisnis, dan kemampuan desktop yang ada.
- Tidak termasuk redesign halaman publik/admin atau perubahan fitur backend.

## Batasan dan verifikasi

- Gunakan Blade/CSS/JavaScript dan token desain proyek saat ini, tanpa dependensi baru.
- Pertahankan akses keyboard, label form, fokus terlihat, serta menu yang berfungsi.
- Periksa viewport sekitar 375 px dan ukuran desktop lebar; tidak boleh ada overflow horizontal.
- Tambahkan atau sesuaikan feature tests untuk markup/interaksi responsif yang dapat diuji server-side, lalu jalankan build.
- Cakupan file final ditetapkan setelah audit halaman aktif; perbaikan dikerjakan per tahap dengan test masing-masing.
