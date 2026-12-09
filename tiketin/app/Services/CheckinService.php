<?php

namespace App\Services;

use App\Models\CheckInModel;
use App\Models\ETicketModel;
use CodeIgniter\Database\BaseConnection;

/**
 * Validasi QR Code saat check-in (FR-053..FR-059, PRD 11.4).
 * Urutan pemeriksaan: token terdaftar -> acara cocok -> pembayaran Paid -> tiket belum dipakai.
 * Perubahan Valid -> Used atomik sehingga dua petugas tidak bisa memvalidasi tiket yang sama.
 */
class CheckinService
{
    public const REASONS = [
        'notfound'   => 'Tiket tidak ditemukan',
        'wrongevent' => 'Tiket untuk acara lain',
        'unpaid'     => 'Pembayaran belum lunas',
        'cancelled'  => 'Tiket dibatalkan',
        'used'       => 'Tiket sudah digunakan',
    ];

    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    /**
     * @return int id baris check_ins yang mencatat hasil pindaian
     */
    public function validate(int $eventId, int $officerId, string $code): int
    {
        $code   = trim($code);
        $ticket = null;
        if ($code !== '') {
            $ticket = model(ETicketModel::class)->withDetails()
                ->groupStart()
                ->where('e_tickets.qr_token', strtolower($code))
                ->orWhere('e_tickets.ticket_code', strtoupper($code))
                ->groupEnd()
                ->first();
        }

        $reason = match (true) {
            $ticket === null                          => 'notfound',
            (int) $ticket['event_id'] !== $eventId    => 'wrongevent',
            $ticket['booking_status'] !== 'paid'      => 'unpaid',
            $ticket['status'] === 'cancelled'         => 'cancelled',
            default                                   => null,
        };

        $now = date('Y-m-d H:i:s');
        if ($reason === null) {
            // Atomik: hanya satu UPDATE yang berhasil untuk tiket berstatus valid.
            $this->db->query("UPDATE e_tickets SET status = 'used', used_at = ?, updated_at = ? WHERE id = ? AND status = 'valid'", [$now, $now, $ticket['id']]);
            if ($this->db->affectedRows() !== 1) {
                $reason = 'used';
            }
        }

        return (int) model(CheckInModel::class)->insert([
            'e_ticket_id'  => $ticket['id'] ?? null,
            'event_id'     => $eventId,
            'officer_id'   => $officerId,
            'scanned_code' => mb_substr($code === '' ? '(kosong)' : $code, 0, 100),
            'checkin_time' => $now,
            'status'       => $reason === null ? 'success' : 'rejected',
            'reason'       => $reason,
        ]);
    }

    /** Rekap kehadiran per acara: tiket valid+used, sudah check-in. */
    public function attendance(int $eventId): array
    {
        $row = $this->db->query(
            "SELECT
                SUM(CASE WHEN et.status IN ('valid','used') THEN 1 ELSE 0 END) AS total,
                SUM(CASE WHEN et.status = 'used' THEN 1 ELSE 0 END) AS checked_in
             FROM e_tickets et
             JOIN booking_items bi ON bi.id = et.booking_item_id
             JOIN bookings b ON b.id = bi.booking_id
             WHERE b.event_id = ? AND b.status = 'paid'",
            [$eventId],
        )->getRowArray();

        $total = (int) ($row['total'] ?? 0);
        $in    = (int) ($row['checked_in'] ?? 0);

        return ['total' => $total, 'checked_in' => $in, 'pct' => $total > 0 ? (int) round($in / $total * 100) : 0];
    }
}
