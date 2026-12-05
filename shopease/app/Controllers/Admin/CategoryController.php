<?php

namespace App\Controllers\Admin;

use App\Models\CategoryModel;
use App\Models\ProductModel;

/**
 * CRUD Kategori — HOL Week 12.
 */
class CategoryController extends AdminController
{
    protected $helpers = ['form', 'url', 'shop'];

    public function index()
    {
        $q = trim((string) $this->request->getGet('q'));

        $builder = (new CategoryModel())->select('categories.*,
                (SELECT COUNT(*) FROM products WHERE products.id_category = categories.id_category) AS total_products')
            ->orderBy('categories.id_category', 'DESC');

        if ($q !== '') {
            $builder->like('categories.name', $q);
        }

        $categories = $builder->paginate(10, 'categories');

        return $this->adminPage('categories/index', 'Kelola Kategori', [
            'categories' => $categories,
            'pager'      => $builder->pager,
            'q'          => $q,
            'stats'      => [
                'categories' => (new CategoryModel())->countAllResults(),
                'products'   => (new ProductModel())->countAllResults(),
            ],
        ]);
    }

    public function create()
    {
        return $this->adminPage('categories/create', 'Tambah Kategori');
    }

    public function store()
    {
        $rules = [
            'name' => 'required|min_length[3]|max_length[100]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('error', implode(" ", array_values($this->validator->getErrors())));
        }

        $name = trim((string) $this->request->getPost('name'));

        $data = [
            'name'        => $name,
            'slug'        => url_title($name, '-', true) . '-' . time(),
            'description' => trim((string) $this->request->getPost('description')),
        ];

        (new CategoryModel())->insert($data);

        return redirect()->to('/admin/categories')->with('message', 'Kategori berhasil ditambahkan.');
    }

    public function edit($id = null)
    {
        $categoryId = (int) $id;

        return $this->adminPage('categories/edit', 'Edit Kategori', [
            'category' => $this->oneCategory($categoryId),
        ]);
    }

    public function update($id = null)
    {
        $categoryId = (int) $id;
        $category   = $this->oneCategory($categoryId);

        $rules = [
            'name' => 'required|min_length[3]|max_length[100]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('error', implode(" ", array_values($this->validator->getErrors())));
        }

        $name = trim((string) $this->request->getPost('name'));

        $data = [
            'name'        => $name,
            'description' => trim((string) $this->request->getPost('description')),
        ];

        if ($name !== $category['name']) {
            $data['slug'] = url_title($name, '-', true) . '-' . time();
        }

        (new CategoryModel())->update($categoryId, $data);

        return redirect()->to('/admin/categories')->with('message', 'Kategori berhasil diperbarui.');
    }

    public function delete($id = null)
    {
        $categoryId = (int) $id;
        $this->oneCategory($categoryId);

        // Aturan HOL: kategori yang masih punya produk tidak boleh dihapus.
        if ((new ProductModel())->where('id_category', $categoryId)->countAllResults() > 0) {
            return redirect()->to('/admin/categories')->with('error', 'Kategori masih memiliki produk.');
        }

        (new CategoryModel())->delete($categoryId);

        return redirect()->to('/admin/categories')->with('message', 'Kategori berhasil dihapus.');
    }

    private function oneCategory(int $id): array
    {
        return (new CategoryModel())->find($id)
            ?? throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
    }
}
