<?php

namespace App\Models;

use CodeIgniter\Model;

class TicketCategoryModel extends Model
{
    protected $table          = 'ticket_categories';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useSoftDeletes = true;
    protected $allowedFields  = ['event_id', 'ticket_name', 'price', 'quota', 'reserved_qty', 'sold_qty', 'max_per_order', 'sale_start', 'sale_end', 'is_active'];
    protected $useTimestamps  = true;
    protected $createdField   = 'created_at';
    protected $updatedField   = 'updated_at';

    /** Available = Quota - Reserved - Sold (PRD 8.4). */
    public static function available(array $t): int
    {
        return max(0, (int) $t['quota'] - (int) $t['reserved_qty'] - (int) $t['sold_qty']);
    }

    public static function onSale(array $t, ?int $now = null): bool
    {
        $now ??= time();

        return (int) $t['is_active'] === 1
            && strtotime($t['sale_start']) <= $now
            && strtotime($t['sale_end']) >= $now;
    }
}
