# TIKETIN — Pemesanan & Manajemen Tiket Acara

Aplikasi web client-server untuk pemesanan tiket acara (seminar, konser, festival, komunitas) dibangun dengan **CodeIgniter 4.7**, **MySQL/MariaDB**, dan **Bootstrap 5.3**. UI mengikuti design system di folder `../Design System`.

## Fitur utama

| Peran | Fitur |
|---|---|
| **Pelanggan** | Registrasi/login, lupa password, katalog & pencarian acara, pilih tiket, checkout data peserta, pembayaran (VA, QRIS, e-wallet, transfer manual + unggah bukti), e-ticket ber-QR, unduh PDF, tambah ke kalender, riwayat pemesanan, profil |
| **Super Admin** | Dashboard (KPI + grafik), pengguna & peran, kategori acara, acara (CRUD, poster, publikasi massal, arsip), kategori tiket (harga, kuota, periode jual), pemesanan & pembayaran (verifikasi manual, refund, kirim ulang e-ticket, ekspor Excel), e-ticket, rekap check-in, 7 laporan PDF/Excel, pengaturan & log aktivitas |
| **Event Organizer** | Dashboard acara miliknya, kelola acara & tiket sendiri, pemesanan, peserta, check-in, laporan (data dibatasi ke acara miliknya) |
| **Ticket Officer** | Portal mobile: daftar acara yang ditugaskan, pindai QR via kamera (html5-qrcode) atau input kode manual, hasil valid/ditolak beserta alasannya, riwayat pindaian |

Aturan bisnis penting (PRD bab 8 & 11):

- **Stok**: `Tersedia = Kuota − Direservasi − Terjual`. Reservasi memakai transaksi DB + `SELECT … FOR UPDATE`, sehingga dua pembeli tidak bisa mengambil kursi terakhir yang sama.
- **Batas bayar** 15 menit (bisa diubah di Pengaturan). Booking yang lewat batas otomatis `Expired` dan stoknya dilepas.
- **Total** = harga × qty + biaya admin − diskon (biaya admin tidak dikenakan untuk tiket gratis). Harga disimpan sebagai *snapshot* di `booking_items`.
- **Webhook pembayaran** `POST /webhooks/payment` diverifikasi dengan HMAC-SHA256 (`X-Tiketin-Signature`), idempoten per `event_id`, nominal harus cocok, semua notifikasi dicatat di `payment_logs`.
- **Check-in atomik**: `UPDATE e_tickets SET status='used' WHERE id=? AND status='valid'` — satu tiket hanya bisa masuk sekali walau dipindai dua petugas bersamaan.

## Kebutuhan

