<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Menyelaraskan skema ShopEase dengan Hand-On Lab Week 12 (Product Management).
 *
 * Perubahan:
 *  - categories.id          -> categories.id_category
 *  - products.id            -> products.id_product
 *  - products.category_id   -> products.id_category
 *  - products.status        : ENUM('active','inactive') -> ENUM('tersedia','tidak tersedia')
 *  - products.slug          : ditambahkan (HOL mensyaratkan slug produk)
 *  - categories.updated_at, products.updated_at ditambahkan
 *  - tabel product_images dibuat (multi gambar + is_primary)
 *  - products.image lama dimigrasikan ke product_images sebagai is_primary = 1
 */
class HolProductSchema extends Migration
{
    public function up()
    {
        $db = $this->db;
        $prefix = $db->DBPrefix;

        $db->query('SET FOREIGN_KEY_CHECKS=0');

        // 1. Lepas FK yang mereferensikan products.id / categories.id
        $this->dropForeignKeyIfExists('products', 'products_ibfk_1');
        $this->dropForeignKeyIfExists('cart_items', 'cart_items_ibfk_2');
        $this->dropForeignKeyIfExists('order_items', 'order_items_ibfk_2');

        // 2. Rename primary key & foreign key sesuai penamaan HOL
        $db->query("ALTER TABLE `{$prefix}categories` CHANGE `id` `id_category` INT(11) NOT NULL AUTO_INCREMENT");
        $db->query("ALTER TABLE `{$prefix}products` CHANGE `id` `id_product` INT(11) NOT NULL AUTO_INCREMENT");
        $db->query("ALTER TABLE `{$prefix}products` CHANGE `category_id` `id_category` INT(11) NOT NULL");

        // 3. Kolom updated_at
        foreach (['categories', 'products'] as $table) {
            $columns = array_column($db->query("DESCRIBE `{$prefix}{$table}`")->getResultArray(), 'Field');
            if (! in_array('updated_at', $columns, true)) {
                $db->query("ALTER TABLE `{$prefix}{$table}` ADD `updated_at` DATETIME NULL DEFAULT NULL");
            }
        }

        // 4. Slug produk (HOL: VARCHAR(120) NOT NULL UNIQUE)
        $columns = array_column($db->query("DESCRIBE `{$prefix}products`")->getResultArray(), 'Field');
        if (! in_array('slug', $columns, true)) {
            $db->query("ALTER TABLE `{$prefix}products` ADD `slug` VARCHAR(120) NULL");
        }
        $this->backfillProductSlugs();
        $db->query("ALTER TABLE `{$prefix}products` MODIFY `slug` VARCHAR(120) NOT NULL");
        $db->query("ALTER TABLE `{$prefix}products` ADD UNIQUE KEY `products_slug_unique` (`slug`)");

        // 5. Status: active/inactive -> tersedia/tidak tersedia
        $db->query("ALTER TABLE `{$prefix}products` ADD `status_new` ENUM('tersedia','tidak tersedia') NOT NULL DEFAULT 'tersedia'");
        $db->query("UPDATE `{$prefix}products` SET `status_new` = IF(`status` = 'active', 'tersedia', 'tidak tersedia')");
        $db->query("ALTER TABLE `{$prefix}products` DROP COLUMN `status`");
        $db->query("ALTER TABLE `{$prefix}products` CHANGE `status_new` `status` ENUM('tersedia','tidak tersedia') NOT NULL DEFAULT 'tersedia'");

        // 6. Tabel product_images
        $db->query(
            "CREATE TABLE IF NOT EXISTS `{$prefix}product_images` (
                `id_image` INT(11) NOT NULL AUTO_INCREMENT,
                `id_product` INT(11) NOT NULL,
                `image` VARCHAR(255) NOT NULL,
                `is_primary` TINYINT(1) NOT NULL DEFAULT 0,
                `created_at` DATETIME NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id_image`),
                KEY `product_images_id_product_index` (`id_product`),
                CONSTRAINT `product_images_ibfk_1` FOREIGN KEY (`id_product`)
                    REFERENCES `{$prefix}products` (`id_product`)
                    ON UPDATE CASCADE ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci"
        );

        // 7. Migrasikan gambar lama (products.image) ke product_images
        if (in_array('image', $columns, true)) {
            $rows = $db->query("SELECT `id_product`, `image` FROM `{$prefix}products` WHERE `image` IS NOT NULL AND `image` != ''")->getResultArray();
            foreach ($rows as $row) {
                $exists = $db->query(
                    "SELECT `id_image` FROM `{$prefix}product_images` WHERE `id_product` = ? AND `image` = ?",
                    [$row['id_product'], $row['image']]
                )->getRow();
                if (! $exists) {
                    $db->query(
                        "INSERT INTO `{$prefix}product_images` (`id_product`, `image`, `is_primary`) VALUES (?, ?, 1)",
                        [$row['id_product'], $row['image']]
                    );
                }
            }
            $db->query("ALTER TABLE `{$prefix}products` DROP COLUMN `image`");
        }

        // 8. Pasang kembali FK
        $db->query(
            "ALTER TABLE `{$prefix}products` ADD CONSTRAINT `products_ibfk_1` FOREIGN KEY (`id_category`)
                REFERENCES `{$prefix}categories` (`id_category`) ON UPDATE CASCADE ON DELETE RESTRICT"
        );
        $db->query(
            "ALTER TABLE `{$prefix}cart_items` ADD CONSTRAINT `cart_items_ibfk_2` FOREIGN KEY (`product_id`)
                REFERENCES `{$prefix}products` (`id_product`) ON UPDATE CASCADE ON DELETE RESTRICT"
        );
        $db->query(
            "ALTER TABLE `{$prefix}order_items` ADD CONSTRAINT `order_items_ibfk_2` FOREIGN KEY (`product_id`)
                REFERENCES `{$prefix}products` (`id_product`) ON UPDATE CASCADE ON DELETE RESTRICT"
        );

        $db->query('SET FOREIGN_KEY_CHECKS=1');
    }

    public function down()
    {
        $db = $this->db;
        $prefix = $db->DBPrefix;

        $db->query('SET FOREIGN_KEY_CHECKS=0');

        $this->dropForeignKeyIfExists('products', 'products_ibfk_1');
        $this->dropForeignKeyIfExists('cart_items', 'cart_items_ibfk_2');
        $this->dropForeignKeyIfExists('order_items', 'order_items_ibfk_2');
        $this->dropForeignKeyIfExists('product_images', 'product_images_ibfk_1');

        // Kembalikan gambar utama ke products.image
        $columns = array_column($db->query("DESCRIBE `{$prefix}products`")->getResultArray(), 'Field');
        if (! in_array('image', $columns, true)) {
            $db->query("ALTER TABLE `{$prefix}products` ADD `image` TEXT NULL");
            $db->query(
                "UPDATE `{$prefix}products` p
                 JOIN `{$prefix}product_images` i ON i.`id_product` = p.`id_product` AND i.`is_primary` = 1
                 SET p.`image` = i.`image`"
            );
        }

        $db->query("DROP TABLE IF EXISTS `{$prefix}product_images`");

        $db->query("ALTER TABLE `{$prefix}products` ADD `status_old` ENUM('active','inactive') NULL DEFAULT 'active'");
        $db->query("UPDATE `{$prefix}products` SET `status_old` = IF(`status` = 'tersedia', 'active', 'inactive')");
        $db->query("ALTER TABLE `{$prefix}products` DROP COLUMN `status`");
        $db->query("ALTER TABLE `{$prefix}products` CHANGE `status_old` `status` ENUM('active','inactive') NULL DEFAULT 'active'");

        $db->query("ALTER TABLE `{$prefix}products` DROP INDEX `products_slug_unique`");
        $db->query("ALTER TABLE `{$prefix}products` DROP COLUMN `slug`");
        $db->query("ALTER TABLE `{$prefix}products` DROP COLUMN `updated_at`");
        $db->query("ALTER TABLE `{$prefix}categories` DROP COLUMN `updated_at`");

        $db->query("ALTER TABLE `{$prefix}products` CHANGE `id_product` `id` INT(11) NOT NULL AUTO_INCREMENT");
        $db->query("ALTER TABLE `{$prefix}products` CHANGE `id_category` `category_id` INT(11) NOT NULL");
        $db->query("ALTER TABLE `{$prefix}categories` CHANGE `id_category` `id` INT(11) NOT NULL AUTO_INCREMENT");

        $db->query(
            "ALTER TABLE `{$prefix}products` ADD CONSTRAINT `products_ibfk_1` FOREIGN KEY (`category_id`)
                REFERENCES `{$prefix}categories` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT"
        );
        $db->query(
            "ALTER TABLE `{$prefix}cart_items` ADD CONSTRAINT `cart_items_ibfk_2` FOREIGN KEY (`product_id`)
                REFERENCES `{$prefix}products` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT"
        );
        $db->query(
            "ALTER TABLE `{$prefix}order_items`" . " ADD CONSTRAINT `order_items_ibfk_2` FOREIGN KEY (`product_id`)
                REFERENCES `{$prefix}products` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT"
        );

        $db->query('SET FOREIGN_KEY_CHECKS=1');
    }

    private function dropForeignKeyIfExists(string $table, string $constraint): void
    {
        $prefix = $this->db->DBPrefix;
        $found = $this->db->query(
            'SELECT CONSTRAINT_NAME FROM information_schema.TABLE_CONSTRAINTS
             WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = ? AND CONSTRAINT_NAME = ? AND CONSTRAINT_TYPE = ?',
            [$prefix . $table, $constraint, 'FOREIGN KEY']
        )->getRow();

        if ($found) {
            $this->db->query("ALTER TABLE `{$prefix}{$table}` DROP FOREIGN KEY `{$constraint}`");
        }
    }

    private function backfillProductSlugs(): void
    {
        $prefix = $this->db->DBPrefix;
        $rows = $this->db->query("SELECT `id_product`, `name`, `slug` FROM `{$prefix}products`")->getResultArray();
        $used = [];

        foreach ($rows as $row) {
            if (! empty($row['slug'])) {
                $used[$row['slug']] = true;
                continue;
            }

            $base = url_title($row['name'], '-', true) ?: 'produk';
            $slug = $base;
            $i = 1;
            while (isset($used[$slug])) {
                $slug = $base . '-' . $i++;
            }
            $used[$slug] = true;

            $this->db->query(
                "UPDATE `{$prefix}products` SET `slug` = ? WHERE `id_product` = ?",
                [$slug, $row['id_product']]
            );
        }
    }
}
