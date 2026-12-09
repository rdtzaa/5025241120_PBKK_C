<?php

namespace App\Services;

use CodeIgniter\Database\BaseConnection;

/**
 * Laporan FR-061..FR-067. Setiap laporan menghasilkan struktur tabel generik
 * yang dipakai untuk pratinjau web, PDF (Dompdf), dan Excel (PhpSpreadsheet).
 */
class ReportService
{
    public const TYPES = [
        'events'     => ['id' => 'FR-061', 'label' => 'Daftar acara', 'icon' => 'calendar-event'],
        'sales'      => ['id' => 'FR-062', 'label' => 'Penjualan tiket', 'icon' => 'ticket-perforated'],
        'payments'   => ['id' => 'FR-063', 'label' => 'Transaksi pembayaran', 'icon' => 'credit-card'],
        'revenue'    => ['id' => 'FR-064', 'label' => 'Pendapatan per acara', 'icon' => 'cash-stack'],
        'categories' => ['id' => 'FR-065', 'label' => 'Penjualan per kategori', 'icon' => 'tags'],
        'attendees'  => ['id' => 'FR-066', 'label' => 'Daftar peserta', 'icon' => 'people'],
        'attendance' => ['id' => 'FR-067', 'label' => 'Kehadiran peserta', 'icon' => 'person-check'],
    ];

    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    /**
     * @param array{from?:string,to?:string,event_id?:int|string|null} $f
     * @param int|null $organizerId batasi ke acara milik organizer
     *
     * @return array{type:string,title:string,cols:list<string>,align:list<string>,rows:list<list<string>>,foot:list<string>}
     */
    public function build(string $type, array $f, ?int $organizerId = null): array
    {
        $type = isset(self::TYPES[$type]) ? $type : 'revenue';
        $from = ! empty($f['from']) ? $f['from'] : date('Y-m-01', strtotime('-2 months'));
        $to   = ! empty($f['to']) ? $f['to'] : date('Y-m-d');
        $ev   = ! empty($f['event_id']) ? (int) $f['event_id'] : null;

        $scope  = '';
        $params = [];
        if ($organizerId) {
            $scope .= ' AND e.organizer_id = ' . (int) $organizerId;
        }
        if ($ev) {
            $scope .= ' AND e.id = ' . $ev;
        }
        $range = [$from . ' 00:00:00', $to . ' 23:59:59'];

        $r = match ($type) {
            'events'     => $this->events($scope),
            'sales'      => $this->sales($scope, $range),
            'payments'   => $this->payments($scope, $range),
            'revenue'    => $this->revenue($scope, $range),
            'categories' => $this->categories($scope, $range),
            'attendees'  => $this->attendees($scope, $range),
            'attendance' => $this->attendance($scope),
        };

        return ['type' => $type, 'title' => self::TYPES[$type]['label'], 'from' => $from, 'to' => $to] + $r;
    }

    private function events(string $scope): array
    {
        $rows = $this->db->query(
            "SELECT e.event_name, c.category_name, e.event_date, e.city, e.status,
                    COALESCE(SUM(t.quota),0) quota, COALESCE(SUM(t.sold_qty),0) sold
             FROM events e JOIN event_categories c ON c.id = e.category_id
             LEFT JOIN ticket_categories t ON t.event_id = e.id AND t.deleted_at IS NULL
             WHERE e.deleted_at IS NULL {$scope}
             GROUP BY e.id ORDER BY e.event_date",
        )->getResultArray();

        return [
            'cols'  => ['Acara', 'Kategori', 'Tanggal', 'Kota', 'Status', 'Kuota', 'Terjual'],
            'align' => ['l', 'l', 'l', 'l', 'l', 'r', 'r'],
            'rows'  => array_map(static fn ($r) => [$r['event_name'], $r['category_name'], tgl($r['event_date']), $r['city'], ucfirst($r['status']), nf($r['quota']), nf($r['sold'])], $rows),
            'foot'  => [count($rows) . ' acara', '', '', '', '', nf(array_sum(array_column($rows, 'quota'))), nf(array_sum(array_column($rows, 'sold')))],
        ];
    }

