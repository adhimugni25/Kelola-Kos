<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Akun super admin awal
    |--------------------------------------------------------------------------
    |
    | Dipakai seeder. Nilai sandi hanya boleh berasal dari environment.
    |
    */

    'super_admin' => [
        'name' => env('SUPER_ADMIN_NAME', 'Super Admin'),
        'email' => env('SUPER_ADMIN_EMAIL'),
        'password' => env('SUPER_ADMIN_PASSWORD'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Kunci tanda QR bukti pembayaran
    |--------------------------------------------------------------------------
    |
    | Dipakai HMAC pada payment_receipts.signature.
    |
    */

    'receipt_hmac_key' => env('RECEIPT_HMAC_KEY', env('APP_KEY')),

    /*
    |--------------------------------------------------------------------------
    | Identitas pemilik sistem
    |--------------------------------------------------------------------------
    |
    | Dipakai halaman pemilik kos, email pesanan, dan tautan kontak.
    |
    */

    'owner' => [
        'name' => env('OWNER_NAME', 'Nama Pemilik Sistem'),
        'email' => env('OWNER_EMAIL', 'pemilik@contoh.test'),
        'whatsapp' => env('OWNER_WHATSAPP', '6280000000000'),
        'instagram' => env('OWNER_INSTAGRAM', 'contohpemilik'),
        'facebook' => env('OWNER_FACEBOOK', 'contohpemilik'),
        'address' => env('OWNER_ADDRESS', 'Alamat pemilik sistem belum diisi'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Paket langganan
    |--------------------------------------------------------------------------
    */

    'plans' => [
        ['months' => 3, 'label' => '3 bulan', 'price' => 450000, 'note' => 'Coba dulu, tanpa komitmen panjang.'],
        ['months' => 6, 'label' => '6 bulan', 'price' => 800000, 'note' => 'Untuk penagihan yang sudah rutin.'],
        ['months' => 12, 'label' => '12 bulan', 'price' => 1400000, 'note' => 'Operasional setahun, paling hemat.'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Konten halaman pemilik kos
    |--------------------------------------------------------------------------
    */

    'landing' => [
        'services' => [
            ['title' => 'Kamar dan fasilitas', 'description' => 'Catat kamar, harga, fasilitas kamar, dan fasilitas umum.'],
            ['title' => 'Penghuni dan sewa', 'description' => 'Data penghuni, masa sewa, dan layanan tambahan dalam satu tempat.'],
            ['title' => 'Tagihan otomatis', 'description' => 'Tagihan bulanan dibuat otomatis dan dikirim lewat email.'],
            ['title' => 'Pembayaran banyak kanal', 'description' => 'Transfer bank, virtual account, e-wallet, QRIS, atau tunai dengan bukti dan QR.'],
            ['title' => 'Impor CSV/XLSX', 'description' => 'Pindahkan data lama dengan pratinjau sebelum disimpan.'],
            ['title' => 'Laporan dan ekspor', 'description' => 'Lihat okupansi dan unduh laporan untuk pembukuan.'],
        ],
        'faq' => [
            ['question' => 'Apakah harus punya akun dulu?', 'answer' => 'Tidak. Pilih paket, isi data kos, lalu bayar. Akun dibuat setelah pembayaran dikonfirmasi.'],
            ['question' => 'Bagaimana cara membayar?', 'answer' => 'Pilih kanal yang tersedia, bayar sesuai instruksi, lalu unggah bukti di halaman pesanan.'],
            ['question' => 'Berapa lama akun aktif?', 'answer' => 'Akun aktif setelah tautan aktivasi dipakai. Masa aktif dihitung sesuai paket yang dibeli.'],
            ['question' => 'Apakah data kos saya terlihat kos lain?', 'answer' => 'Tidak. Setiap pengelola hanya bisa membuka kos yang terhubung ke akunnya.'],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Katalog metode pembayaran
    |--------------------------------------------------------------------------
    |
    | Penyedia tetap yang bisa diaktifkan pengelola per kos. Pengelola hanya
    | mengisi rekening dan menyalakan switch, bukan membuat kanal baru.
    | Logo berasal dari Wikimedia Commons dan situs resmi penyedia.
    |
    */

    'payment_catalog' => [
        'bank_transfer' => [
            ['code' => 'bca', 'label' => 'BCA', 'provider' => 'BCA', 'logo' => 'images/payment/bca.svg'],
            ['code' => 'bri', 'label' => 'BRI', 'provider' => 'BRI', 'logo' => 'images/payment/bri.svg'],
            ['code' => 'bjb', 'label' => 'BJB', 'provider' => 'BJB', 'logo' => 'images/payment/bjb.svg'],
            ['code' => 'mandiri', 'label' => 'Mandiri', 'provider' => 'Mandiri', 'logo' => 'images/payment/mandiri.svg'],
            ['code' => 'bni', 'label' => 'BNI', 'provider' => 'BNI', 'logo' => 'images/payment/bni.svg'],
        ],
        'ewallet' => [
            ['code' => 'dana', 'label' => 'DANA', 'provider' => 'DANA', 'logo' => 'images/payment/dana.svg'],
            ['code' => 'ovo', 'label' => 'OVO', 'provider' => 'OVO', 'logo' => 'images/payment/ovo.svg'],
            ['code' => 'gopay', 'label' => 'GoPay', 'provider' => 'GoPay', 'logo' => 'images/payment/gopay.svg'],
            ['code' => 'shopeepay', 'label' => 'ShopeePay', 'provider' => 'ShopeePay', 'logo' => 'images/payment/shopeepay.svg'],
            ['code' => 'linkaja', 'label' => 'LinkAja', 'provider' => 'LinkAja', 'logo' => 'images/payment/linkaja.svg'],
        ],
        'qris' => [
            ['code' => 'qris', 'label' => 'QRIS', 'provider' => 'QRIS', 'logo' => 'images/payment/qris.svg'],
        ],
    ],

    'activation_expire_days' => (int) env('ACTIVATION_EXPIRE_DAYS', 7),

];
