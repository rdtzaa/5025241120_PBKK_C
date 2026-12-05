<?php

namespace App\Controllers\Admin;

use App\Models\ProductImageModel;

/**
 * Helper penyimpanan & penghapusan file gambar produk.
 * Dipakai ProductController dan tugas galeri gambar (Tugas 2).
 */
trait HandlesProductImages
{
    /** Batas jumlah gambar per unggahan. */
    private const MAX_IMAGES = 6;

    /** Validasi dan simpan semua file input `images[]`; kembalikan daftar nama file. */
    protected function saveImages(): array
    {
        $saved  = [];
        $files  = $this->request->getFileMultiple('images') ?? [];
        $files  = array_values(array_filter($files, static fn ($f) => $f && $f->getError() !== UPLOAD_ERR_NO_FILE));

        if (count($files) > self::MAX_IMAGES) {
            throw new \DomainException('Maksimal ' . self::MAX_IMAGES . ' gambar per unggahan.');
        }

        $allowedMime = ['image/jpeg', 'image/png', 'image/webp'];
        $allowedExt  = ['jpg', 'jpeg', 'png', 'webp'];

        foreach ($files as $file) {
            if (! $file->isValid() || $file->hasMoved()) {
                continue;
            }

            $ext  = strtolower((string) $file->getClientExtension());
            $mime = (string) $file->getMimeType();

            if ($file->getSize() > 2 * 1024 * 1024
                || ! in_array($ext, $allowedExt, true)
                || ! in_array($mime, $allowedMime, true)
                || ! @getimagesize($file->getTempName())) {
                throw new \DomainException('Setiap gambar harus JPG, PNG atau WebP (maks. 2 MB).');
            }

            $name = $file->getRandomName();
            $file->move(FCPATH . 'uploads/products', $name);
            $saved[] = $name;
        }

        return $saved;
    }

    /** Hapus file fisik satu gambar dari folder uploads/products. */
    protected function deleteImageFile(string $image): void
    {
        $path = FCPATH . 'uploads/products/' . basename($image);
        if (is_file($path)) {
            @unlink($path);
        }
    }

    /** Simpan daftar gambar + tandai gambar pertama sebagai gambar utama bila belum ada. */
    protected function storeImages(int $productId, array $names, bool $makeFirstPrimary = true): void
    {
        $images = new ProductImageModel();
        $hasPrimary = (bool) $images->where('id_product', $productId)->where('is_primary', 1)->countAllResults();

        foreach ($names as $i => $name) {
            $images->insert([
                'id_product' => $productId,
                'image'      => 'uploads/products/' . $name,
                'is_primary' => ($makeFirstPrimary && ! $hasPrimary && $i === 0) ? 1 : 0,
            ]);
        }
    }
}
