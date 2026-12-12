# Qreven

Qreven adalah monolith Laravel + Blade untuk pengelolaan event: halaman publik per subdomain, penjualan tiket tamu, e-ticket privat, booth, rundown, tim event, dan check-in QR.

## Prasyarat

- PHP 8.4 dan Composer 2
- Node.js 20+ dan npm
- MySQL/MariaDB (produksi lokal) atau SQLite (tes)
- Docker + Docker Compose (opsional)
- Mailpit atau SMTP lain untuk melihat email lokal

## Instalasi manual

```bash
cp .env.example .env
composer install
npm install
php artisan key:generate
```

Atur koneksi database di `.env`, lalu:

```bash
php artisan migrate
php artisan db:seed          # hanya di local/testing; memuat DemoSeeder
php artisan storage:link
npm run build                # atau npm run dev
php artisan serve
```

Jalankan worker agar order kedaluwarsa dan pemulihan berjalan:

```bash
php artisan queue:work
# opsional untuk pemulihan berbasis scheduler di luar Docker:
php artisan schedule:work
```

`php artisan key:generate` cukup sekali. **Jangan regenerate `APP_KEY`** setelah ada e-ticket/token karena semua tautan dan token lama akan tidak valid.

## Instalasi Docker Compose

```bash
cp .env.example .env
# isi APP_KEY (sekali), DB_PASSWORD, dan opsional OAuth di .env
docker compose up --build -d
```

- Aplikasi: <http://localhost:8081>
- Mailpit: <http://localhost:8025>
- Service: `app`, `worker`, `db`, `mailpit`.
- Volume `mysql-data` dan `app-storage` dipertahankan antar restart.
- Worker memakai queue database dan menjalankan pemulihan order telat secara berkala dalam satu service.
- Jangan menjalankan `docker compose down -v` kecuali memang ingin menghapus data.

## Konfigurasi environment penting

| Variabel               | Keterangan                                                                            |
| ---------------------- | ------------------------------------------------------------------------------------- |
| `APP_URL`              | URL utama aplikasi, mis. `http://localhost:8000` atau `http://localhost:8081`.        |
| `APP_BASE_DOMAIN`      | Domain dasar subdomain event, mis. `localhost`.                                       |
| `SESSION_DOMAIN`       | Harus mencakup subdomain event, mis. `localhost` atau `.example.com`.                 |
| `DB_*`                 | Koneksi database.                                                                     |
| `QUEUE_CONNECTION`     | Gunakan `database` agar delayed expiry berjalan.                                      |
| `DB_QUEUE_RETRY_AFTER` | Default 120 detik; harus lebih besar dari timeout worker.                             |
| `MAIL_*`               | `log` untuk lokal cepat, atau SMTP Mailpit (`MAIL_HOST=127.0.0.1`, `MAIL_PORT=1025`). |
| `APP_KEY`              | Kunci aplikasi; juga dipakai menandatangani QR venue dan token e-ticket.              |
| `VENUE_QR_TTL`         | Masa berlaku QR venue dalam detik (default 60).                                       |
| `ORDER_EXPIRY_MINUTES` | Masa bayar order pending (default 30).                                                |
| `GOOGLE_*`, `GITHUB_*` | Opsional untuk login OAuth.                                                           |

## Subdomain event lokal

Untuk browser di mesin yang sama, `*.localhost` umumnya sudah mengarah ke loopback:

```env
APP_URL=http://localhost:8000
APP_BASE_DOMAIN=localhost
SESSION_DOMAIN=localhost
```

Buka `http://nama-event.localhost:8000`.

Untuk mencoba dari HP di jaringan lokal, gunakan layanan wildcard DNS seperti nip.io:

```env
APP_URL=http://192.168.1.10:8000
APP_BASE_DOMAIN=192.168.1.10.nip.io
SESSION_DOMAIN=.192.168.1.10.nip.io
```

Lalu buka `http://nama-event.192.168.1.10.nip.io:8000`. Kamera browser (`getUserMedia`) membutuhkan **HTTPS atau localhost**; akses HTTP lewat IP LAN biasanya diblokir browser. Gunakan tunnel HTTPS dengan domain wildcard untuk uji kamera di HP.

## Mailpit

Dengan Docker Compose, Mailpit sudah berjalan dan aplikasi memakai SMTP `mailpit:1025`. Untuk instalasi manual, jalankan Mailpit lalu set:

