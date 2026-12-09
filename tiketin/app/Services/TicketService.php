<?php

namespace App\Services;

use App\Models\BookingItemModel;
use App\Models\BookingModel;
use App\Models\ETicketModel;

/**
 * Penerbitan e-ticket setelah pembayaran terverifikasi (FR-045 s.d. FR-047).
 */
class TicketService
{
    /**
     * Terbitkan e-ticket untuk seluruh item booking. Idempoten: booking yang sudah
     * punya tiket tidak diterbitkan ulang (mencegah tiket ganda dari callback berulang).
     *
     * @return int jumlah tiket yang diterbitkan
     */
    public function issueForBooking(int $bookingId): int
    {
        $booking = model(BookingModel::class)->find($bookingId);
        $items   = model(BookingItemModel::class)->where('booking_id', $bookingId)->orderBy('id')->findAll();
        $tickets = model(ETicketModel::class);

        $itemIds = array_column($items, 'id');
        if ($itemIds && $tickets->whereIn('booking_item_id', $itemIds)->countAllResults() > 0) {
            return 0;
        }

        $suffix = substr($booking['booking_code'], -5);
        $seq    = 1;
        $now    = date('Y-m-d H:i:s');
        $issued = 0;

        foreach ($items as $item) {
            $attendees = json_decode((string) $item['attendees'], true) ?: [];
            for ($i = 0; $i < (int) $item['quantity']; $i++) {
                $att = $attendees[$i] ?? [];
                $tickets->insert([
                    'booking_item_id' => $item['id'],
                    'ticket_code'     => sprintf('ET-%s-%02d', $suffix, $seq++),
                    'attendee_name'   => trim($att['name'] ?? '') ?: ($booking['buyer_name'] ?: 'Peserta'),
                    'attendee_email'  => trim($att['email'] ?? '') ?: $booking['buyer_email'],
                    'qr_token'        => $this->newToken(),
                    'status'          => 'valid',
                    'issued_at'       => $now,
                ]);
                $issued++;
            }
        }

        return $issued;
    }

    /** Token acak 40 karakter heksadesimal, unik. */
    public function newToken(): string
    {
        $model = model(ETicketModel::class);
        do {
            $token = bin2hex(random_bytes(20));
        } while ($model->where('qr_token', $token)->countAllResults() > 0);

        return $token;
    }
}
