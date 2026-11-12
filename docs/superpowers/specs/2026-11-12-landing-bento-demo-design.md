# Landing Bento Demo — Design (revisi halaman awal)

Tanggal: 2026-11-12
Status: menunggu persetujuan
Menggantikan bagian "Fitur" dan "Paket" pada `2026-11-12-landing-profesional-design.md`.

## Kenapa

Halaman sekarang menjelaskan produk, bukan memperlihatkannya. Enam kartu fitur berisi
6 judul + 6 kalimat (sekitar 36 baris) sebelum pengunjung sampai ke harga. Mockup
dasbor di hero statis. Bagian paket hanya menampilkan total harga, tanpa harga per
bulan, pembanding, atau penghematan — secara visual terasa polos meski angkanya
menarik.

Tujuan revisi: memangkas teks, menggantinya dengan bukti visual yang bisa dicoba,
dan membuat bagian paket mudah dibandingkan.

## Tujuan

- Pengunjung memahami kemampuan utama dalam sekali pandang, tanpa membaca paragraf.
- Setiap klaim fitur punya demonstrasi kecil yang bisa diketuk atau difokuskan.
- Paket bisa dibandingkan dalam dua mode: total dan per bulan, dengan penghematan
  yang eksplisit.
- Teks penjelas di bawah hero dan bagian fitur berkurang sekitar setengah.
- Tetap terang/gelap, tetap aksesibel, tetap tanpa pustaka grafik baru.

## Bukan tujuan

- Tidak menampilkan data penghuni asli. Semua demo memakai data contoh berlabel
  "Contoh data".
- Tidak menambah testimoni, logo klien, atau angka yang tidak bisa dibuktikan.
- Tidak mengubah bagian kos, FAQ, kontak, dan footer.
- Tidak memakai Chart.js/D3/GSAP. Cukup SVG + JS vanilla.

## Anti-tujuan

- Halaman yang penuh animasi otomatis dan mengganggu.
- Grafik yang hanya bisa dibaca lewat hover atau hanya lewat warna.
- Demo yang terlihat interaktif tetapi tidak merespons ketukan.

## Pendekatan

A. **Bento demo** — dipilih. Satu ubin grafik besar + empat ubin demo mini,
   masing-masing satu label pendek. Ruang vertikal sama dengan enam kartu lama,
   tetapi isinya bukti visual, bukan paragraf.

B. Satu demo besar dengan tiga tab. Lebih ringkas, tetapi hanya 3 dari 6 kemampuan
   yang terlihat dan seluruh bagian bergantung pada satu panel.

C. Potong teks + satu grafik di hero. Paling murah, tetapi tidak menjawab keinginan
   menampilkan fitur lewat grafik.

## Bagian fitur (bento)

Grid 6 kolom di desktop, 2 kolom di tablet, 1 kolom di ponsel. Lima ubin:

1. **Laporan** (besar, `col-span-4 row-span-2`) — grafik batang bertumpuk
   "Lunas / Belum" untuk 6 bulan. Kontrol segmen `6 bulan` / `12 bulan`.
   Mengetuk atau memfokuskan batang menampilkan rincian bulan itu di bawah grafik
   (teks, bukan tooltip yang hilang saat kursor bergerak). Ringkasan teks selalu
   terlihat: "Contoh: Rp12,4 juta lunas bulan ini".
2. **Kamar** — kisi 12 kamar. Mengetuk kamar menampilkan satu baris rincian
   (kode, penghuni, status). Legenda memakai teks + warna, bukan warna saja.
3. **Tagihan** — tiga baris tagihan. Tombol "Buat tagihan bulan ini" menambah satu
   baris dengan animasi halus, lalu tombol menjadi "Sudah dibuat" dan nonaktif.
4. **Bukti bayar** — kartu bukti dengan pola QR. Tombol "Verifikasi" memunculkan
   stempel "Terverifikasi" dan nomor verifikasi. Tombol "Ulangi" mengembalikan
   demo ke keadaan awal.
5. **Impor** — kotak unggah. Tombol "Coba impor" menjalankan bilah kemajuan,
   lalu menampilkan pratinjau "42 kamar · 38 penghuni siap diimpor".