- **XAMPP 8.3** untuk Windows (berisi PHP 8.3 + MariaDB). Bisa juga PHP **8.3+** dan MySQL 8 / MariaDB 10.6+ terpisah.
- Ekstensi PHP: `intl`, `mbstring`, `mysqli`, `gd`, `zip`, `fileinfo`, `openssl`
- [Composer 2](https://getcomposer.org/) (hanya jika folder `vendor/` belum ada)
- Koneksi internet saat membuka aplikasi (Bootstrap, ikon, font, Chart.js, dan pemindai QR dimuat dari CDN)

### Cek konfigurasi PHP XAMPP (sekali saja)

1. Buka `C:\xampp\php\php.ini`. Pastikan baris berikut **tidak** diawali `;`:
   ```ini
   extension=gd
   extension=intl
   extension=zip
   extension=mysqli
   extension=mbstring
   extension=fileinfo
   ```
2. Pastikan openssl hanya dimuat sekali. Jika ada `extension=openssl` **dan** `extension=php_openssl.dll`, beri `;` di depan salah satunya.
3. Periksa hasilnya, tidak boleh ada peringatan:
   ```bat
   C:\xampp\php\php.exe -m
   ```

> Semua perintah di bawah memakai `C:\xampp\php\php.exe`. Jika folder `C:\xampp\php` sudah ditambahkan ke PATH Windows, cukup tulis `php`.

## Instalasi (pertama kali)

Jalankan dari Command Prompt atau PowerShell di dalam folder `tiketin`:

```bat
:: 0. Dependensi (lewati jika folder vendor\ sudah ada)
composer install

:: 1. Konfigurasi
copy env.example.tiketin .env
C:\xampp\php\php.exe spark key:generate
::    lalu isi payment.webhookSecret di .env dengan string acak, contoh hasil perintah ini:
C:\xampp\php\php.exe -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
```

Pengaturan database di `.env` sudah cocok dengan default XAMPP (host `127.0.0.1`, user `root`, password kosong, database `tiketin`). Ubah jika MySQL kamu memakai password.

Nyalakan **MySQL** dari **XAMPP Control Panel**, lalu buat database dan isi data contoh:

```bat
:: 2. Buat database
C:\xampp\mysql\bin\mysql.exe -uroot -e "CREATE DATABASE IF NOT EXISTS tiketin CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"

:: 3. Buat tabel + data contoh
C:\xampp\php\php.exe spark migrate
C:\xampp\php\php.exe spark db:seed DatabaseSeeder
```

Database juga bisa dibuat lewat phpMyAdmin (http://localhost/phpmyadmin) dengan collation `utf8mb4_unicode_ci`.

## Menjalankan aplikasi

Setiap kali ingin memakai aplikasi:

1. Buka **XAMPP Control Panel** → klik **Start** pada **MySQL**. Apache tidak perlu dinyalakan.
2. Buka terminal di folder `tiketin`, lalu jalankan:
   ```bat
   C:\xampp\php\php.exe spark serve
   ```
3. Buka **http://localhost:8080** di browser, lalu login memakai salah satu akun demo di bawah.

Biarkan terminal tetap terbuka selama aplikasi dipakai. Halaman penting:

| Halaman | URL |
|---|---|
| Situs pelanggan | http://localhost:8080 |
| Dashboard admin / organizer | http://localhost:8080/admin |
| Portal petugas (buka di HP/mode mobile) | http://localhost:8080/officer |

**Menghentikan:** tekan `Ctrl + C` di terminal `spark serve`, lalu klik **Stop** pada MySQL di XAMPP Control Panel.

**Port 8080 sudah dipakai?** Jalankan di port lain: `C:\xampp\php\php.exe spark serve --port 8081`, lalu ubah `app.baseURL` di `.env` menjadi `http://localhost:8081/`.

**Mencoba dari HP di jaringan yang sama** (misal untuk portal petugas): jalankan `C:\xampp\php\php.exe spark serve --host 0.0.0.0` dan ubah `app.baseURL` ke `http://<IP-laptop>:8080/`. Kamera di browser HP hanya diizinkan lewat HTTPS, jadi lewat IP biasa gunakan input kode tiket manual.

### Alternatif: lewat Apache XAMPP

Jika ingin memakai Apache, buat VirtualHost yang mengarah ke folder **`public`** (jangan ke folder proyek, agar `.env`, `app/`, dan `writable/` tidak bisa diakses dari browser). Tambahkan ke `C:\xampp\apache\conf\extra\httpd-vhosts.conf`:

```apache
Listen 8081
<VirtualHost *:8081>
    DocumentRoot "C:/path/ke/tiketin/public"
    <Directory "C:/path/ke/tiketin/public">
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

Ubah `app.baseURL` di `.env` menjadi `http://localhost:8081/`, lalu Start/Restart Apache dan buka http://localhost:8081.

### Mereset data contoh

Data contoh dibuat **relatif terhadap tanggal saat seeding**: "Konser Orkestra Musim Hujan" selalu berlangsung *hari ini*, sehingga portal petugas bisa langsung dicoba (check-in hanya dibuka pada hari acara). Untuk mengembalikan data seperti awal:

```bat
C:\xampp\php\php.exe spark migrate:refresh -f
C:\xampp\php\php.exe spark db:seed DatabaseSeeder
```

Seeder juga memasang poster untuk setiap acara contoh: foto di `app/Database/Seeds/posters/` disalin ke `public/uploads/posters/seed-<slug>.jpg`. Foto-foto ini berlisensi terbuka (CC0 / CC BY / Public Domain); pembuat dan sumbernya tercantum di `app/Database/Seeds/posters/CREDITS.md`.

### Masalah umum

| Gejala | Penyebab & solusi |
|---|---|
| MySQL di XAMPP tidak mau Start, "port 3306 in use" | Ada MySQL lain yang masih berjalan (misal Laragon/MySQL Installer). Hentikan dulu, atau matikan lewat `C:\xampp\mysql\bin\mysqladmin.exe -uroot shutdown`. |
| `Unable to connect to the database` | MySQL belum di-Start, atau user/password di `.env` tidak cocok. |
| `Module "openssl" is already loaded` | openssl tertulis dua kali di `php.ini` (lihat langkah cek konfigurasi). |
| `Class "Locale" not found` / error intl | `extension=intl` belum aktif. |
| Unduh Excel gagal | `extension=zip` belum aktif. |
| QR Code di PDF e-ticket tidak muncul | `extension=gd` belum aktif. |
| `Your Composer dependencies require a PHP version ">= 8.3.0"` | Perintah dijalankan dengan PHP lain. Pakai `C:\xampp\php\php.exe`. |
| Tampilan berantakan tanpa gaya | Tidak ada internet (aset dari CDN), atau `app.baseURL` tidak sesuai alamat yang dibuka. |

### Akun demo (password semua: `password123`)

| Peran | Email |
|---|---|
| Super Admin | `admin@tiketin.id` |
| Event Organizer | `bagas@svaralive.id` (juga `laras@rupastudio.id`, `putra@pasarrasa.id`) |
| Ticket Officer | `yoga.officer@tiketin.id`, `nadia.officer@tiketin.id` |
| Pelanggan | `rina@email.com`, `maya@email.com` |


## Pembayaran (sandbox)

Proyek ini tidak terhubung ke payment gateway sungguhan. Dengan `payment.sandbox = true`, halaman pembayaran menampilkan tombol **Simulasikan pembayaran berhasil/gagal** yang mengirim callback ber-signature melalui jalur yang sama dengan webhook asli.

Untuk menguji webhook dari luar:

```bash
BODY='{"event_id":"evt_001","reference":"PAY-XXXXXXXX","status":"paid","amount":245000}'
SIG=$(printf '%s' "$BODY" | openssl dgst -sha256 -hmac "<payment.webhookSecret>" | sed 's/.* //')
curl -X POST http://localhost:8080/webhooks/payment -H "X-Tiketin-Signature: $SIG" -d "$BODY"
```

Metode *Transfer bank (konfirmasi manual)*: pelanggan mengunggah bukti, lalu Super Admin menekan **Verifikasi manual** di menu Pembayaran.

## Email

Pengiriman e-ticket & tautan reset password memakai SMTP. Isi `email.*` di `.env` untuk mengaktifkannya. Tanpa SMTP, aplikasi tetap berjalan: e-ticket bisa diunduh sebagai PDF, dan pada mode development tautan reset password ditampilkan langsung di layar.

## Tugas terjadwal (opsional)

Booking kedaluwarsa juga dibersihkan otomatis saat halaman dibuka. Untuk pelepasan stok yang tepat waktu, jadwalkan:

```bat
C:\xampp\php\php.exe spark bookings:expire
```

Di Windows, jadwalkan perintah di atas lewat **Task Scheduler** setiap 1 menit, dengan *Start in* diisi folder `tiketin`. Di Linux, pakai cron: `* * * * * php /path/ke/tiketin/spark bookings:expire`.

## Pengujian

Pastikan MySQL XAMPP menyala, lalu:

```bat
C:\xampp\mysql\bin\mysql.exe -uroot -e "CREATE DATABASE IF NOT EXISTS tiketin_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
C:\xampp\php\php.exe vendor\bin\phpunit
```

Database `tiketin_test` diatur lewat `database.tests.*` di `.env` dan dikosongkan ulang setiap pengujian, sehingga data di `tiketin` tidak tersentuh.

Mencakup perhitungan total, reservasi & batas kuota, webhook (signature, idempotensi, nominal), penerbitan e-ticket, check-in sekali pakai, dan expiry stok.

## Struktur penting

```
app/
  Controllers/            Customer, Auth, Payment (+webhook), ETicket, Validation (officer)
  Controllers/Admin/      Dashboard, Event, Ticket, Transaction, ETicket, Checkin, Report, User, EventCategory, Setting
  Services/               BookingService, PaymentService, TicketService, CheckinService, ReportService, QRCodeService, PdfService, Mailer
  Filters/                AuthFilter, GuestFilter, RoleFilter (RBAC)
  Database/Migrations/    13 tabel PRD + settings & password_resets
  Database/Seeds/         MasterSeeder (master data), DemoTransactionSeeder (transaksi konsisten dengan stok)
  Views/                  layouts, partials, customer, admin, officer, pdf, emails
public/assets/            tiketin.css (design system), tiketin.js
```

## Keamanan

Password `password_hash`, CSRF di semua form (kecuali webhook yang diverifikasi HMAC), escaping output, query builder/parameter binding, RBAC + kepemilikan data, upload poster divalidasi MIME/ukuran dengan nama acak, bukti transfer disimpan di luar web root, throttle login, token reset password di-hash dan sekali pakai, QR token acak 160-bit.
