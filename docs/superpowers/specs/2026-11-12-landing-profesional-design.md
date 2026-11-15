# Landing Page Profesional — Design

Tanggal: 2026-11-12
Status: menunggu persetujuan
Cakupan: halaman publik `/` (`resources/views/public/home.blade.php`)

## Tujuan

Membuat halaman awal terlihat seperti produk SaaS yang serius, bukan
sekadar daftar kartu di dalam kotak kaca. Pengunjung harus langsung paham:
ini aplikasi pengelolaan kos, apa yang bisa dilakukan, dan berapa biayanya.

## Non-goals

- Tidak mengubah halaman login, dashboard, atau halaman publik kos.
- Tidak mengganti identitas visual: lime `#BBFF00` + glassmorphism tetap.
- Tidak menambah testimoni atau angka sosial palsu.
- Tidak mengganti font aplikasi (tetap Inter).

## Pendekatan Terpilih

**Product-led** (opsi A): hero dua kolom dengan mockup dashboard yang dibuat
murni dari HTML/CSS, lalu fitur, paket, alur, FAQ, dan kontak.

Alternatif editorial minimal (opsi B) ditolak karena tidak memperlihatkan
bentuk produknya.

## Struktur Halaman

1. **Hero** — label kecil, headline, subheadline, dua CTA, tiga poin bukti.
   Kolom kanan: mockup dashboard (statistik, daftar tagihan, kartu
   "pembayaran diverifikasi"). Mockup dekoratif, `aria-hidden="true"`.
2. **Strip fakta produk** — 6 modul, 4 kanal pembayaran, impor CSV/XLSX,
   QR verifikasi. Tanpa angka karangan.
3. **Kos tersedia** — kartu dengan pita gradien, chip gender, badge kamar
   kosong, rentang harga, tautan "Lihat kamar".
4. **Fitur** — 6 kartu dengan ikon SVG (bukan emoji), judul, deskripsi.
5. **Paket** — 3 kartu; paket 12 bulan ditandai "Paling hemat" dengan border
   lime dan skala sedikit lebih besar. Di bawahnya alur 4 langkah.
6. **FAQ** — `<details>` dengan ikon plus yang berputar saat terbuka.
7. **Kontak** — panel kaca berisi email dan tombol WhatsApp/Instagram/Facebook
   dengan ikon SVG.
8. **Footer** — tiga kolom: identitas + alamat, tautan, kontak; baris copyright.

## Implementasi

- Tulis ulang `public/home.blade.php` memakai **utility Tailwind** untuk
  layout, spacing, tipografi, dan warna. Efek kaca tetap lewat class `.glass`
  yang sudah ada agar tidak menduplikasi `backdrop-blur` di puluhan elemen.
- Warna memakai variabel CSS (`var(--text)`, `var(--line)`, dst.) supaya
  mode terang/gelap otomatis, tanpa perlu varian `dark:`.
- Ikon: SVG inline gaya Lucide, `stroke-width` 1.75, `aria-hidden="true"`.
- Tambah sedikit CSS di `app.css` hanya untuk pola latar hero dan animasi
  ikon FAQ.
- Responsif mobile-first: 375, 768, 1024, 1440 px. Tidak ada horizontal scroll.
- Fokus keyboard terlihat; target sentuh minimal 44px.

## Konten yang Dipertahankan

Teks yang diperiksa `LandingPageTest` tidak berubah:

- "Jasa untuk pemilik kos"
- label dan harga paket 3/6/12 bulan
- "Pertanyaan yang sering diajukan"
- elemen `<details>`, `<footer>`
- email dan nama pemilik dari `config('kelola.owner')`
- tautan `href="/pesan/3"`

## Verifikasi

- `php artisan test` hijau (termasuk `LandingPageTest`).
- `npm run build` sukses.
- Cek manual di 375px dan 1440px, mode terang dan gelap.
- Tidak ada `style="..."` untuk layout; hanya untuk nilai dinamis bila perlu.

## Risiko

| Risiko | Mitigasi |
|---|---|
| Mockup terlihat seperti data asli | Beri label "Contoh tampilan" dan `aria-hidden` |
| Kontras lime di atas putih rendah | Lime hanya untuk aksen; teks tetap `--text` |
| Layout geser di layar kecil | Uji 375px, grid satu kolom |
| Class Tailwind tidak ter-generate | `@source` sudah mencakup `resources/views/**/*.blade.php` |
