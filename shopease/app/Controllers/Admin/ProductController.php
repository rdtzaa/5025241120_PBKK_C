<?php

namespace App\Controllers\Admin;

use App\Models\CategoryModel;
use App\Models\ProductImageModel;
use App\Models\ProductModel;

/**
 * CRUD Produk — HOL Week 12.
 *
 * Mencakup:
 *  - Tugas 1: pencarian nama, filter kategori, pagination
 *  - Tugas 2: galeri gambar (banyak gambar, gambar utama, hapus per gambar)
 *  - Tugas 3: manajemen stok (update cepat, stok menipis, stok habis)
 *  - Tugas 4: dashboard produk (jumlah produk, kategori, tersedia, tidak tersedia)
 */
class ProductController extends AdminController
{
    use HandlesProductImages;

    protected $helpers = ['form', 'url', 'shop'];

    /** Ambang batas stok menipis (Tugas 3). */
    private const LOW_STOCK = 5;

    // ------------------------------------------------------------------
    // Tugas 1 + 3 + 4: daftar produk dengan cari/filter/pagination + statistik
    // ------------------------------------------------------------------
    public function index()
    {
        $q        = trim((string) $this->request->getGet('q'));
        $category = (int) $this->request->getGet('category');
        $stock    = (string) $this->request->getGet('stock');

        $builder = (new ProductModel())->withCategory();

        if ($q !== '') {
            $builder->like('products.name', $q);
        }
        if ($category > 0) {
            $builder->where('products.id_category', $category);
        }
        if ($stock === 'low') {
            $builder->where('products.stock >', 0)->where('products.stock <=', self::LOW_STOCK);
        } elseif ($stock === 'out') {
            $builder->where('products.stock', 0);
        }

        $builder->orderBy('products.id_product', 'DESC');

        $products = $builder->paginate(10, 'products');
        $pager    = $builder->pager;

        return $this->adminPage('products/index', 'Kelola Produk', [
            'products'   => $products,
            'pager'      => $pager,
            'categories' => (new CategoryModel())->orderBy('name', 'ASC')->findAll(),
            'q'          => $q,
            'category'   => $category,
            'stock'      => $stock,
            'lowStock'   => self::LOW_STOCK,
            'stats'      => $this->stats(),
        ]);
    }

    /** Tugas 4: ringkasan angka produk untuk dashboard. */
    public function stats(): array
    {
        $db = db_connect();

        return [
            'products'   => $db->table('products')->countAllResults(),
            'categories' => $db->table('categories')->countAllResults(),
            'available'  => $db->table('products')->where('status', 'tersedia')->countAllResults(),
            'unavailable' => $db->table('products')->where('status', 'tidak tersedia')->countAllResults(),
            'low_stock'  => $db->table('products')->where('stock >', 0)->where('stock <=', self::LOW_STOCK)->countAllResults(),
            'out_stock'  => $db->table('products')->where('stock', 0)->countAllResults(),
        ];
    }

    // ------------------------------------------------------------------
    // Form tambah produk
    // ------------------------------------------------------------------
    public function create()
    {
        return $this->adminPage('products/create', 'Tambah Produk', [
            'categories' => (new CategoryModel())->orderBy('name', 'ASC')->findAll(),
            'lowStock'   => self::LOW_STOCK,
        ]);
    }

    // ------------------------------------------------------------------
    // Simpan produk baru
    // ------------------------------------------------------------------
    public function store()
    {
        $rules = [
            'id_category' => 'required|is_natural_no_zero',
            'name'        => 'required|min_length[3]|max_length[150]',
            'price'       => 'required|decimal',
            'stock'       => 'required|is_natural',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('error', implode(" ", array_values($this->validator->getErrors())));
        }

        $name = trim((string) $this->request->getPost('name'));

        $data = [
            'id_category' => (int) $this->request->getPost('id_category'),
            'name'        => $name,
            'slug'        => $this->uniqueSlug($name),
            'description' => trim((string) $this->request->getPost('description')),
            'price'       => (float) $this->request->getPost('price'),
            'stock'       => (int) $this->request->getPost('stock'),
            'status'      => $this->request->getPost('status') === 'tidak tersedia' ? 'tidak tersedia' : 'tersedia',
        ];

        // Keamanan: kategori harus benar-benar ada.
        if (! (new CategoryModel())->find($data['id_category'])) {
            return redirect()->back()->withInput()->with('error', 'Kategori tidak ditemukan.');
        }

        $db = db_connect();

        try {
            $names = $this->saveImages();

            $db->transStart();
            $id = (new ProductModel())->insert($data, true);
            $this->storeImages((int) $id, $names);
            $db->transComplete();

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Gagal menyimpan produk.');
            }
        } catch (\DomainException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            foreach ($names ?? [] as $name) {
                $this->deleteImageFile($name);
            }

            return redirect()->back()->withInput()->with('error', 'Produk gagal disimpan.');
        }