    private function sales(string $scope, array $range): array
    {
        $rows = $this->db->query(
            "SELECT e.event_name, SUM(t.quota) quota, SUM(t.sold_qty) sold, SUM(t.reserved_qty) reserved,
                    (SELECT COALESCE(SUM(bi.quantity),0) FROM booking_items bi JOIN bookings b ON b.id = bi.booking_id
                      WHERE b.event_id = e.id AND b.status = 'paid' AND b.paid_at BETWEEN ? AND ?) sold_period
             FROM events e JOIN ticket_categories t ON t.event_id = e.id AND t.deleted_at IS NULL
             WHERE e.deleted_at IS NULL {$scope}
             GROUP BY e.id ORDER BY sold DESC",
            $range,
        )->getResultArray();

        $out = [];
        foreach ($rows as $r) {
            $avail = max(0, $r['quota'] - $r['sold'] - $r['reserved']);
            $out[] = [$r['event_name'], nf($r['sold_period']), nf($r['sold']), nf($r['reserved']), nf($avail), $r['quota'] > 0 ? round($r['sold'] / $r['quota'] * 100) . '%' : '—'];
        }

        return [
            'cols'  => ['Acara', 'Terjual (periode)', 'Terjual (total)', 'Direservasi', 'Tersedia', 'Okupansi'],
            'align' => ['l', 'r', 'r', 'r', 'r', 'r'],
            'rows'  => $out,
            'foot'  => ['Total', nf(array_sum(array_column($rows, 'sold_period'))), nf(array_sum(array_column($rows, 'sold'))), nf(array_sum(array_column($rows, 'reserved'))), '', '—'],
        ];
    }

    private function payments(string $scope, array $range): array
    {
        $rows = $this->db->query(
            "SELECT p.*, b.booking_code, e.event_name FROM payments p
             JOIN bookings b ON b.id = p.booking_id JOIN events e ON e.id = b.event_id
             WHERE p.created_at BETWEEN ? AND ? {$scope} ORDER BY p.created_at DESC",
            $range,
        )->getResultArray();

        $paid = array_sum(array_map(static fn ($r) => $r['payment_status'] === 'paid' ? (float) $r['amount'] : 0, $rows));

        return [
            'cols'  => ['Referensi', 'Booking', 'Acara', 'Metode', 'Waktu', 'Status', 'Jumlah'],
            'align' => ['l', 'l', 'l', 'l', 'l', 'l', 'r'],
            'rows'  => array_map(static fn ($r) => [$r['payment_reference'], $r['booking_code'], $r['event_name'], PaymentService::methodLabel($r), tgl($r['created_at'], 'dt'), ucfirst($r['payment_status']), rupiah($r['amount'])], $rows),
            'foot'  => [count($rows) . ' transaksi', '', '', '', '', 'Total Paid', rupiah($paid)],
        ];
    }

    private function revenue(string $scope, array $range): array
    {
        $rows = $this->db->query(
            "SELECT e.event_name,
                    COALESCE((SELECT SUM(bi.quantity) FROM booking_items bi WHERE bi.booking_id IN (SELECT b2.id FROM bookings b2 WHERE b2.event_id = e.id AND b2.status = 'paid' AND b2.paid_at BETWEEN ? AND ?)),0) tickets,
                    COALESCE(SUM(b.subtotal),0) subtotal, COALESCE(SUM(b.admin_fee),0) fee, COALESCE(SUM(b.discount),0) discount, COALESCE(SUM(b.total_amount),0) total
             FROM events e
             JOIN bookings b ON b.event_id = e.id AND b.status = 'paid' AND b.paid_at BETWEEN ? AND ?
             WHERE e.deleted_at IS NULL {$scope}
             GROUP BY e.id ORDER BY total DESC",
            [...$range, ...$range],
        )->getResultArray();

        return [
            'cols'  => ['Acara', 'Tiket terjual', 'Penjualan tiket', 'Biaya admin', 'Diskon', 'Pendapatan'],
            'align' => ['l', 'r', 'r', 'r', 'r', 'r'],
            'rows'  => array_map(static fn ($r) => [$r['event_name'], nf($r['tickets']), rupiah($r['subtotal']), rupiah($r['fee']), rupiah($r['discount']), rupiah($r['total'])], $rows),
            'foot'  => ['Total', nf(array_sum(array_column($rows, 'tickets'))), rupiah(array_sum(array_column($rows, 'subtotal'))), rupiah(array_sum(array_column($rows, 'fee'))), rupiah(array_sum(array_column($rows, 'discount'))), rupiah(array_sum(array_column($rows, 'total')))],
        ];
    }

