# Desain Navigasi Samping Dashboard

## Intent

Menjadikan rail kiri sebagai navigasi utama untuk super admin dan pengelola kos,
sehingga semua halaman dashboard terasa sebagai satu aplikasi yang konsisten.
Perpindahan menu tetap membuka halaman fitur yang sesuai; perubahan ini hanya
menyatukan kerangka navigasi dan visualnya.

## Goals

- Memindahkan navigasi fitur admin dan pengelola dari subnav ke rail kiri.
- Menggunakan rail yang sama pada dashboard, halaman daftar, formulir, detail,
  laporan, pembayaran, dan fitur terkait.
- Mempertahankan seluruh route, otorisasi, data, dan perilaku fitur yang ada.
- Menyederhanakan topbar agar tidak menduplikasi navigasi fitur.
- Menjaga dukungan mode terang/gelap, keyboard focus, label aksesibilitas, dan
  layout mobile.

## Non-goals

- Tidak menggabungkan isi halaman fitur menjadi satu halaman dashboard.
- Tidak mengubah URL, controller, query, atau alur bisnis.
- Tidak mengubah navigasi resident dan halaman publik kecuali diperlukan agar
  topbar bersama tetap aman.

## Pendekatan yang dipertimbangkan

1. **Rail sebagai navigasi fitur, topbar minimal — dipilih.**
   Partial rail reusable dirender oleh shell halaman admin/pengelola. Topbar
   menyisakan brand, konteks akun, toggle tema, dan logout. Ini paling sesuai
   dengan referensi dan membatasi perubahan pada presentasi.
2. **Semua kontrol dipindahkan ke rail.**
   Lebih mirip referensi, tetapi membuat rail terlalu padat dan memperbesar
   perubahan responsif serta aksesibilitas.
3. **Rail hanya di dashboard.**
   Perubahan kecil, tetapi halaman fitur tetap terlihat sebagai halaman terpisah
   dengan subnav sehingga masalah konsistensi tidak terselesaikan.

## Keputusan desain

- Buat partial navigasi reusable untuk konteks admin dan konteks satu kos.
- Active state dihitung dari `request()->routeIs(...)`, bukan dari URL manual.
- Rail desktop bersifat sticky; pada layar kecil berubah menjadi bar horizontal
  yang dapat di-scroll.
- Link yang membutuhkan `$kost` menerima model kost dari view yang sudah ada.
- Rail tetap menggunakan `x-dash-icon` dan token CSS tema yang sudah tersedia.
- Topbar tidak lagi menampilkan link fitur admin/pengelola, tetapi link umum
  (dashboard sesuai role, ubah sandi, logout, tema) tetap dipertahankan.
- Halaman `/manage` menggunakan rail konteks portofolio dan halaman
  `/manage/kosts/{kost}` menggunakan rail konteks kos.

## Ruang perubahan

- `resources/views/components/layout.blade.php`: topbar role-aware yang minimal.
- Partial baru untuk rail admin dan rail pengelola.
- View admin serta manage yang saat ini menyertakan `admin.partials.nav` atau
  `manage.partials.nav`: gunakan shell rail bersama.
- `resources/css/app.css`: layout halaman dengan rail, state aktif, responsive,
  dan penghapusan kebutuhan visual subnav.
- Test navigasi untuk memastikan active state dan link utama tetap tersedia.

## Kriteria selesai

- Tidak ada navigasi fitur admin/pengelola yang tampil di topbar.
- Semua halaman admin dan pengelola yang relevan menampilkan rail sisi yang
  sama sesuai konteksnya.
- Klik setiap item rail tetap menuju route fitur yang benar.
- Test fitur dan test navigasi lulus.
- Build frontend lulus.
