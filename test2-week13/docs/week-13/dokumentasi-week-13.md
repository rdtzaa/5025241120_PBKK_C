# Week 13 – Halo Bro: Halaman Web Pertama dengan Laravel

> Referensi: https://id-laravel.com/post/halo-bro-membuat-halaman-web-pertama-dengan-laravel/
> Artikel ditulis untuk Laravel 4 (2013), sedangkan project ini memakai **Laravel 13** (PHP 8.6, Pest, Inertia + Vue starter kit). Beberapa penulisan kode harus disesuaikan.

## 1. Tujuan

Menampilkan teks "Halo Bro" di browser lewat tiga tahap: route closure, route + controller, dan route + controller + view.

## 2. Alur Request

```mermaid
flowchart LR
    B[Browser] -->|GET /halo| R1[routes/web.php]
    R1 -->|closure| T1["return 'Halo, bro'"]
    B -->|GET /halo-juga| R2[routes/web.php]
    R2 --> C[SiteController@haloJuga]
    C -->|view('halo_juga')| V[resources/views/halo_juga.blade.php]
    V --> H[HTML dikirim ke browser]
```

## 3. Hasil

### 3.1 Route `/halo` (closure)

![Halaman /halo](img/halo.png)

### 3.2 Route `/halo-juga` (controller + view)

![Halaman /halo-juga](img/halo-juga.png)

## 4. Implementasi

### 4.1 Route – `routes/web.php`

```php
<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SiteController;

Route::get('/halo', function()
{
    return "Halo, bro";
});

Route::get('/halo-juga', [SiteController::class, 'haloJuga']);
```

### 4.2 Controller – `app/Http/Controllers/SiteController.php`

Dibuat dengan `php artisan make:controller SiteController`.

```php
<?php

namespace App\Http\Controllers;

class SiteController extends Controller
{
    public function haloJuga()
    {
        return view('halo_juga');
    }
}
```

### 4.3 View – `resources/views/halo_juga.blade.php`

```html
<html>
    <head>
        <title></title>
    </head>
    <body>
        <p style="font-size: 100px">HALO BRO</p>
    </body>
</html>
```

### 4.4 Test – `tests/Feature/ExampleTest.php`

```php
test('halaman /halo menampilkan teks Halo, bro', function () {
    $response = $this->get('/halo');

    $response->assertOk();
    $response->assertSee('Halo, bro');
});
```

Hasil `php artisan test`: 2 dari 2 test lulus.

## 5. Perbedaan Laravel 4 (artikel) vs Laravel 13 (project)

| Laravel 4 | Laravel 13 |
|---|---|
| `app/routes.php` | `routes/web.php` |
| `app/controllers/` | `app/Http/Controllers/` |
| `extends BaseController` | `extends Controller` |
| `'SiteController@haloJuga'` | `[SiteController::class, 'haloJuga']` |
| `View::make('halo_juga')` | `view('halo_juga')` |
| `app/views/halo_juga.php` | `resources/views/halo_juga.blade.php` |

## 6. Masalah yang Ditemui dan Solusinya

| # | Gejala | Penyebab | Solusi |
|---|---|---|---|
| 1 | Semua halaman error 500 (`could not find driver`) | Ekstensi `pdo_sqlite` di `C:\php\php.ini` masih mati, padahal `SESSION_DRIVER=database` memakai SQLite | Hapus `;` pada `extension=pdo_sqlite`, lalu `php artisan migrate` |
| 2 | Test bawaan gagal | `ExampleTest` memanggil `route('home')`, padahal route itu di-comment | Test diganti agar mengecek `/halo` |
| 3 | Halaman `/halo` kosong (status 200, tanpa isi) | Baris `$app->handleRequest(Request::capture());` di `public/index.php` ter-comment | Hapus tanda `//` di depan baris itu |
| 4 | `/halo-juga` error | Method controller masih `return ;`; nama view `halo-juga` tidak sama dengan nama file `halo_juga` | Isi `return view('halo_juga');` dan samakan nama view dengan nama file |

## 7. Cara Menjalankan

```bash
composer dev            # atau: php artisan serve
# buka http://localhost:8000/halo
# buka http://localhost:8000/halo-juga
```

## 8. Kesimpulan

- Route bisa langsung mengembalikan teks (closure), memanggil method controller, atau menampilkan view.
- Memisahkan tampilan ke view membuat controller tetap ringkas.
- Nama view di `view()` harus sama persis dengan nama file di `resources/views` (tanpa `.blade.php`).