```env
MAIL_MAILER=smtp
MAIL_HOST=127.0.0.1
MAIL_PORT=1025
```

Email undangan, e-ticket, dan tautan atur kata sandi bisa dilihat di <http://localhost:8025>.

## OAuth Google/GitHub (opsional)

Isi `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GITHUB_CLIENT_ID`, `GITHUB_CLIENT_SECRET`, dan redirect URI:

```text
${APP_URL}/auth/google/callback
${APP_URL}/auth/github/callback
```

Login email/password tetap berfungsi tanpa OAuth.

## Super Admin

Super Admin adalah role global untuk mengelola seluruh event dan melihat ringkasan pengguna serta aktivitas platform di `/platform`. Role ini tidak dapat diberikan melalui form registrasi.

Buat akun biasa terlebih dahulu, lalu jalankan dari terminal:

```bash
php artisan users:set-super-admin admin@example.com
```

Cabut aksesnya dengan:

```bash
php artisan users:set-super-admin admin@example.com --revoke
```

Perintah tidak dapat mencabut role Super Admin terakhir. Akun Super Admin pertama harus diberikan oleh operator yang memiliki akses terminal aplikasi.

Dashboard platform menyediakan pencarian pengguna, penangguhan dan pemulihan akun, penangguhan dan pemulihan event, pengaturan nama/kontak dukungan, serta audit log aksi platform. Perubahan Super Admin atas event juga tercatat. Akun Super Admin tidak dapat ditangguhkan melalui dashboard. Penangguhan event menonaktifkan subdomain publik hingga event dipulihkan.

## Akun demo

Setelah `php artisan db:seed` (local/testing) atau `php artisan db:seed --class=DemoSeeder`:

| Peran           | Email                    | Kata sandi |
| --------------- | ------------------------ | ---------- |
| Super Admin     | `superadmin@qreven.test` | `password` |
| Event Owner     | `owner@qreven.test`      | `password` |
| Administrator   | `admin@qreven.test`   | `password` |
| Finance         | `finance@qreven.test` | `password` |
| Check-in        | `checkin@qreven.test` | `password` |
| Booth applicant | `booth@qreven.test`   | `password` |

Seeder demo tidak dijalankan otomatis di production. Jangan memakai akun demo di production.

## Tes dan build

```bash
vendor/bin/pint --dirty
php artisan test
npm run build
```

Tes memakai SQLite in-memory dan `withoutVite()`, jadi build frontend tidak diperlukan untuk Pest.

## Check-in QR dan kamera

1. Peserta membeli tiket (guest) atau panitia membuat order.
2. Setelah order paid, email berisi satu tautan privat per tiket.
3. Buka tautan e-ticket di HP, lalu “Scan QR di pintu”.
4. Petugas membuka `/check-in`, memilih event, dan menampilkan QR venue yang refresh otomatis.
5. Kamera memerlukan HTTPS/localhost dan browser yang mendukung `BarcodeDetector` (Chrome Android). Fallback input manual tersedia.

## Troubleshooting

- **Vite manifest not found**: jalankan `npm install && npm run build`.
- **Session hilang di subdomain**: samakan `SESSION_DOMAIN` dengan domain dasar (mis. `.example.com`).
- **E-ticket invalid setelah redeploy**: `APP_KEY` berubah. Kembalikan key lama dari backup; jangan regenerate.
- **Order tidak kedaluwarsa**: pastikan `QUEUE_CONNECTION=database` dan worker berjalan. Di Docker, worker juga menjalankan pemulihan berkala; untuk instalasi manual Anda bisa menambahkan `php artisan schedule:work`.
- **Email tidak muncul**: cek `MAIL_*`; di Docker gunakan Mailpit <http://localhost:8025>.
- **Kamera tidak terbuka**: gunakan HTTPS/localhost dan izin kamera browser.
- **Permission storage**: `chown -R www-data:www-data storage bootstrap/cache` di container.
- **Database belum siap**: tunggu healthcheck `db` atau jalankan `php artisan migrate`.

## Catatan production

Gunakan `APP_ENV=production`, `APP_DEBUG=false`, HTTPS, cookie secure, backup database, dan worker yang diawasi (dan scheduler bila dipakai). Jangan menjalankan demo seeder. Pertahankan `APP_KEY` yang sama agar QR dan e-ticket lama tetap valid.
