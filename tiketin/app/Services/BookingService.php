<?php

namespace App\Services;

use App\Models\BookingItemModel;
use App\Models\BookingModel;
use App\Models\EventModel;
use App\Models\PaymentModel;
use App\Models\TicketCategoryModel;
use CodeIgniter\Database\BaseConnection;

/**
 * Logika pemesanan: reservasi stok atomik, kedaluwarsa, pembatalan, pelunasan, refund.
 * Stok: Available = Quota - Reserved - Sold (PRD 8.4). Semua perubahan stok
 * dilakukan di dalam transaksi database dengan row lock (SELECT ... FOR UPDATE).
 */
class BookingService
{
    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    /**
     * Total = (Harga x Quantity) + Admin Fee - Discount (PRD 11.1).
     *
     * @param list<array{price:float|int|string,quantity:int}> $lines
     *
     * @return array{subtotal:float,admin_fee:float,discount:float,total:float}
     */
    public static function calculateTotals(array $lines, float $adminFee, float $discount = 0): array
    {
        $subtotal = 0.0;
        foreach ($lines as $l) {
            $subtotal += (float) $l['price'] * (int) $l['quantity'];
        }
        $fee   = $subtotal > 0 ? $adminFee : 0.0; // acara gratis tanpa biaya admin
        $total = max(0, $subtotal + $fee - $discount);

        return ['subtotal' => $subtotal, 'admin_fee' => $fee, 'discount' => $discount, 'total' => $total];
    }

    /**
     * Buat booking dan reservasi stok.
     *
     * @param array<int|string,int|string> $quantities [ticket_category_id => qty]
     */
    public function create(int $userId, int $eventId, array $quantities): array
    {
        $this->expireOverdue();

        $quantities = array_filter(array_map('intval', $quantities), static fn ($q) => $q > 0);
        if ($quantities === []) {
            throw new BookingException('Pilih minimal 1 tiket.');
        }

        $event = model(EventModel::class)->find($eventId);
        if (! $event || $event['status'] !== 'published' || $event['event_date'] < date('Y-m-d')) {
            throw new BookingException('Acara tidak tersedia untuk dipesan.');
        }

        $settings = service('settings');
        $maxTotal = $settings->int('max_tickets_per_order');
        if (array_sum($quantities) > $maxTotal) {
            throw new BookingException("Maksimal {$maxTotal} tiket per pesanan.");
        }

        $this->db->transBegin();

        try {
            $ids  = array_map('intval', array_keys($quantities));
            $rows = $this->db->query(
                'SELECT * FROM ticket_categories WHERE id IN ? AND event_id = ? AND deleted_at IS NULL FOR UPDATE',
                [$ids, $eventId],
            )->getResultArray();

            if (count($rows) !== count($ids)) {
                throw new BookingException('Kategori tiket tidak valid.');
            }

            $lines = [];
            foreach ($rows as $tc) {
                $qty = $quantities[$tc['id']];
                if (! TicketCategoryModel::onSale($tc)) {
                    throw new BookingException("Tiket {$tc['ticket_name']} sedang tidak dijual.");
                }
                if ($qty > (int) $tc['max_per_order']) {
                    throw new BookingException("Maksimal {$tc['max_per_order']} tiket {$tc['ticket_name']} per pesanan.");
                }
                $available = TicketCategoryModel::available($tc);
                if ($qty > $available) {
                    throw new BookingException($available === 0
                        ? "Tiket {$tc['ticket_name']} sudah habis."
                        : "Sisa tiket {$tc['ticket_name']} hanya {$available}.");
                }
                $lines[] = ['tc' => $tc, 'price' => $tc['price'], 'quantity' => $qty];
            }

            $totals = self::calculateTotals($lines, (float) $settings->int('admin_fee'));
            $user   = model(\App\Models\UserModel::class)->find($userId);
            $now    = time();

            $bookingId = model(BookingModel::class)->insert([
                'booking_code' => $this->newCode(),
                'user_id'      => $userId,
                'event_id'     => $eventId,
                'booking_date' => date('Y-m-d H:i:s', $now),
                'buyer_name'   => $user['name'] ?? null,
                'buyer_email'  => $user['email'] ?? null,
                'buyer_phone'  => $user['phone'] ?? null,
                'subtotal'     => $totals['subtotal'],
                'admin_fee'    => $totals['admin_fee'],
                'discount'     => $totals['discount'],
                'total_amount' => $totals['total'],
                'status'       => 'pending',
                'expired_at'   => date('Y-m-d H:i:s', $now + $settings->int('payment_timeout_minutes') * 60),
            ]);

            foreach ($lines as $l) {
                // Snapshot harga di booking_items (PRD 8.3).
                model(BookingItemModel::class)->insert([
                    'booking_id'         => $bookingId,
                    'ticket_category_id' => $l['tc']['id'],
                    'ticket_name'        => $l['tc']['ticket_name'],
                    'quantity'           => $l['quantity'],
                    'unit_price'         => $l['price'],
                    'subtotal'           => (float) $l['price'] * $l['quantity'],
                ]);
                $this->db->query('UPDATE ticket_categories SET reserved_qty = reserved_qty + ? WHERE id = ?', [$l['quantity'], $l['tc']['id']]);
            }

            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();

            throw $e;
        }

        $booking = model(BookingModel::class)->find($bookingId);
        service('activity')->log('Membuat booking', $booking['booking_code'] . ' · ' . $event['event_name'], $userId);

        return $booking;
    }

