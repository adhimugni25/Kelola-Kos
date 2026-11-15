# Rancangan: Upgrade UI Halaman Menu

## Tujuan

Membuat isi halaman menu selain dashboard untuk super admin, pengelola, dan user lebih profesional, rapi, serta mudah dipahami tanpa mengubah route, otorisasi, validasi, atau business logic.

## Pendekatan

Upgrade dilakukan pada komponen dan style bersama, bukan redesign halaman satu per satu. `x-menu-shell` menjadi sumber hierarki judul/subjudul/aksi; `x-menu-toolbar` dirapikan agar pencarian dan filter memiliki alignment serta label yang jelas; style tabel, chip, tombol, panel, empty state, dan pagination diseragamkan melalui CSS yang sudah ada. Desktop mempertahankan struktur tabel dan layout yang sekarang.

## Cakupan

- Konsistensi ukuran judul, subjudul, panel, tombol, status, dan pagination.
- Toolbar pencarian/filter yang lebih jelas dan tidak bertumpuk secara membingungkan.
- Tabel tetap terbaca dengan padding, alignment, dan batas konten yang lebih baik.
- Mobile memakai overflow tabel yang terkontrol dengan petunjuk visual, tanpa mengubah data atau tautan.
- Form dan halaman detail menu mendapatkan spacing serta grouping yang konsisten melalui selector bersama.
- Fokus keyboard, target sentuh minimum 44px, kontras, dan dark mode tetap dijaga.

## Bukan Tujuan

- Tidak mengubah controller, query, route, middleware, validasi, atau authorization.
- Tidak mengubah struktur data, label bisnis, atau urutan alur booking/pembayaran.
- Tidak membuat framework frontend baru atau dependency baru.
- Tidak mengubah desain dashboard utama.

## Verifikasi

Tambahkan/ubah regression assertions untuk kontrak komponen menu bila diperlukan. Jalankan test feature terkait, Pint jika PHP berubah, Blade cache, Vite build, dan full PHPUnit suite. Periksa diff untuk memastikan perubahan hanya pada komponen/style menu dan tidak menyentuh business logic.
