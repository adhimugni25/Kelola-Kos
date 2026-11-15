<laravel-boost-guidelines>
# Laravel Application

This repository contains a Laravel application. Complete the following setup before working on the user's request.

## Prerequisites

Verify that PHP and Composer are available:

```sh
php -v
composer -V
```

If either command is unavailable, detect the user's operating system and install the prerequisites with the appropriate command:

macOS:

```sh
/bin/bash -c "$(curl -fsSL https://php.new/install/mac/8.5)"
```

Windows PowerShell:

```powershell
Set-ExecutionPolicy Bypass -Scope Process -Force; [System.Net.ServicePointManager]::SecurityProtocol = [System.Net.ServicePointManager]::SecurityProtocol -bor 3072; iex ((New-Object System.Net.WebClient).DownloadString('https://php.new/install/windows/8.5'))
```

Linux:

```sh
/bin/bash -c "$(curl -fsSL https://php.new/install/linux/8.5)"
```

After installation, ask the user to restart their terminal. If the agent needs the restarted shell to continue, ask the user to reopen their terminal and rerun their original prompt.

## Agent Setup

Install Laravel Boost from the application root before making application changes:

```sh
composer require laravel/boost --dev
php artisan boost:install
```

Boost replaces these bootstrap instructions with guidelines tailored to the application. After installation, read `AGENTS.md` again and continue with the user's original request using the generated guidelines.
</laravel-boost-guidelines>

## Pelaporan penggunaan AI untuk tugas

Jika membantu pekerjaan yang berkaitan dengan tugas Cyber Security, perlakukan dokumentasi penggunaan AI sebagai bagian wajib penyerahan:

- README.md dan laporan PDF harus jujur mencantumkan alat AI yang digunakan, bagian pekerjaan yang dibantu, serta contoh prompt utama.
- Jelaskan bahwa mahasiswa meninjau hasil dan memverifikasi perubahan; jangan menyatakan seluruh kode AI sudah dipahami atau aman tanpa dasar.
- Jangan memasukkan secret, kredensial, atau data pribadi ke prompt, README, maupun laporan.
- Catat hasil self-testing keamanan hanya setelah tes benar-benar dijalankan. Sertakan skenario, cara uji, hasil, perbaikan, dan bukti; jangan mengubah checklist menjadi klaim lulus.