    /**
     * Batalkan booking pending yang melewati batas waktu dan lepas stoknya (FR-034).
     *
     * @return int jumlah booking yang dikedaluwarsakan
     */
    public function expireOverdue(): int
    {
        $ids = model(BookingModel::class)
            ->select('id')
            ->where('status', 'pending')
            ->where('expired_at <', date('Y-m-d H:i:s'))
            ->findColumn('id') ?? [];

        $n = 0;
        foreach ($ids as $id) {
            if ($this->release((int) $id, 'expired')) {
                $n++;
            }
        }

        return $n;
    }

    public function cancel(array $booking): bool
    {
        if ($booking['status'] !== 'pending') {
            throw new BookingException('Hanya booking berstatus Pending yang bisa dibatalkan.');
        }
        $ok = $this->release((int) $booking['id'], 'cancelled');
        if ($ok) {
            service('activity')->log('Membatalkan booking', $booking['booking_code']);
        }

        return $ok;
    }

    /**
     * Ubah status pending -> expired/cancelled dan kembalikan stok reserved. Atomik:
     * hanya satu proses yang berhasil mengubah status (conditional update).
     */
    private function release(int $bookingId, string $status): bool
    {
        $this->db->transBegin();

        try {
            $this->db->query('UPDATE bookings SET status = ?, updated_at = ? WHERE id = ? AND status = ?', [$status, date('Y-m-d H:i:s'), $bookingId, 'pending']);
            if ($this->db->affectedRows() !== 1) {
                $this->db->transRollback();

                return false;
            }

            foreach (model(BookingItemModel::class)->where('booking_id', $bookingId)->findAll() as $item) {
                $this->db->query(
                    'UPDATE ticket_categories SET reserved_qty = GREATEST(reserved_qty - ?, 0) WHERE id = ?',
                    [$item['quantity'], $item['ticket_category_id']],
                );
            }
            $this->db->query(
                "UPDATE payments SET payment_status = 'expired', updated_at = ? WHERE booking_id = ? AND payment_status = 'pending'",
                [date('Y-m-d H:i:s'), $bookingId],
            );

            $this->db->transCommit();

            return true;
        } catch (\Throwable $e) {
            $this->db->transRollback();

            throw $e;
        }
    }