    private function categories(string $scope, array $range): array
    {
        $rows = $this->db->query(
            "SELECT bi.ticket_name, e.event_name, bi.unit_price, SUM(bi.quantity) qty, SUM(bi.subtotal) subtotal
             FROM booking_items bi JOIN bookings b ON b.id = bi.booking_id JOIN events e ON e.id = b.event_id
             WHERE b.status = 'paid' AND b.paid_at BETWEEN ? AND ? {$scope}
             GROUP BY bi.ticket_category_id, bi.ticket_name, e.event_name, bi.unit_price ORDER BY e.event_name, bi.unit_price DESC",
            $range,
        )->getResultArray();

        return [
            'cols'  => ['Kategori tiket', 'Acara', 'Harga', 'Terjual', 'Subtotal'],
            'align' => ['l', 'l', 'r', 'r', 'r'],
            'rows'  => array_map(static fn ($r) => [$r['ticket_name'], $r['event_name'], rupiah($r['unit_price']), nf($r['qty']), rupiah($r['subtotal'])], $rows),
            'foot'  => ['Total', '', '', nf(array_sum(array_column($rows, 'qty'))), rupiah(array_sum(array_column($rows, 'subtotal')))],
        ];
    }

    private function attendees(string $scope, array $range): array
    {
        $rows = $this->db->query(
            "SELECT et.attendee_name, et.attendee_email, et.ticket_code, bi.ticket_name, et.status, e.event_name, et.used_at
             FROM e_tickets et JOIN booking_items bi ON bi.id = et.booking_item_id
             JOIN bookings b ON b.id = bi.booking_id JOIN events e ON e.id = b.event_id
             WHERE et.issued_at BETWEEN ? AND ? {$scope} ORDER BY e.event_name, et.attendee_name",
            $range,
        )->getResultArray();

        return [
            'cols'  => ['Nama peserta', 'Email', 'Kode tiket', 'Acara', 'Kategori', 'Status tiket'],
            'align' => ['l', 'l', 'l', 'l', 'l', 'l'],
            'rows'  => array_map(static fn ($r) => [$r['attendee_name'], (string) $r['attendee_email'], $r['ticket_code'], $r['event_name'], $r['ticket_name'], ucfirst($r['status'])], $rows),
            'foot'  => [count($rows) . ' peserta', '', '', '', '', ''],
        ];
    }

    private function attendance(string $scope): array
    {
        $rows = $this->db->query(
            "SELECT e.event_name, e.event_date,
                    SUM(CASE WHEN et.status IN ('valid','used') THEN 1 ELSE 0 END) valid_total,
                    SUM(CASE WHEN et.status = 'used' THEN 1 ELSE 0 END) checked
             FROM events e JOIN bookings b ON b.event_id = e.id AND b.status = 'paid'
             JOIN booking_items bi ON bi.booking_id = b.id JOIN e_tickets et ON et.booking_item_id = bi.id
             WHERE e.deleted_at IS NULL {$scope}
             GROUP BY e.id ORDER BY e.event_date DESC",
        )->getResultArray();

        $tv = array_sum(array_column($rows, 'valid_total'));
        $tc = array_sum(array_column($rows, 'checked'));

        return [
            'cols'  => ['Acara', 'Tanggal', 'Tiket terbit', 'Check-in', 'Belum hadir', 'Kehadiran'],
            'align' => ['l', 'l', 'r', 'r', 'r', 'r'],
            'rows'  => array_map(static fn ($r) => [$r['event_name'], tgl($r['event_date']), nf($r['valid_total']), nf($r['checked']), nf($r['valid_total'] - $r['checked']), $r['valid_total'] > 0 ? round($r['checked'] / $r['valid_total'] * 100) . '%' : '—'], $rows),
            'foot'  => ['Total', '', nf($tv), nf($tc), nf($tv - $tc), $tv > 0 ? round($tc / $tv * 100) . '%' : '—'],
        ];
    }
}
