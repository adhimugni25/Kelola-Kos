# Navigation Shell Cleanup Design

## Intent

Menghilangkan rail ganda pada halaman pengelola, mengembalikan kontrol
`Password`, toggle tema, dan `Keluar` ke navbar atas, serta membuat posisi
navbar stabil ketika berpindah halaman.

## Goals

- Dashboard admin dan dashboard/detail kos tetap memakai rail internal yang
  sudah ada.
- Halaman menu selain dashboard hanya memiliki satu rail.
- Kontrol akun dan tema hanya tampil satu kali di navbar.
- Menu yang dipindahkan tidak bertumpuk atau terpotong pada desktop, tablet,
  dan mobile.
- Indikator navbar tidak bergeser karena jumlah item halaman berubah.
- Route, otorisasi, business logic, dan tampilan dashboard utama tetap aman.

## Non-goals

- Tidak mengubah route atau struktur database.
- Tidak mengubah isi dashboard utama.
- Tidak memindahkan navigasi guest/resident ke rail admin/manager.
- Tidak mengubah password yang tersimpan di `.env`.

## Approach

Menggunakan opsi minimal: layout global membedakan dashboard/detail kos dari
halaman menu. Dashboard/detail mempertahankan rail internal; halaman menu
lainnya menggunakan rail global. Navbar global selalu menyediakan area akun
yang ukurannya konsisten. Rail tidak lagi merender kontrol akun ketika kontrol
tersebut sudah berada di navbar.

Navbar diberi struktur slot yang stabil dan indikator ditempatkan relatif pada
area menu tetap. Animasi indikator hanya aktif ketika berpindah hover/focus,
sedangkan penempatan awal dan resize dilakukan tanpa transisi untuk mencegah
lompatan visual.

## Verification

- Feature tests memastikan dashboard admin/manager tidak menghasilkan rail
  ganda dan kontrol navbar hanya satu kali.
- Feature tests guest/resident tetap lulus.
- Build Vite dan full PHPUnit suite dijalankan setelah perubahan.
- Screenshot manual diperiksa pada dashboard, halaman menu, dan viewport
  mobile/tablet.
