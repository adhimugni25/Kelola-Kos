# SCHEMA — Kelola Kos

Satu database. Setiap baris operasional milik satu kos lewat `kost_id`. Kode kamar unik per kos, bukan global: kos A `A1-1` dan kos B `A1-1` dua baris sah.

Super admin tidak punya jalur baca ke tabel operasional. Pengelola hanya lewat kos yang terhubung di `kost_managers`. Penghuni hanya lewat `resident_id` milik akunnya.

## Relasi

```
users 1—N kost_managers N—1 kosts
users 1—N residents            (akun penghuni, opsional)
kosts 1—N rooms 1—N room_facilities
kosts 1—N shared_facilities
kosts 1—N personal_services 1—N service_subscriptions N—1 residents
kosts 1—N resident_field_definitions 1—N resident_field_values N—1 residents
kosts 1—N leases N—1 rooms
residents 1—N leases
residents 1—N invoices 1—N invoice_items
invoices 1—N payments 1—1 payment_receipts
payments N—1 users (reviewed_by)
invoices 1—N invoice_items N—1 leases / service_subscriptions
kosts 1—N imports
```

Aturan hapus:

- Kos tidak dihapus selama punya kamar atau sewa. Nonaktifkan lewat `is_public`.
- Kamar tidak dihapus selama punya sewa aktif.
- Penghuni tidak dihapus jika punya tagihan. Riwayat harus tetap ada untuk laporan.
- Pembayaran dan bukti tidak dihapus. Yang batal ditandai `rejected`.
- Definisi form yang sudah dipakai tidak dihapus, hanya dinonaktifkan, agar jawaban lama tidak menggantung.

## Peran dan akun

### users

Akun login. Password selalu hash (bcrypt/argon2).

| Kolom | Tipe | Catatan |
|---|---|---|
| id | bigint PK | |
| name | string | |
| email | string unique | |
| password | string | hash, bukan teks biasa |
| role | enum | `super_admin`, `manager`, `resident` |
| email_verified_at | timestamp nullable | |
| remember_token | string nullable | |
| timestamps | | |

`super_admin` tidak punya baris di `kost_managers` dan tidak membaca tabel kos.

### kosts

Satu lokasi kos. Pengelola boleh punya banyak kos.

| Kolom | Tipe | Catatan |
|---|---|---|
| id | bigint PK | |
| name | string | nama tampilan |
| slug | string unique | URL publik |
| address | text | |
| description | text nullable | |
| is_public | boolean | hanya `true` yang muncul di halaman mitra |
| gender_policy | enum | `female`, `male`, `mixed`. Satu nilai per kos, bukan per kamar |
| bank_name | string nullable | contoh BRI |
| bank_account_name | string nullable | |
| bank_account_number | string nullable | |
| timestamps | | |

### kost_managers

Penghubung pengelola ke kos. Satu user manager, banyak kos.

| Kolom | Tipe | Catatan |
|---|---|---|
| id | bigint PK | |
| kost_id | FK kosts | |
| user_id | FK users | role harus `manager` |
| timestamps | | |

Unik: `(kost_id, user_id)`.

## Kamar dan fasilitas

### rooms

Kode lama kos dipertahankan. Tidak ada kode pengganti dari sistem.

| Kolom | Tipe | Catatan |
|---|---|---|
| id | bigint PK | identitas internal |
| kost_id | FK kosts | |
| code | string | kode kos, contoh `A1-1`, `B2-2` |
| name | string nullable | nama lain bila ada |
| price_monthly | unsigned int | rupiah per bulan, sudah termasuk fasilitas kamar |
| status | enum | `available`, `occupied`, `booked` |
| description | text nullable | |
| timestamps | | |

Unik: `(kost_id, code)`.

### room_facilities

Fasilitas yang menempel di kamar (AC, lemari). Bukan tagihan terpisah. Harga sudah di `rooms.price_monthly`.

| Kolom | Tipe | Catatan |
|---|---|---|
| id | bigint PK | |
| room_id | FK rooms | |
| name | string | |
| timestamps | | |

