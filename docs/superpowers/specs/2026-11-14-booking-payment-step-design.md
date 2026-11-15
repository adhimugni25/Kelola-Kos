# Desain: Tahap Pembayaran pada Pemesanan Kamar

## Intent

Pemesanan kamar harus memiliki tahap pembayaran yang jelas. Penghuni login terlebih dahulu, memilih kamar dan fasilitas tambahan, meninjau transaksi, memilih metode pembayaran, lalu baru membuat transaksi/invoice dan mengunggah bukti pembayaran.

## Alur yang Dipilih

1. Penghuni login.
2. Isi identitas dan data tambahan.
3. Pilih kamar yang tersedia.
4. Pilih fasilitas tambahan jika tersedia.
5. Pilih durasi sewa dan mode pembayaran.
6. Tinjau detail transaksi dan total.
7. Pilih kategori metode pembayaran: Bank, E-wallet, atau QRIS.
8. Pilih metode spesifik yang tersedia.
9. Tampilkan instruksi pembayaran lengkap: logo, nama provider/bank, nomor tujuan, dan nama pemilik rekening bila relevan.
10. Konfirmasi pemesanan. Sistem membuat lease pending dan invoice dengan metode pembayaran terpilih.
11. Penghuni mengunggah bukti pembayaran dari halaman invoice.

## Perubahan Perilaku

- Tahap `tinjau` tidak lagi langsung membuat lease dan invoice.
- Tahap baru `pembayaran` menyimpan pilihan `payment_channel_id` di draft session.
- Lease dan invoice baru dibuat setelah metode pembayaran dipilih dan konfirmasi akhir dikirim.
- Kamar dikunci dalam transaksi saat konfirmasi akhir, bukan saat memilih kamar.
- Jika kamar sudah diambil sebelum konfirmasi, transaksi dibatalkan dan penghuni diminta memilih kamar lain.
- Metode pembayaran yang dipilih harus aktif dan tersedia untuk kos tersebut.
- Detail metode pembayaran berasal dari `payment_channels`; tidak ada nomor rekening atau nama pemilik yang ditulis hard-code di Blade.
- Setelah transaksi dibuat, penghuni diarahkan ke invoice dan dapat mengunggah bukti seperti alur yang sudah ada.

## Tampilan

- Stepper menjadi: Identitas → Kamar → Layanan → Durasi → Tinjau → Bayar.
- Halaman pembayaran memakai kategori yang dapat dipilih dan daftar metode dalam kategori tersebut.
- Setiap metode ditampilkan sebagai kartu radio yang mudah dipilih, berisi logo/provider, nama, nomor tujuan, dan pemilik rekening bila ada.
- Detail instruksi lengkap tampil setelah metode dipilih.
- Tersedia tombol kembali ke tinjau tanpa kehilangan draft.
- Tombol konfirmasi dinonaktifkan sampai metode pembayaran dipilih.
- Tampilan responsif dan dapat digunakan dengan keyboard serta pembaca layar.

## Data dan Batasan

- Gunakan tabel dan model `payment_channels` yang sudah ada.
- Jangan menambah tabel atau mengubah skema jika kolom `type`, `name`, `account_number`, `account_name`, `instructions`, dan logo yang dibutuhkan sudah tersedia.
- Jika struktur logo belum ada, gunakan identitas visual berbasis inisial/provider terlebih dahulu; perubahan skema logo bukan bagian wajib tahap ini.
- Draft session hanya menyimpan ID channel dan data booking sementara, bukan rahasia pembayaran.
- Jangan menyimpan data kartu, PIN, OTP, atau kredensial e-wallet.
- Alur pembayaran paket langganan pemilik kos tetap terpisah dari alur booking kamar.

## Non-goals

- Tidak mengintegrasikan payment gateway otomatis.
- Tidak mengubah proses verifikasi bukti pembayaran oleh pengelola.
- Tidak membuat akun penghuni baru dari tahap pembayaran; login tetap wajib.
- Tidak mengubah invoice lama atau lease lama.

## Verifikasi

- Pengunjung yang belum login diarahkan ke login sebelum booking.
- Penghuni tidak dapat melewati tahap pembayaran tanpa channel aktif.
- Kategori dan metode pembayaran menampilkan data channel yang benar.
- Konfirmasi membuat tepat satu lease pending dan satu invoice dengan channel terpilih.
- Pemilihan kamar yang sudah tidak tersedia ditolak tanpa membuat lease/invoice parsial.
- Fasilitas tambahan dan total invoice tetap sesuai draft.
- Bukti pembayaran tetap dapat diunggah dari halaman invoice.
- Pengelola tetap dapat memverifikasi pembayaran sesuai channel yang dipilih.
