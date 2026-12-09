<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Melepas reservasi stok untuk booking Pending yang melewati batas waktu pembayaran (PRD 8.4).
 * Jalankan berkala lewat cron / Task Scheduler, mis. setiap menit:
 *   * * * * * php /path/to/tiketin/spark bookings:expire
 * Sistem juga menjalankan pembersihan ini secara otomatis saat halaman pemesanan dibuka.
 */
class ExpireBookings extends BaseCommand
{
    protected $group       = 'TIKETIN';
    protected $name        = 'bookings:expire';
    protected $description = 'Ubah booking Pending yang kedaluwarsa menjadi Expired dan kembalikan stok tiket.';

    public function run(array $params)
    {
        $n = service('booking')->expireOverdue();
        CLI::write(date('Y-m-d H:i:s') . ' · ' . $n . ' booking ditandai Expired.', $n > 0 ? 'yellow' : 'green');
    }
}