### shared_facilities

Fasilitas umum kos (musala, parkir). Informasi saja. Tidak masuk tagihan.

| Kolom | Tipe | Catatan |
|---|---|---|
| id | bigint PK | |
| kost_id | FK kosts | |
| name | string | |
| note | string nullable | contoh "gratis" |
| timestamps | | |

### personal_services

Layanan langganan per orang (WiFi). Harga per unit per bulan. Kebijakan voucher hanya catatan, bukan mesin voucher.

| Kolom | Tipe | Catatan |
|---|---|---|
| id | bigint PK | |
| kost_id | FK kosts | |
| name | string | contoh WiFi |
| price_monthly | unsigned int | per langganan per bulan |
| note | text nullable | cara kos mengeluarkan akses, contoh voucher |
| is_active | boolean | |
| timestamps | | |

## Form penghuni per kos

Kolom inti penghuni tetap sama. Sisanya diatur kos.

### resident_field_definitions

| Kolom | Tipe | Catatan |
|---|---|---|
| id | bigint PK | |
| kost_id | FK kosts | |
| key | string | contoh `nik`, `ktp_photo` |
| label | string | tulisan di form |
| type | enum | `text`, `file` |
| is_required | boolean | |
| timestamps | | |

Unik: `(kost_id, key)`.

## Penghuni dan sewa

### residents

Orang yang menyewa. Bukan selalu sama dengan akun: akun di `users`, orang di sini.

| Kolom | Tipe | Catatan |
|---|---|---|
| id | bigint PK | |
| kost_id | FK kosts | |
| user_id | FK users nullable | diisi setelah penghuni punya akun role `resident` |
| full_name | string | |
| phone | string | |
| email | string | tujuan tagihan dan bukti |
| timestamps | | |

### resident_field_values

Jawaban form tambahan. File (foto KTP) menyimpan path, bukan blob di kolom.

| Kolom | Tipe | Catatan |
|---|---|---|
| id | bigint PK | |
| resident_id | FK residents | |
| field_definition_id | FK resident_field_definitions | |
| value | text nullable | teks, atau path file |
| timestamps | | |

Unik: `(resident_id, field_definition_id)`.

### leases

Kontrak sewa kamar. Durasi dalam bulan. Cara bayar dipilih di awal.

| Kolom | Tipe | Catatan |
|---|---|---|
| id | bigint PK | |
| kost_id | FK kosts | wajib, sama dengan kamar |
| room_id | FK rooms | |
| resident_id | FK residents | penyewa utama kontrak |
| start_date | date | |
| end_date | date | |
| duration_months | unsigned int | |
| pay_mode | enum | `monthly`, `upfront` |
| status | enum | `pending`, `active`, `ended` |
| timestamps | | |

`upfront` membuat satu tagihan kamar sebesar `price_monthly * duration_months`. `monthly` membuat tagihan kamar per periode.

### service_subscriptions

Langganan pribadi, per orang, tidak menempel mati ke kamar. Bisa mulai atau berhenti di tengah sewa. Satu kamar dua penghuni bisa dua baris WiFi.

| Kolom | Tipe | Catatan |
|---|---|---|
| id | bigint PK | |
| kost_id | FK kosts | |
| resident_id | FK residents | |
| personal_service_id | FK personal_services | |
| start_month | date | tanggal 1 bulan mulai |
| end_month | date nullable | null = masih aktif |
| timestamps | | |

Bulan tanpa langganan aktif tidak menghasilkan baris tagihan layanan.

## Tagihan dan bayar

### invoices

Satu tagihan = satu penghuni + satu periode (bulan). Isi barisnya fleksibel: kamar saja, layanan saja, atau keduanya.

| Kolom | Tipe | Catatan |
|---|---|---|
| id | bigint PK | |
| kost_id | FK kosts | |
| resident_id | FK residents | |
| lease_id | FK leases nullable | null jika hanya langganan, tanpa sewa bulan itu |
| period | char(7) | `YYYY-MM` |
| status | enum | `unpaid`, `pending_review`, `paid`, `rejected` |
| due_date | date | |
| timestamps | | |

