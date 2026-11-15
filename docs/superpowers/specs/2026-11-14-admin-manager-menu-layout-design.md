# Desain Layout Menu Admin dan Pengelola

## Intent

Merapikan semua halaman menu super admin dan pengelola kos selain dashboard
agar terlihat sebagai satu aplikasi yang profesional, mudah dipindai, dan tidak
memanjang tanpa batas ketika data bertambah.

## Goals

- Mempertahankan rail sisi kiri sebagai navigasi utama.
- Memindahkan menu umum `Dashboard`, `Password`, toggle dark/light, dan
  `Keluar` ke rail untuk super admin dan pengelola.
- Menyatukan pola layout halaman menu: header halaman, deskripsi, aksi utama,
  panel search/filter, konten, dan pagination.
- Menggunakan pagination server-side untuk daftar data besar.
- Menyediakan pagination angka seperti `1 2 3 ...` dengan navigasi halaman
  sebelumnya/berikutnya yang tetap aksesibel.
- Mempertahankan parameter search dan filter ketika pengguna berpindah halaman.
- Menambahkan search/filter yang relevan ke menu super admin dan pengelola kos.
- Memastikan tampilan tabel/kartu responsif tanpa mengubah route, otorisasi,
  query bisnis, atau perilaku form yang sudah ada.

## Non-goals

- Dashboard tidak diubah sebagai bagian dari pekerjaan ini.
- Tidak mengganti Laravel dengan framework frontend baru.
- Tidak memuat seluruh dataset ke browser hanya untuk melakukan pencarian.
- Tidak mengubah URL utama atau proses create/edit/delete.
- Tidak menggunakan slider visual sebagai pengganti pagination server-side.
- Tidak menampilkan ulang menu fitur dan menu akun yang sama di topbar.

## Pendekatan yang dipilih

### Pagination server-side + filter query string

Controller akan memakai `paginate()` atau `simplePaginate()` sesuai kebutuhan
halaman. Nilai search dan filter dibaca dari request, diterapkan ke query, lalu
dipertahankan dengan `withQueryString()` atau `appends()` pada paginator.

Alasan pemilihan:

- Hemat memori dan lebih aman untuk data besar.
- Sesuai dengan pola Laravel yang sudah digunakan aplikasi.
- URL dapat dibagikan dan di-refresh tanpa kehilangan filter.
- Tidak membutuhkan dependency JavaScript tambahan.

## Pola layout visual

Setiap halaman menu menggunakan pola berikut:

1. `page-head` berisi judul, deskripsi singkat, dan aksi utama.
2. `menu-toolbar` berupa panel glass dengan:
   - search bar yang memiliki label aksesibel;
   - filter dropdown/status/date sesuai jenis data;
   - tombol Terapkan dan Reset bila diperlukan.
3. `menu-content` menggunakan tabel ringkas pada desktop dan kartu/scroll
   horizontal yang terkontrol pada mobile.
4. `pagination` di bawah konten dengan angka halaman, halaman aktif yang jelas,
   tombol Sebelumnya/Berikutnya, dan state disabled.
5. Empty state yang menjelaskan hasil kosong dan menyediakan aksi yang relevan.

## Navigasi role-based

Untuk super admin dan pengelola, rail menjadi satu-satunya navigasi aplikasi
setelah login. Urutannya:

1. Dashboard.
2. Menu fitur sesuai role.
3. Pemisah visual.
4. Password.
5. Toggle dark/light.
6. Keluar melalui form `POST` yang sudah ada.

Topbar role-based hanya menampilkan brand/konteks halaman dan kontrol pembuka
rail pada perangkat kecil. Navigasi guest dan resident tetap memakai struktur
yang sudah ada karena keduanya tidak menggunakan dashboard rail role-based.

Label yang digunakan adalah **Password**, bukan **Ubah Sandi**. Route password
tetap menggunakan route yang sudah ada dan tidak diubah.

## Breakpoint responsif

### Mobile: `< 600px`

