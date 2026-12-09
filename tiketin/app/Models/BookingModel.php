<?php

namespace App\Models;

use CodeIgniter\Model;

class BookingModel extends Model
{
    protected $table          = 'bookings';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useSoftDeletes = false;
    protected $allowedFields  = ['booking_code', 'user_id', 'event_id', 'booking_date', 'buyer_name', 'buyer_email', 'buyer_phone', 'subtotal', 'admin_fee', 'discount', 'total_amount', 'status', 'expired_at', 'paid_at'];
    protected $useTimestamps  = true;
    protected $createdField   = 'created_at';
    protected $updatedField   = 'updated_at';

    public function withEvent()
    {
        return $this->select('bookings.*, events.event_name, events.slug AS event_slug, events.event_date, events.start_time, events.end_time, events.venue, events.city, events.organizer_id,
                event_categories.color, event_categories.icon, event_categories.category_name, users.name AS customer_name, users.email AS customer_email')
            ->join('events', 'events.id = bookings.event_id')
            ->join('event_categories', 'event_categories.id = events.category_id')
            ->join('users', 'users.id = bookings.user_id');
    }
}
