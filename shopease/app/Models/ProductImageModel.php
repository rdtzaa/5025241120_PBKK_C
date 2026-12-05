<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Galeri gambar produk (HOL Week 12 - Tugas 2).
 */
class ProductImageModel extends Model
{
    protected $table            = 'product_images';
    protected $primaryKey       = 'id_image';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = ['id_product', 'image', 'is_primary'];
    protected $useTimestamps    = false;

    /** Semua gambar milik satu produk, gambar utama lebih dulu. */
    public function forProduct(int $productId): array
    {
        return $this->where('id_product', $productId)
            ->orderBy('is_primary', 'DESC')
            ->orderBy('id_image', 'ASC')
            ->findAll();
    }

    /** Jadikan satu gambar sebagai gambar utama dan lepas penanda lainnya. */
    public function setPrimary(int $imageId, int $productId): bool
    {
        $this->where('id_product', $productId)->set(['is_primary' => 0])->update();

        return (bool) $this->update($imageId, ['is_primary' => 1]);
    }
}
