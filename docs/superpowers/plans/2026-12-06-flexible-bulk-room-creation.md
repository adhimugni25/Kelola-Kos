# Flexible Bulk Room Creation Implementation Plan

**Goal:** Membuat penambahan kamar massal tetap cepat dan fleksibel tanpa mewajibkan foto atau pola nama file foto.

**Architecture:** Validasi rentang kode tetap berada di `RoomCodeRange`; `RoomController` akan membuat kamar dengan `image_path` nullable dan hanya memasangkan file yang nama dasarnya cocok dengan kode. Foto yang tidak cocok dilewati dan dilaporkan melalui flash warning.

**Tech Stack:** Laravel, Eloquent, PHPUnit, Blade, vanilla JavaScript.

## Scope

- Foto upload menjadi opsional di Blade dan controller.
- Kamar tanpa foto tetap dibuat.
- Foto cocok tetap disimpan dan dipasang ke kamar.
- Foto tidak cocok tidak membatalkan proses dan diberi peringatan.
- Rentang kode tetap memakai prefix/suffix yang sama dan nomor akhir tidak lebih kecil.
- Tidak mengubah schema database atau batas maksimum 300 kamar.

## Tasks

### Task 1: Regression coverage

- Tambahkan tes feature untuk bulk room tanpa foto.
- Tambahkan tes untuk foto yang cocok dan foto yang tidak cocok.
- Pastikan validasi rentang kode invalid tetap ditolak.
- Jalankan tes sebelum implementasi dan pastikan tes baru gagal pada perilaku lama.

### Task 2: Flexible controller behavior

- Hapus kewajiban foto dari validasi dan hapus validasi `missingCodes`.
- Bangun peta foto berdasarkan nama file tanpa ekstensi hanya untuk kode yang dihasilkan.
- Abaikan file yang tidak cocok, tanpa menyimpan file tersebut.
- Simpan kamar dengan `image_path` null jika tidak ada foto cocok.
- Pertahankan cleanup file jika transaksi gagal.
- Kirim warning untuk nama file foto yang dilewati.

### Task 3: Form copy and interaction

- Hapus `required` dari input foto.
- Ubah teks form agar menjelaskan foto opsional dan pencocokan otomatis hanya jika nama file sama dengan kode.
- Pertahankan preview kode dan status submit.

### Task 4: Verification

- Jalankan Pint untuk file PHP yang berubah.
- Jalankan tes feature terkait lalu seluruh test suite.
- Periksa diff dan pastikan tidak ada perubahan schema atau file upload yang tidak terkait.
