<?php

namespace App\Models;

use CodeIgniter\Model;

class ETicketModel extends Model
{
    protected $table          = 'e_tickets';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useSoftDeletes = false;
    protected $allowedFields  = ['booking_item_id', 'ticket_code', 'attendee_name', 'attendee_email', 'qr_token', 'status', 'issued_at', 'used_at'];
    protected $useTimestamps  = true;
    protected $createdField   = 'created_at';
    protected $updatedField   = 'updated_at';

    /** E-ticket lengkap dengan booking & acara. */
    public function withDetails()
    {
        return $this->select('e_tickets.*, booking_items.ticket_name, booking_items.booking_id, bookings.booking_code, bookings.user_id, bookings.status AS booking_status,
                events.id AS event_id, events.event_name, events.slug AS event_slug, events.event_date, events.start_time, events.end_time, events.venue, events.city, events.address, events.organizer_id,
                event_categories.category_name, event_categories.color, event_categories.icon')
            ->join('booking_items', 'booking_items.id = e_tickets.booking_item_id')
            ->join('bookings', 'bookings.id = booking_items.booking_id')
            ->join('events', 'events.id = bookings.event_id')
            ->join('event_categories', 'event_categories.id = events.category_id');
    }
}