- Rail disembunyikan di luar viewport sebagai drawer.
- Tombol menu di topbar membuka dan menutup drawer.
- Drawer memiliki backdrop, dapat ditutup dengan tombol close atau Escape, dan
  tetap dapat diakses keyboard.
- Konten satu kolom.
- Toolbar search/filter tersusun vertikal.
- Tabel menggunakan kartu ringkas atau scroll horizontal yang terkontrol.

### Tablet: `600px–839px`

- Rail tampil sebagai rail ringkas yang dapat diperluas melalui tombol menu.
- Label menu dapat disembunyikan pada keadaan ringkas, tetapi ikon dan tooltip
  tetap tersedia.
- Konten utama satu kolom dengan panel yang dapat menjadi dua kolom jika ruang
  mencukupi.
- Toolbar search/filter dapat membungkus menjadi dua baris.

### Desktop: `≥ 840px`

- Rail tampil permanen dan sticky di sisi kiri.
- Label navigasi tampil bersama ikon.
- Topbar tidak menampilkan menu navigasi atau menu akun yang duplikatif.
- Konten utama menggunakan kolom fleksibel di sebelah rail.
- Toolbar search/filter tersusun horizontal.

Semua breakpoint harus mempertahankan target sentuh sekurang-kurangnya 44px,
focus-visible state, kontras tema, dan dukungan `prefers-reduced-motion`.

## Cakupan menu

### Super admin

- Pesanan: cari kode/nama/email, filter status dan rentang waktu bila tersedia.
- Kos dan langganan: cari nama/alamat, filter status langganan.
- Akun pengelola: cari nama/email, filter status/akses bila tersedia.
- Kanal pembayaran: cari nama/label, filter status aktif.

### Pengelola kos

- Kamar: cari kode kamar, filter status ketersediaan.
- Pembayaran: cari penghuni/periode, filter status dan periode.
- Fasilitas serta layanan: cari nama, filter jenis bila tersedia.
- Form penghuni: cari nama field, filter tipe/status bila tersedia.
- Impor: filter status dan tanggal.
- Laporan: tetap mempertahankan filter periode laporan, dengan tabel hasil yang
  ringkas dan tidak mengganggu export.
- Scan QR serta halaman form/detail: menggunakan shell dan toolbar yang sama
  bila memiliki daftar data, tetapi tidak dipaksa memiliki pagination jika
  datanya bukan daftar.

Jika suatu menu tidak memiliki dataset yang cocok untuk search/filter atau
datanya memang hanya satu form, halaman tetap memakai shell visual yang sama
tanpa menambahkan kontrol yang tidak berguna.

## Keputusan interaksi

- Submit search/filter menggunakan GET agar state tercermin di URL.
- Menekan Enter pada search bar menjalankan pencarian.
- Tombol Reset menghapus search, filter, dan mengembalikan halaman ke 1.
- Saat filter/search berubah, pagination selalu kembali ke halaman 1.
- Pagination angka menggunakan kelas aksesibel dan `aria-current="page"` pada
  halaman aktif.
- Tabel tidak memaksa seluruh kolom tampil pada mobile; kolom sekunder dapat
  disembunyikan atau dipindahkan ke detail sesuai konteks view.

## Batasan teknis

- Gunakan Blade, CSS custom properties yang sudah ada, dan komponen ikon yang
  sudah tersedia.
- Controller tetap menjadi tempat query dan filter; view tidak melakukan query
  database.
- Form create/edit/delete tetap memakai method, CSRF, validasi, dan route yang
  sudah ada.
- Perubahan harus kompatibel dengan light mode, dark mode, keyboard, dan
  prefers-reduced-motion.

## Kriteria selesai

- Semua halaman menu admin dan pengelola selain dashboard menggunakan shell
  layout yang konsisten.
- Daftar data besar memakai pagination angka `1 2 3 ...` server-side.
- Search/filter bekerja dan tetap terbawa saat berpindah halaman.
- Empty state, loading/error response server, dan mobile layout tetap jelas.
- Semua test yang ada tetap lulus dan ditambah test untuk search, filter,
  pagination, serta pelestarian query string.
