# Rancangan: Label Sidebar Mobile

## Tujuan

Memastikan navigasi super admin dan pengelola kos dapat ditemukan dan digunakan di layar mobile. Drawer menampilkan ikon di kiri dan nama menu di kanan, termasuk menu kos milik pengelola.

## Cakupan

- Gunakan rail Blade yang sama di desktop dan mobile; tautan serta aturan role tidak diduplikasi.
- Tambahkan teks label pada tautan rail admin dan pengelola. Teks terlihat di desktop sesuai pola saat ini dan selalu terbaca di drawer mobile.
- Drawer mobile berbentuk kolom, dapat discroll vertikal, dan setiap baris menu memiliki target sentuh minimal 44px.
- Hilangkan konflik breakpoint yang membuat drawer berubah menjadi baris horizontal.
- Pastikan tombol buka, tutup, backdrop, Escape, serta fokus tetap bekerja.
- Pertahankan route, otorisasi, status aktif, navigasi resident, dan business logic.

## Bukan Tujuan

- Tidak membuat menu/rail mobile terpisah.
- Tidak mengubah isi dashboard atau menambahkan fitur baru.
- Tidak mengubah ukuran breakpoint atau dependency.

## Pendekatan

Alternatif yang dipertimbangkan: (1) memakai rail yang sama dengan label teks, dipilih karena mempertahankan satu sumber kebenaran; (2) membuat navigasi mobile terpisah, ditolak karena rawan berbeda dari menu desktop. CSS mengatur visibilitas dan susunan ikon-label pada drawer; JavaScript hanya menangani perilaku drawer yang sudah ada.

## Verifikasi

Feature tests memastikan label dan hook rail tampil untuk admin/pengelola serta tautan tetap mengarah ke route yang sesuai. Jalankan tes navbar/auth, formatter bila PHP berubah, Blade cache, build Vite, dan full test suite.