Unik: `(resident_id, period)`.

### invoice_items

| Kolom | Tipe | Catatan |
|---|---|---|
| id | bigint PK | |
| invoice_id | FK invoices | |
| kind | enum | `room`, `service` |
| description | string | contoh "Kamar A1-1", "WiFi Nov 2026" |
| lease_id | FK leases nullable | untuk kind `room` |
| service_subscription_id | FK nullable | untuk kind `service` |
| amount | unsigned int | rupiah |
| timestamps | | |

Total tagihan = jumlah `amount`. Tidak disimpan terpisah supaya tidak beda dari baris.

### payments

Satu pembayaran untuk satu tagihan. Foto bukti disimpan sebagai file, path di database.

| Kolom | Tipe | Catatan |
|---|---|---|
| id | bigint PK | |
| kost_id | FK kosts | |
| invoice_id | FK invoices | |
| resident_id | FK residents | |
| method | string | contoh `transfer_bri` |
| proof_path | string | path file, bukan URL publik bebas |
| status | enum | `submitted`, `approved`, `rejected` |
| reviewed_by | FK users nullable | pengelola yang meninjau |
| reviewed_at | timestamp nullable | |
| reject_reason | string nullable | |
| timestamps | | |

Saat `approved`: `invoices.status = paid`. Email bukti + QR dikirim setelah status ini tersimpan.

### payment_receipts

Bukti yang dikirim email. QR membawa `public_code`, bukan id mentah.

| Kolom | Tipe | Catatan |
|---|---|---|
| id | bigint PK | |
| payment_id | FK payments unique | satu bukti per pembayaran yang disetujui |
| public_code | string unique | isi QR |
| signature | string | HMAC dari `public_code` + id pembayaran, kunci di env |
| emailed_at | timestamp nullable | |
| timestamps | | |

Scan QR: sistem cari `public_code`, hitung ulang HMAC, tolak jika beda. Halaman scan menampilkan kos, penghuni, periode, nominal, status. Pengelola kos yang sama boleh mengubah status jadi `paid` secara manual jika transaksi cocok tetapi status sebelumnya gagal tersimpan. Pengelola kos lain ditolak.

Perbaikan manual mencatat siapa dan kapan di `payments.reviewed_by` / `reviewed_at`. Tidak membuat pembayaran kedua.

## Impor

### imports

Jejak unggah file. Isi file tidak mengubah kode kamar.

| Kolom | Tipe | Catatan |
|---|---|---|
| id | bigint PK | |
| kost_id | FK kosts | |
| user_id | FK users | pengelola yang mengunggah |
| kind | enum | `rooms`, `residents`, `invoices` |
| original_name | string | |
| stored_path | string | |
| status | enum | `uploaded`, `processed`, `failed` |
| error_note | text nullable | |
| timestamps | | |

Jenis file yang diterima dibatasi (CSV, XLSX). File lain ditolak. Bukan tabel baru untuk data yang tidak ada di skema ini.

## Laporan

Tidak punya tabel sendiri. Rekap okupansi dihitung dari `rooms.status` per kos. Rekap tagihan dihitung dari `invoices` + `invoice_items` per kos per `period`. Ekspor CSV/PDF hasil query yang sama, tetap terfilter `kost_id`.

## Index yang wajib

- `rooms (kost_id, code)` unik
- `kost_managers (kost_id, user_id)` unik
- `invoices (resident_id, period)` unik
- `invoices (kost_id, status)`
- `payments (kost_id, status)`
- `payment_receipts (public_code)` unik
- `service_subscriptions (resident_id, personal_service_id, start_month)`

## Yang sengaja tidak ada

- Kode kamar global.
- Kolom NIK/KTP tetap di `residents`. Itu lewat `resident_field_*`.
- Tabel karyawan, absensi, atau kebutuhan di luar sewa.
- Akun super admin yang terhubung ke `kost_id`.
- Login Google / platform lain.
