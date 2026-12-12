# Qreven

Qreven adalah aplikasi berbasis web untuk mengelola event, mulai dari pendaftaran peserta, pemesanan tiket, hingga check-in di lokasi acara. Project ini dibuat untuk mata kuliah Pemrograman Berbasis Website.

## Fitur

- Pengelolaan event, tiket, booth, dan rundown.
- Halaman publik dengan subdomain untuk setiap event.
- Pemesanan tiket tanpa akun dan pengiriman e-ticket melalui email.
- Konfirmasi pembayaran oleh panitia.
- Check-in menggunakan QR code atau kode tiket.
- Pembagian akses tim event dan undangan anggota melalui link.
- Login dengan email, Google, atau GitHub, serta reset password.
- Dashboard Super Admin untuk mengelola pengguna dan event.

## Teknologi

Laravel, Blade, Tailwind CSS, Vite, MariaDB, Docker Compose, dan Mailpit.

## Instalasi

Clone repository terlebih dahulu.

```bash
git clone https://github.com/dprapandita/qreven.git
cd qreven
```

### Menggunakan Docker

Pastikan Docker dan Docker Compose sudah terpasang.

```bash
cp .env.example .env
```

Untuk Windows PowerShell, gunakan `Copy-Item .env.example .env`.

Buat application key dengan PHP. Jika PHP belum terpasang, gunakan Docker:

```bash
docker run --rm php:8.4-cli-bookworm php -r 'echo "base64:".base64_encode(random_bytes(32)).PHP_EOL;'
```

Salin hasilnya ke `APP_KEY` pada `.env` dan isi `DB_PASSWORD` dengan password database yang dipilih. Atur `APP_URL=http://localhost:8081`.

```bash
docker compose up -d --build
docker compose ps
docker compose exec app php artisan db:seed
```

Migration dijalankan otomatis ketika service `app` dimulai. Jalankan seeder hanya untuk data demo.

- Aplikasi: http://localhost:8081
- Mailpit: http://localhost:8025

Service `worker` menangani antrean dan pesanan kedaluwarsa. Untuk menghentikan aplikasi tanpa menghapus volume database:

```bash
docker compose down
```

### Tanpa Docker

Siapkan PHP 8.4 beserta ekstensi Laravel dan `pdo_mysql`, Composer 2, Node.js 24, npm, dan MariaDB.

```bash
cp .env.example .env
composer install
npm ci
php artisan key:generate
```

Buat database `qreven` dan pengguna MariaDB terlebih dahulu, lalu sesuaikan `.env`.

```env
APP_URL=http://localhost:8000
APP_BASE_DOMAIN=localhost
SESSION_DOMAIN=localhost
DB_CONNECTION=mariadb
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=qreven
DB_USERNAME=qreven
DB_PASSWORD=PASSWORD_DATABASE
QUEUE_CONNECTION=database
```

Ganti `PASSWORD_DATABASE` dengan password pengguna MariaDB.

```bash
php artisan migrate
php artisan db:seed
php artisan storage:link
npm run build
php artisan serve
```

Buka http://localhost:8000. Jalankan kedua perintah berikut di terminal terpisah:

```bash
php artisan queue:work
```

```bash
php artisan schedule:work
```

## Konfigurasi tambahan

### Email

Docker Compose sudah menyediakan Mailpit. Jika menjalankan aplikasi tanpa Docker, jalankan Mailpit secara terpisah dan atur `.env`:

```env
MAIL_MAILER=smtp
MAIL_HOST=127.0.0.1
MAIL_PORT=1025
```

Email undangan, e-ticket, dan reset password dapat diperiksa di http://localhost:8025.

### Subdomain dan QR

Contoh halaman event: http://festival-nusantara.localhost:8000. Gunakan port 8081 jika memakai Docker. Untuk deployment, sesuaikan `APP_BASE_DOMAIN` dan `SESSION_DOMAIN` dengan domain yang digunakan.

Kamera untuk scan QR memerlukan HTTPS atau localhost. Jika kamera tidak tersedia, kode QR dapat dimasukkan melalui fitur input manual yang tersedia.

### OAuth

Login biasa tetap dapat digunakan tanpa OAuth. Untuk mengaktifkan Google atau GitHub, isi `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GITHUB_CLIENT_ID`, dan `GITHUB_CLIENT_SECRET` di `.env`. Daftarkan callback `/auth/google/callback` atau `/auth/github/callback` dengan URL utama aplikasi yang digunakan. Sesuaikan juga `GOOGLE_REDIRECT_URI` dan `GITHUB_REDIRECT_URI`.

## Akun demo

Akun berikut tersedia setelah menjalankan seeder pada environment local atau testing. Password seluruh akun adalah `password`.

| Role | Email |
| --- | --- |
| Owner | `owner@qreven.test` |
| Administrator | `admin@qreven.test` |
| Finance | `finance@qreven.test` |
| Check-in | `checkin@qreven.test` |
| Pemesan booth | `booth@qreven.test` |

Peserta dapat memesan tiket tanpa login.

### Super Admin

Daftarkan akun baru terlebih dahulu, lalu berikan akses melalui Artisan.

```bash
php artisan users:set-super-admin admin@example.com
```

Jika memakai Docker:

```bash
docker compose exec app php artisan users:set-super-admin admin@example.com
```

Ganti email dengan akun yang telah didaftarkan. Dashboard Super Admin tersedia di `/platform`.
