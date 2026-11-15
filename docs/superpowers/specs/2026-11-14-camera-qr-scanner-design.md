# Rancangan: Scan QR dengan Kamera untuk Pengelola

## Tujuan

Menambahkan pemindaian QR bukti pembayaran menggunakan kamera pada halaman Scan QR pengelola, tanpa mengubah endpoint atau aturan validasi pembayaran yang sudah ada.

## Pendekatan yang dipilih

Gunakan library scanner QR ringan yang dibundel melalui Vite. Halaman menyediakan tombol mulai/berhenti kamera, area preview video, dan input URL manual sebagai fallback. Payload hasil scan hanya dimasukkan ke input dan form POST yang sudah ada tetap menjadi sumber pemrosesan.

## Keamanan dan batasan

- Server tetap memvalidasi URL, signature/HMAC, receipt, dan `kost_id`; hasil kamera tidak dipercaya.
- Kamera hanya aktif setelah tindakan eksplisit pengelola dan dapat dihentikan.
- Jika izin kamera ditolak, perangkat tidak mendukung kamera, atau scanner gagal, input manual tetap tersedia dengan pesan yang jelas.
- Tidak mengubah route, controller, parse QR, authorization middleware, atau business logic pembayaran.
- Tidak menyimpan frame kamera atau payload QR ke browser storage.

## Perubahan

- Tambahkan dependency scanner QR ringan ke `package.json` dan lockfile.
- Tambahkan modul JavaScript khusus halaman scan yang menangani lifecycle scanner dan mengisi input.
- Tambahkan markup kontrol kamera pada Blade scan serta styling responsif dan aksesibel.
- Tambahkan regression assertions untuk hook kamera, fallback manual, dan form POST yang tetap digunakan.

## Verifikasi

Jalankan focused feature tests, Pint jika PHP berubah, Blade cache, Vite build, dan full PHPUnit suite.