    /**
     * Pelunasan: pending -> paid, stok reserved -> sold, terbitkan e-ticket.
     * Idempoten: dipanggil dua kali tidak menerbitkan tiket ganda.
     *
     * @return bool true bila status berubah menjadi paid pada panggilan ini
     */
    public function markPaid(int $bookingId, string $paidAt): bool
    {
        $this->db->transBegin();

        try {
            $this->db->query("UPDATE bookings SET status = 'paid', paid_at = ?, updated_at = ? WHERE id = ? AND status = 'pending'", [$paidAt, date('Y-m-d H:i:s'), $bookingId]);
            if ($this->db->affectedRows() !== 1) {
                $this->db->transRollback();

                return false;
            }

            foreach (model(BookingItemModel::class)->where('booking_id', $bookingId)->findAll() as $item) {
                $this->db->query(
                    'UPDATE ticket_categories SET reserved_qty = GREATEST(reserved_qty - ?, 0), sold_qty = sold_qty + ? WHERE id = ?',
                    [$item['quantity'], $item['quantity'], $item['ticket_category_id']],
                );
            }

            service('ticketing')->issueForBooking($bookingId);

            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();

            throw $e;
        }

        return true;
    }

    /**
     * Refund manual oleh admin: paid -> refunded, tiket valid dibatalkan, stok dikembalikan.
     */
    public function refund(array $booking): void
    {
        if ($booking['status'] !== 'paid') {
            throw new BookingException('Hanya booking berstatus Paid yang bisa direfund.');
        }

        $this->db->transBegin();

        try {
            $this->db->query("UPDATE bookings SET status = 'refunded', updated_at = ? WHERE id = ? AND status = 'paid'", [date('Y-m-d H:i:s'), $booking['id']]);
            if ($this->db->affectedRows() !== 1) {
                throw new BookingException('Status booking sudah berubah.');
            }

            foreach (model(BookingItemModel::class)->where('booking_id', $booking['id'])->findAll() as $item) {
                $this->db->query("UPDATE e_tickets SET status = 'cancelled', updated_at = ? WHERE booking_item_id = ? AND status = 'valid'", [date('Y-m-d H:i:s'), $item['id']]);
                $released = $this->db->affectedRows();
                if ($released > 0) {
                    $this->db->query('UPDATE ticket_categories SET sold_qty = GREATEST(sold_qty - ?, 0) WHERE id = ?', [$released, $item['ticket_category_id']]);
                }
            }
            $this->db->query("UPDATE payments SET payment_status = 'refunded', updated_at = ? WHERE booking_id = ? AND payment_status = 'paid'", [date('Y-m-d H:i:s'), $booking['id']]);

            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();

            throw $e;
        }

        service('activity')->log('Refund booking', $booking['booking_code']);
    }

    /** Simpan data pemesan & peserta saat checkout (FR-030). */
    public function saveAttendees(array $booking, array $buyer, array $attendees): void
    {
        model(BookingModel::class)->update($booking['id'], [
            'buyer_name'  => $buyer['name'],
            'buyer_email' => $buyer['email'],
            'buyer_phone' => $buyer['phone'],
        ]);

        foreach (model(BookingItemModel::class)->where('booking_id', $booking['id'])->findAll() as $item) {
            $list = array_values($attendees[$item['id']] ?? []);
            model(BookingItemModel::class)->update($item['id'], ['attendees' => json_encode(array_slice($list, 0, (int) $item['quantity']))]);
        }
    }

    /**
     * Kode booking unik, mis. TKT-261209-8F3K2. Bagian acak 5 karakter juga unik global
     * karena dipakai sebagai dasar kode tiket (ET-8F3K2-01).
     */
    public function newCode(?int $timestamp = null): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $model    = model(BookingModel::class);
        do {
            $rand = '';
            for ($i = 0; $i < 5; $i++) {
                $rand .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
        } while ($model->like('booking_code', '-' . $rand, 'before')->countAllResults() > 0);

        return 'TKT-' . date('ymd', $timestamp ?? time()) . '-' . $rand;
    }

    /** Pembayaran terakhir untuk booking. */
    public function latestPayment(int $bookingId): ?array
    {
        return model(PaymentModel::class)->where('booking_id', $bookingId)->orderBy('id', 'DESC')->first();
    }
}
