<?php

namespace App\Controllers\Admin;

use App\Controllers\ShopController;
use App\Models\ProductModel;

/**
 * Base controller modul admin (HOL Week 12).
 * Memakai layout Bootstrap sendiri (app/Views/admin/layout.php).
 */
abstract class AdminController extends ShopController
{
    protected function adminPage($view, $title, $data = [])
    {
        return view('admin/layout', ['view' => $view, 'title' => $title, 'data' => $data]);
    }

    /** Ambil satu produk berdasarkan id_product, 404 bila tidak ada. */
    protected function oneProduct(int $id): array
    {
        return (new ProductModel())->find($id)
            ?? throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
    }
}
