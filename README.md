# Menjalankan ShopEase

ShopEase adalah aplikasi toko online berbasis CodeIgniter 4 dan MySQL/MariaDB. Panduan ini menggunakan PowerShell di Windows.

## Menjalankan proyek yang sudah terpasang

Nyalakan **MySQL** dari XAMPP atau Laragon. Buka terminal di folder yang berisi `shopease` dan `hasil`, lalu jalankan:

```powershell
cd shopease
php spark migrate
php spark serve
```

Buka [katalog ShopEase](http://localhost:8080/catalog). Biarkan terminal tetap terbuka selama aplikasi digunakan. Tekan `Ctrl+C` untuk menghentikan server. Jika server sudah berjalan, langsung buka tautan katalog.

Jika PowerShell tidak mengenali `php`, gunakan terminal Laragon atau panggil PHP melalui path lengkap. Contoh untuk instalasi Laragon pada komputer proyek:

```powershell
& 'C:\laragon\bin\php\php-8.3.28-Win32-vs16-x64\php.exe' spark serve
```

## Pemasangan pertama atau dari ZIP

1. **Siapkan PHP dan database.** Gunakan PHP 8.2 atau 8.3 dengan ekstensi `intl`, `mbstring`, `mysqli`, dan `fileinfo`. Aktifkan MySQL atau MariaDB. Jika memakai ZIP, ekstrak seluruh paket agar folder `hasil` dan `shopease` berada berdampingan.
2. **Siapkan dependensi.** Buka terminal di folder `shopease` yang berisi file `spark`. Paket pengumpulan sudah menyertakan `vendor/`. Jika `vendor/autoload.php` belum tersedia, jalankan `composer install` dari folder ini.
3. **Buat konfigurasi lokal.** Perintah berikut menyalin contoh konfigurasi jika file `.env` belum tersedia.

   ```powershell
   if (!(Test-Path .env)) { Copy-Item env.example .env }
   ```

   Buka `.env` dan sesuaikan nama database, username, password, serta port dengan instalasi MySQL lokal. Contoh untuk akun lokal `root` dengan password kosong:

   ```ini
   app.baseURL = 'http://localhost:8080/'
   database.default.hostname = localhost
   database.default.database = db_shopease
   database.default.username = root
   database.default.password = ''
   database.default.DBDriver = MySQLi
   database.default.port = 3306
   ```

4. **Impor database untuk instalasi baru.** Di phpMyAdmin, buat database kosong bernama `db_shopease` dengan charset `utf8mb4`. Pilih database tersebut, buka tab **Import**, lalu pilih [ShopEase.sql](../hasil/ShopEase.sql). File ini sudah mencakup tabel, 15 produk, dan akun demo. Untuk proyek lokal yang databasenya sudah lengkap, langsung lanjut ke langkah 5.
5. **Terapkan migrasi Week 11 dan mulai aplikasi.** Dari folder `shopease` versi Week 11, jalankan `php spark migrate`, lalu `php spark serve`. Migrasi menambahkan kolom kontak dan waktu perubahan akun. Buka [registrasi](http://localhost:8080/register) atau [halaman masuk](http://localhost:8080/login).

## Akun demo lokal

Kata sandi semua akun di bawah adalah `ShopEaseDemo8!`.

| Peran | Email | Fitur yang bisa dicoba |
| --- | --- | --- |
| Customer | `rani@example.test` atau `bima@example.test` | Keranjang, checkout, unggah bukti bayar, riwayat pesanan |
| Administrator | `admin@example.test` | Kelola produk, verifikasi pembayaran, laporan penjualan |
| Operator | `operator@example.test` | Kelola pengiriman dan nomor resi |

## Kendala umum

- **Could not open input file: spark** — jalankan perintah dari folder `shopease`. Perintah `Test-Path .\spark` seharusnya menghasilkan `True`.
- **Koneksi database gagal** — periksa apakah MySQL aktif dan nilai `database.default.*` di `.env` sesuai dengan akun dan port server.
- **Port 8080 sedang digunakan aplikasi lain** — ubah `app.baseURL` di `.env` menjadi `'http://localhost:8081/'`, lalu jalankan `php spark serve --port 8081` dan buka [katalog pada port 8081](http://localhost:8081/catalog).