Label tiap ubin maksimal empat kata. Tidak ada paragraf penjelas di dalam ubin.

## Bagian paket

- Kontrol segmen `Total` / `Per bulan` (dua tombol, `aria-pressed`).
  Angka besar di setiap kartu berganti tanpa memuat ulang halaman.
- Harga per bulan dibulatkan ke ribuan terdekat: Rp150.000, Rp133.000, Rp117.000.
- Badge penghematan dibanding membeli paket 3 bulan berulang:
  6 bulan → **Hemat Rp100.000**, 12 bulan → **Hemat Rp400.000**.
- Catatan tiap paket dipendekkan menjadi satu baris (maksimal delapan kata).
- Setelah kartu, satu strip "Semua paket termasuk" berisi lima butir: seluruh fitur,
  satu kos per langganan, tagihan otomatis, bukti bayar + QR, impor data.
- Paket 12 bulan tetap disorot dan tetap berlabel "Paling hemat".
- Alur empat langkah (pilih → bayar → konfirmasi → aktif) dipertahankan.

## Pemangkasan teks

- Paragraf hero menjadi satu kalimat.
- Subjudul tiap seksi maksimal satu baris.
- Enam deskripsi fitur dihapus; diganti label ubin.
- Catatan paket dipendekkan.
- FAQ tidak diubah karena jawabannya memang perlu dibaca.

## Aksesibilitas dan gerak

- Semua kontrol adalah `<button>` asli, target minimal 44×44 px, punya label teks.
- Setiap batang grafik dapat difokuskan dan punya `aria-label` berisi bulan, nilai
  lunas, dan nilai belum. Nilai juga tersedia sebagai teks di luar SVG.
- Legenda memakai teks; warna hanya penguat.
- Animasi hanya dipicu interaksi, tidak berjalan sendiri. Di bawah
  `prefers-reduced-motion: reduce`, transisi dan bilah kemajuan tampil langsung di
  keadaan akhir.
- Demo diberi keterangan "Contoh data" dan tidak meniru data nyata.

## Teknis

- `resources/js/landing-demo.js` — satu modul, listener terdelegasi, tanpa dependensi.
  Diimpor dari `resources/js/app.js`.
- Grafik: batang CSS, bukan SVG. Tiap batang adalah `<button>` dengan dua segmen
  bersusun (lunas dan belum) yang tingginya ditulis di `style` saat Blade merender;
  garis bantu dan label sumbu (`0`, `5 jt`, `10 jt`, `15 jt`) hanya dekorasi di
  belakang batang. Ini menyimpang dari draf awal (SVG) agar batang bisa difokus,
  ditekan, dan dibaca pembaca layar tanpa perhitungan koordinat SVG.
  Data contoh ditulis di atribut `data-*`; modul hanya menampilkan/menyembunyikan
  batang lama saat mode 6/12 bulan berubah dan menulis rincian bulan yang dipilih.
- Pemilih harga: nilai total dan per bulan disimpan di `data-total` dan
  `data-monthly`; modul hanya mengganti teks angka.
- Perhitungan harga per bulan dan penghematan diturunkan dari `config('kelola.plans')`
  di sisi server, bukan ditulis manual, agar tetap benar bila harga berubah.

## Tes

- Tetap: tema, paket unggulan, pratinjau hero dekoratif, anchor tiap seksi.
- Baru: lima ubin `data-bento`, grafik `data-chart`, kontrol `data-pricing-mode`,
  teks "Hemat Rp100.000" dan "Hemat Rp400.000", harga per bulan, strip
  "Semua paket termasuk".
- Tes lama yang menyebut "Jasa untuk pemilik kos" disesuaikan dengan judul baru.
- Suite penuh harus tetap lulus; `npm run build` harus tetap sukses.

## Yang diserahkan ke pelaksana

- Judul dan mikro-salinan persis tiap ubin.
- Bentuk visual grafik (batang vs area) selama tetap terbaca sebagai perbandingan
  bulanan dan punya padanan teks.
- Data contoh yang masuk akal untuk kos 12 kamar.
