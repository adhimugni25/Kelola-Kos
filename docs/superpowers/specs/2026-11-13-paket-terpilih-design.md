# Rancangan: Pilihan Paket Langganan

## Tujuan
Tandai paket 12 bulan sebagai rekomendasi tanpa membuat sorotannya permanen. Garis hijau, glow, dan tombol aksen menandai pilihan paket yang sedang dipilih pengguna.

## Cakupan
- Ketiga kartu paket dapat dipilih dengan klik pada kartu lewat kontrol radio keyboard-accessible yang terpisah di dalam kartu.
- Sorotan pilihan berpindah ke paket 3, 6, atau 12 bulan.
- Label “Paling hemat” tetap hanya menandai paket rekomendasi 12 bulan.
- Tombol “Pesan” masing-masing tetap menuju URL paketnya sendiri dan tidak berubah menjadi tombol pemilih.
- Pilihan dapat dijelajahi dengan tombol panah, Home, End, dan Space; gunakan pola radiogroup/radio dengan status ARIA, tanpa menaruh tautan Pesan di dalam kontrol radio.
- Pilihan awal: paket pertama (3 bulan).

## Bukan Tujuan
- Mengubah harga, rekomendasi, navigasi pemesanan, atau cara pemilihan tampilan harga total/per bulan.
- Menyimpan pilihan paket setelah halaman ditinggalkan.

## Pendekatan yang Dipilih
1. **Seluruh kartu bisa dipilih (dipilih):** pilihan terasa langsung, sorotan pindah saat kartu diklik, dan mendukung keyboard. Aksi tombol Pesan tetap terpisah.
2. **Hanya tombol Pesan yang memilih:** lebih sederhana, tetapi tidak memberi affordance pilihan pada seluruh kartu dan mencampur pemilihan dengan navigasi pemesanan.

Pendekatan pertama dipilih pengguna. Implementasi menggunakan status terpilih di DOM/JavaScript dan kelas CSS untuk garis, glow, serta gaya tombol. Penanda rekomendasi tetap independen dari status pilihan.

## Aksesibilitas dan Verifikasi
- Pastikan status `aria-checked` dan `tabindex` hanya menandai satu paket terpilih.
- Uji klik, navigasi keyboard, dan bahwa semua tombol Pesan tetap mengarah ke masa paket yang tepat.
- Jalankan build dan tes fitur terkait.

## Keputusan Implementasi
Perubahan saat ini mengarah ke rancangan ini, tetapi dokumen ini menunggu persetujuan pengguna sebelum pekerjaan implementasi dilanjutkan.
