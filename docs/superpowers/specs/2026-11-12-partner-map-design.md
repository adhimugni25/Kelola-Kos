# Peta lokasi mitra kos

## Rancangan yang disetujui
Ganti hanya section fitur `#fitur` (judul Yang bisa dilakukan, Enam pekerjaan, satu layar, dan kelima demo) dengan Lokasi mitra kos. Hero, daftar kos, harga, FAQ, navigasi dan palet lokal tidak didesain ulang. Pertahankan anchor `#fitur` agar tautan lama tetap bekerja.

Peta beranda berupa kepulauan Indonesia hijau mengikuti token tema, memakai geometri geografis Natural Earth resolusi 1:10m yang disimpan lokal beserta sumber dan lisensinya. Gunakan proyeksi yang sama untuk geometri dan koordinat penanda; jangan menggambar siluet atau posisi titik berdasarkan perkiraan. Batas geografis adalah generalisasi kartografis, bukan jaminan ketelitian survei.

Titik berasal dari kos nyata berstatus publik, memiliki koordinat valid dan langganan aktif pada tanggal hari ini (mulai sudah berlaku dan akhir belum lewat). Hover, fokus keyboard, dan pemilihan sentuh mengubah warna penanda serta menampilkan nama dan alamat kos. Tautan detail menggunakan halaman kos publik. Jangan tampilkan identitas pengelola atau penghuni. Tanpa mitra memenuhi syarat, tetap tampilkan peta dan pesan kosong, tanpa titik fiktif.

Tambahkan latitude/longitude nullable pada kos dengan migrasi baru. Pasangan koordinat harus lengkap, numerik, dan berada pada rentang Indonesia (latitude -11.5 sampai 6.5, longitude 94.5 sampai 141.5); batas rentang ini bukan uji polygon daratan. Titik lama tetap kosong sampai dikonfirmasi pengelola.

Pemilih lokasi di formulir kos memakai Leaflet dan tile OpenStreetMap dengan atribusi terlihat, tanpa API key atau billing. Klik/geser marker, gunakan lokasi perangkat atas permintaan pengguna, sediakan field koordinat berlabel sebagai alternatif dan aksi hapus lokasi. Tidak ada pencarian alamat/geocoding pada lingkup ini. Lokasi perangkat harus diperiksa pengelola, bukan otomatis dipublikasikan. Jelaskan publikasi koordinat kos publik. Gunakan izin dan isolasi kos yang sudah ada.

Peta jalan hanya dimuat di halaman formulir yang memerlukannya. Hormati kebijakan tile OSM: atribusi, tanpa bulk download/prefetch, penggunaan tugas bervolume ringan dan tanpa SLA. Tile gagal atau izin lokasi ditolak menampilkan pesan dan tetap mengizinkan input koordinat manual. Browser geolocation memerlukan HTTPS atau localhost. Peta beranda memakai aset lokal dan tidak memerlukan permintaan tile.

## Pendekatan
- Dipilih: siluet geografis SVG untuk beranda dan Leaflet + OpenStreetMap untuk editor. Ringan, sesuai warna tema, dan tanpa biaya API.
- Alternatif: peta jalan juga di beranda, ditolak karena lebih ramai.
- Google Maps editor dipertimbangkan, ditolak karena membutuhkan key/billing.

## Verifikasi
Tes validasi koordinat, isolasi akses edit, penyaringan publik/langganan/tanggal, keamanan data output, kosong, dan penggantian section lama. Tes proyeksi koordinat acuan dan kesamaan transformasi titik/polygon. Build Vite dan tes PHP; periksa interaksi mouse/keyboard/sentuh, kedua tema, mobile, tile gagal, dan geolocation ditolak. Jangan mengklaim pemeriksaan browser yang tidak dijalankan.
