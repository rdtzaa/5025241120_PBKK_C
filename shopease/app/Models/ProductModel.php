<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Produk (HOL Week 12).
 */
class ProductModel extends Model
{
    protected $table            = 'products';
    protected $primaryKey       = 'id_product';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = ['id_category', 'name', 'slug', 'description', 'price', 'stock', 'status'];
    protected $useTimestamps    = true;
    protected $createdField     = 'created_at';
    protected $updatedField     = 'updated_at';

    protected $validationRules = [
        'id_category' => 'required|is_natural_no_zero',
        'name'        => 'required|min_length[3]|max_length[150]',
        'price'       => 'required|decimal',
        'stock'       => 'required|is_natural',
    ];

    /**
     * Query katalog toko: hanya produk tersedia, lengkap dengan nama kategori
     * dan satu gambar utama (agar view lama tetap kompatibel).
     */
    public function catalog()
    {
        return $this->select(
            'products.*, categories.name AS category,
             (SELECT pi.image FROM product_images pi
               WHERE pi.id_product = products.id_product
               ORDER BY pi.is_primary DESC, pi.id_image ASC LIMIT 1) AS image'
        )
            ->join('categories', 'categories.id_category = products.id_category')
            ->where('products.status', 'tersedia');
    }

    /** Produk beserta nama kategori & gambar utama (untuk daftar admin). */
    public function withCategory()
    {
        return $this->select(
            'products.*, categories.name AS category,
             (SELECT pi.image FROM product_images pi
               WHERE pi.id_product = products.id_product
               ORDER BY pi.is_primary DESC, pi.id_image ASC LIMIT 1) AS image'
        )
            ->join('categories', 'categories.id_category = products.id_category');
    }
}
