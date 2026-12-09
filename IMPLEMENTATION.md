# Qreven P0 Implementation Notes

Dokumen ringkas untuk perubahan P0 yang sudah dikerjakan.

## Yang ditambahkan

### 1. Undangan tim dan onboarding

- Owner event dapat membuat undangan dengan nama, email, dan peran.
- Undangan memakai token acak; database hanya menyimpan hash SHA-256.
- Masa berlaku default 24 jam, sekali pakai, dapat dikirim ulang atau dicabut.
- Halaman undangan publik menampilkan event, penerima, dan peran.
- Penerima baru mendapat akun otomatis setelah menekan “Join Team”.
- Penerima lama harus login dengan email yang sama; link undangan tidak otomatis mengautentikasi akun lama.
- Peran selalu diambil dari record undangan, bukan dari request.
- Akun baru menerima email berisi tautan bertanda tangan untuk mengatur kata sandi.
- Team page menampilkan status Pending, Accepted, Expired, dan Revoked.

### 2. Antrean dan expiry order

- Docker Compose memakai queue database (`QUEUE_CONNECTION=database`).
- Service baru: satu `worker` untuk queue dan pemulihan berkala.
- Worker memakai image yang sama, konfigurasi yang sama, restart policy, dan grace period.
- Command `orders:expire-overdue` dijalankan berkala oleh worker (dan tersedia sebagai schedule untuk instalasi manual) untuk memulihkan order pending yang telat.
- Pemulihan memakai ulang `ExpireTicketOrder` dan `TicketOrder::releaseInventory()`.
- Inventory hanya dipulihkan sekali melalui `inventory_released_at`.

### 3. Demo seeder

- `DemoSeeder` membuat data konsisten untuk:
  - 1 owner, 1 administrator, 1 finance, 1 check-in, 1 booth applicant
  - 3 event dengan status berbeda
  - jenis tiket, order pending dan paid, tiket checked-in dan unused
  - booth, booking booth, rundown, dan undangan contoh
- `DatabaseSeeder` hanya menjalankan demo di environment `local`/`testing`.
- Kredensial demo didokumentasikan di `README.md`.

### 4. Dokumentasi instalasi

`README.md` mencakup instalasi manual dan Docker, queue worker, Mailpit, OAuth opsional, subdomain lokal, session lintas subdomain, kamera, akun demo, dan troubleshooting.

## Migration

Satu migration baru:

- `database/migrations/2026_12_09_000001_create_event_invitations_table.php`

Tabel `event_invitations` memakai UUID dan foreign key ke `events` dan `users`, dengan `token_hash` unik.

## Keamanan

- Token undangan dan tiket disimpan sebagai hash.
- Acceptance memakai POST + CSRF, transaksi, dan `lockForUpdate`.
- Undangan expired, revoked, atau accepted tidak dapat dipakai ulang.
- Duplikasi user dan membership dicegah.
- Peran lama tidak ditimpa.
- `APP_KEY` tidak boleh di-regenerate karena dipakai untuk token/QR.

## Verifikasi

```text
php artisan test        -> 134 passed, 610 assertions
vendor/bin/pint --dirty  -> passed setelah perbaikan format
npm run build           -> berhasil
docker compose config   -> valid
```

## Catatan

- Container Docker belum dijalankan penuh di environment pengembangan ini.
- Uji konkurensi dijalankan pada SQLite; database produksi tetap memakai row lock.
- Kamera browser memerlukan HTTPS atau localhost.
- Tidak ada commit yang dibuat.
