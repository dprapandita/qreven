# Qreven

Qreven adalah aplikasi pengelolaan event berbasis Laravel. Penyelenggara dapat menerbitkan halaman acara di subdomain sendiri, mengatur tiket dan booth, serta mencatat kehadiran. Peserta dapat memesan tiket tanpa membuat akun dan membuka e-ticket melalui tautan yang dikirim ke email.

## Fitur

### Halaman event dan pemesanan tiket

- Setiap event memiliki halaman publik di subdomain tersendiri, misalnya `festival.localhost` saat dijalankan secara lokal.
- Peserta dapat memilih jenis dan jumlah tiket, lalu memesan dengan nama dan alamat email.
- Tiket gratis langsung berstatus lunas. Untuk tiket berbayar, penyelenggara mengonfirmasi pembayaran sebelum tautan e-ticket dikirim.
- Setiap tiket memiliki tautan sendiri. Jika peserta memesan dua tiket sekaligus, email pesanan memuat dua tautan e-ticket.

### Dashboard penyelenggara

- Penyelenggara dapat masuk dengan email dan kata sandi, atau melalui Google dan GitHub jika OAuth sudah dikonfigurasi.
- Dashboard menampilkan jumlah event, pesanan yang menunggu pembayaran, jumlah booth, dan event terbaru.
- Penyelenggara dapat mengelola detail event, menyusun rundown, serta menentukan harga dan kuota tiap jenis tiket.
- Dari daftar pesanan, pengelola dapat mengonfirmasi pembayaran, membatalkan pesanan, dan mengirim ulang email untuk pesanan yang sudah lunas.

### Booth dan tim event

- Penyelenggara menentukan booth yang tersedia pada setiap event.
- Pengguna yang sudah login dapat mengajukan pemesanan booth. Pengelola event dapat menyetujui, menolak, atau membatalkan pengajuan.
- Penyelenggara dapat menambahkan dan menghapus anggota tim. Hak akses pengelolaan diperiksa per event.

### Check-in di lokasi

- Petugas menampilkan QR lokasi yang memiliki masa berlaku. Peserta membuka e-ticket di ponsel, lalu memindai QR tersebut untuk mencatat kehadiran.
- Petugas juga dapat melakukan check-in manual dengan memasukkan kode tiket.
- Qreven mencatat waktu check-in dan mencegah tiket yang sama digunakan dua kali.

## Alur peserta

1. Buka halaman publik event dan pilih tiket.
2. Isi nama, email, dan jumlah tiket, lalu kirim pesanan.
3. Setelah pesanan berstatus lunas, buka tautan e-ticket dari email.
4. Di lokasi acara, buka halaman pemindai dari e-ticket dan arahkan kamera ke QR yang ditampilkan petugas.
