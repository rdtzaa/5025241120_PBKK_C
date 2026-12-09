<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * php spark db:seed DatabaseSeeder
 * Mengisi data master + transaksi demo. Semua akun demo berpassword: password123
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(MasterSeeder::class);
        $this->call(DemoTransactionSeeder::class);
    }
}