        return redirect()->to('/admin/products')->with('message', 'Produk berhasil ditambahkan.');
    }

    // ------------------------------------------------------------------
    // Form edit produk + galeri gambar
    // ------------------------------------------------------------------
    public function edit($id = null)
    {
        $productId = (int) $id;
        $product   = $this->oneProduct($productId);

        return $this->adminPage('products/edit', 'Edit Produk', [
            'product'    => $product,
            'images'     => (new ProductImageModel())->forProduct($productId),
            'categories' => (new CategoryModel())->orderBy('name', 'ASC')->findAll(),
            'lowStock'   => self::LOW_STOCK,
        ]);
    }

    // ------------------------------------------------------------------
    // Update produk
    // ------------------------------------------------------------------
    public function update($id = null)
    {
        $productId = (int) $id;
        $product   = $this->oneProduct($productId);

        $rules = [
            'id_category' => 'required|is_natural_no_zero',
            'name'        => 'required|min_length[3]|max_length[150]',
            'price'       => 'required|decimal',
            'stock'       => 'required|is_natural',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('error', implode(" ", array_values($this->validator->getErrors())));
        }

        $name = trim((string) $this->request->getPost('name'));

        $data = [
            'id_category' => (int) $this->request->getPost('id_category'),
            'name'        => $name,
            'description' => trim((string) $this->request->getPost('description')),
            'price'       => (float) $this->request->getPost('price'),
            'stock'       => (int) $this->request->getPost('stock'),
            'status'      => $this->request->getPost('status') === 'tidak tersedia' ? 'tidak tersedia' : 'tersedia',
        ];

        if ($name !== $product['name']) {
            $data['slug'] = $this->uniqueSlug($name, $productId);
        }

        if (! (new CategoryModel())->find($data['id_category'])) {
            return redirect()->back()->withInput()->with('error', 'Kategori tidak ditemukan.');
        }

        $db = db_connect();

        try {
            $names = $this->saveImages();

            $db->transStart();
            (new ProductModel())->update($productId, $data);
            $this->storeImages($productId, $names);
            $db->transComplete();

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Gagal memperbarui produk.');
            }
        } catch (\DomainException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            foreach ($names ?? [] as $name) {
                $this->deleteImageFile($name);
            }

            return redirect()->back()->withInput()->with('error', 'Produk gagal diperbarui.');
        }

        return redirect()->to('/admin/products/edit/' . $productId)->with('message', 'Produk berhasil diperbarui.');
    }

    // ------------------------------------------------------------------
    // Hapus produk beserta seluruh gambar fisiknya
    // ------------------------------------------------------------------
    public function delete($id = null)
    {
        $productId = (int) $id;
        $this->oneProduct($productId);

        $images = (new ProductImageModel())->forProduct($productId);

        foreach ($images as $image) {
            $this->deleteImageFile($image['image']);
        }

        // product_images ikut terhapus lewat ON DELETE CASCADE.
        (new ProductModel())->delete($productId);

        return redirect()->to('/admin/products')->with('message', 'Produk berhasil dihapus.');
    }

    // ------------------------------------------------------------------
    // Tugas 3: update stok cepat tanpa membuka form edit
    // ------------------------------------------------------------------
    public function updateStock($id = null)
    {
        $productId = (int) $id;
        $this->oneProduct($productId);

        $stock = $this->request->getPost('stock');

        if ($stock === null || ! is_numeric($stock) || (int) $stock < 0) {
            return redirect()->back()->with('error', 'Stok harus bilangan bulat ≥ 0.');
        }

        (new ProductModel())->update($productId, ['stock' => (int) $stock]);

        return redirect()->back()->with('message', 'Stok produk diperbarui.');
    }

    // ------------------------------------------------------------------
    // Tugas 2: jadikan gambar utama
    // ------------------------------------------------------------------
    public function setPrimary($imageId = null)
    {
        $images = new ProductImageModel();
        $image  = $images->find((int) $imageId) ?? throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();

        $images->setPrimary((int) $image['id_image'], (int) $image['id_product']);

        return redirect()->back()->with('message', 'Gambar utama diperbarui.');
    }

    // ------------------------------------------------------------------
    // Tugas 2: hapus satu gambar tertentu
    // ------------------------------------------------------------------
    public function deleteImage($imageId = null)
    {
        $images = new ProductImageModel();
        $image  = $images->find((int) $imageId) ?? throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();

        $this->deleteImageFile($image['image']);
        $images->delete((int) $image['id_image']);

        // Bila gambar utama dihapus, promosikan gambar berikutnya.
        $leftover = $images->forProduct((int) $image['id_product']);
        if ($leftover && ! array_filter($leftover, static fn ($row) => (int) $row['is_primary'] === 1)) {
            $images->setPrimary((int) $leftover[0]['id_image'], (int) $image['id_product']);
        }

        return redirect()->back()->with('message', 'Gambar dihapus.');
    }

    /** Slug unik: url-title + timestamp (pola HOL), dengan pengaman duplikat. */
    private function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = url_title($name, '-', true) ?: 'produk';
        $slug = $base . '-' . time();

        $model = new ProductModel();
        $i     = 1;

        while ($model->where('slug', $slug)->where('id_product !=', $ignoreId ?? 0)->countAllResults() > 0) {
            $slug = $base . '-' . time() . '-' . $i++;
        }

        return $slug;
    }
}
