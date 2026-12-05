# Menjalankan ShopEase

Gunakan PHP 8.2 atau lebih baru dengan ekstensi intl, mbstring, mysqli dan fileinfo, Composer, serta MySQL atau MariaDB yang mendukung InnoDB.

1. Dari direktori `shopease`, jalankan `composer install` jika dependensi belum tersedia.
2. Buat database kosong `db_shopease` dengan charset utf8mb4. Pilih database tersebut dan impor `hasil/ShopEase.sql` melalui phpMyAdmin. File ini memuat skema dan data awal. Untuk database lama yang telah menggunakan `query.sql`, jalankan hanya `database/commerce.sql` lalu `database/demo.sql`.
3. Gunakan `.env` proyek. Untuk pemasangan dari ZIP, salin `env.example` menjadi `.env` dan isi kredensial database lokal.
4. Jalankan `php spark migrate` untuk menambahkan kolom profil Week 11, kemudian `php spark serve` dari direktori `shopease`. Buka http://localhost:8080/.
5. Untuk pengujian per role, gunakan akun di bawah. Kata sandi masing-masing adalah `ShopEaseDemo8!`.

| Peran | Email |
|---|---|
| Administrator | admin@example.test |
| Operator | operator@example.test |
| Customer | rani@example.test |
| Customer | bima@example.test |

## Memeriksa transaksi

Masuk sebagai customer, pilih produk, atur kuantitas, lalu checkout. Gunakan gambar JPG, PNG atau WebP maksimal 2 MB untuk simulasi bukti transfer. Periksa pesanan yang sama melalui menu Pesanan Masuk sebagai admin. Setelah verifikasi, operator mengisi kurir dan resi, lalu menandai barang diterima. Masuk kembali sebagai customer untuk melihat hasilnya.

Stok dikurangi sekali saat checkout. Penolakan bukti memberi kesempatan unggah ulang pada nomor pesanan yang sama. Omzet pada dashboard menggunakan total pesanan dengan pembayaran terverifikasi dan tanggal pembuatan pesanan.

## Pemasangan di hosting

Arahkan document root ke `public/`, aktifkan rewrite dan HTTPS, sesuaikan `app.baseURL` serta gunakan `CI_ENVIRONMENT = production`. Beri proses PHP akses tulis ke `writable/` dan `public/uploads/products/`. Folder bukti transfer berada di luar document root. Atur `shop.paymentInstructions` dengan instruksi pembayaran toko. Akun demo digunakan untuk praktikum lokal. Untuk toko yang dapat diakses publik, siapkan akun operasional dengan kata sandi tersendiri.

Cadangkan database bersama `public/uploads/products/` dan `writable/uploads/proofs/`. Lakukan uji pemulihan di database terpisah. Foto ilustrasi untuk 15 produk demo tersimpan lokal di `public/images/catalog/`. Foto unggahan admin tersimpan di `public/uploads/products/`.
