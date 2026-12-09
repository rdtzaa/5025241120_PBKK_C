<?php

namespace App\Models;

use CodeIgniter\Model;

class EventModel extends Model
{
    protected $table          = 'events';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useSoftDeletes = true;
    protected $allowedFields  = ['organizer_id', 'category_id', 'event_name', 'slug', 'description', 'poster', 'event_date', 'start_time', 'end_time', 'venue', 'city', 'address', 'status'];
    protected $useTimestamps  = true;
    protected $createdField   = 'created_at';
    protected $updatedField   = 'updated_at';

    /** Query dasar acara + kategori + penyelenggara + agregat stok. */
    public function withDetails()
    {
        return $this->select('events.*, event_categories.category_name, event_categories.slug AS category_slug, event_categories.color, event_categories.icon,
                users.name AS organizer_name, users.organization,
                (SELECT COALESCE(SUM(tc.quota),0) FROM ticket_categories tc WHERE tc.event_id = events.id AND tc.deleted_at IS NULL) AS total_quota,
                (SELECT COALESCE(SUM(tc.sold_qty),0) FROM ticket_categories tc WHERE tc.event_id = events.id AND tc.deleted_at IS NULL) AS total_sold,
                (SELECT COALESCE(SUM(tc.reserved_qty),0) FROM ticket_categories tc WHERE tc.event_id = events.id AND tc.deleted_at IS NULL) AS total_reserved,
                (SELECT COALESCE(MIN(CASE WHEN tc.sale_end >= NOW() AND tc.quota > tc.sold_qty + tc.reserved_qty THEN tc.price END), MIN(tc.price)) FROM ticket_categories tc WHERE tc.event_id = events.id AND tc.deleted_at IS NULL AND tc.is_active = 1) AS min_price', false)
            ->join('event_categories', 'event_categories.id = events.category_id')
            ->join('users', 'users.id = events.organizer_id');
    }

    /** Acara yang tampil ke publik: published dan belum lewat. */
    public function publicListing()
    {
        return $this->withDetails()
            ->where('events.status', 'published')
            ->where('events.event_date >=', date('Y-m-d'));
    }

    public function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        helper('text');
        $base = url_title(convert_accented_characters($name), '-', true) ?: 'acara';
        $slug = $base;
        $i    = 2;

        while (true) {
            $q = $this->withDeleted()->where('slug', $slug);
            if ($ignoreId) {
                $q->where('id !=', $ignoreId);
            }
            if ($q->countAllResults() === 0) {
                return $slug;
            }
            $slug = $base . '-' . $i++;
        }
    }
}
