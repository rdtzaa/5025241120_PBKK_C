<?php

namespace App\Controllers\Admin;

use App\Models\BookingModel;
use App\Models\CheckInModel;

/** Dashboard Admin (PRD 9.4) dan Dashboard Organizer. */
class DashboardController extends AdminController
{
    public function index()
    {
        service('booking')->expireOverdue();

        return user_role() === 'organizer' ? $this->organizer() : $this->admin();
    }

    private function admin()
    {
        $db     = db_connect();
        $period = (string) ($this->request->getGet('period') ?: '14');
        [$from, $days, $label] = match ($period) {
            '30'    => [date('Y-m-d', strtotime('-29 days')), 30, '30 hari terakhir'],
            'month' => [date('Y-m-01'), (int) date('j'), 'Bulan ini'],
            default => [date('Y-m-d', strtotime('-13 days')), 14, '14 hari terakhir'],
        };
        $range = [$from . ' 00:00:00', date('Y-m-d') . ' 23:59:59'];

        $kpi = $db->query(
            "SELECT
               (SELECT COUNT(*) FROM events WHERE deleted_at IS NULL) total_events,
               (SELECT COUNT(*) FROM events WHERE deleted_at IS NULL AND status = 'published' AND event_date >= CURDATE()) live_events,
               (SELECT COALESCE(SUM(bi.quantity),0) FROM booking_items bi JOIN bookings b ON b.id = bi.booking_id WHERE b.status = 'paid' AND b.paid_at BETWEEN ? AND ?) sold,
               (SELECT COUNT(*) FROM bookings WHERE booking_date BETWEEN ? AND ?) tx,
               (SELECT COUNT(*) FROM bookings WHERE booking_date BETWEEN ? AND ? AND status IN ('paid','refunded')) tx_paid,
               (SELECT COALESCE(SUM(total_amount),0) FROM bookings WHERE status = 'paid' AND paid_at BETWEEN ? AND ?) revenue,
               (SELECT COUNT(*) FROM check_ins WHERE status = 'success' AND DATE(checkin_time) = CURDATE()) checkins_today,
               (SELECT COUNT(DISTINCT event_id) FROM check_ins WHERE status = 'success' AND DATE(checkin_time) = CURDATE()) checkin_events",
            [...$range, ...$range, ...$range, ...$range],
        )->getRowArray();

        // Tiket terjual per hari.
        $rows = $db->query(
            "SELECT DATE(b.paid_at) d, SUM(bi.quantity) q FROM bookings b JOIN booking_items bi ON bi.booking_id = b.id
             WHERE b.status = 'paid' AND b.paid_at BETWEEN ? AND ? GROUP BY DATE(b.paid_at)",
            $range,
        )->getResultArray();
        $map    = array_column($rows, 'q', 'd');
        $series = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $d        = date('Y-m-d', strtotime("-{$i} days"));
            $series[] = ['date' => $d, 'label' => tgl($d, 'dm'), 'v' => (int) ($map[$d] ?? 0)];
        }

        $cats = $db->query(
            "SELECT bi.ticket_name name, SUM(bi.quantity) v FROM booking_items bi JOIN bookings b ON b.id = bi.booking_id
             WHERE b.status = 'paid' AND b.paid_at BETWEEN ? AND ? GROUP BY bi.ticket_name ORDER BY v DESC LIMIT 5",
            $range,
        )->getResultArray();

        $today = $db->query(
            "SELECT SUM(CASE WHEN et.status IN ('valid','used') THEN 1 ELSE 0 END) total, SUM(CASE WHEN et.status = 'used' THEN 1 ELSE 0 END) inn,
                    COUNT(DISTINCT e.id) events
             FROM events e JOIN bookings b ON b.event_id = e.id AND b.status = 'paid'
             JOIN booking_items bi ON bi.booking_id = b.id JOIN e_tickets et ON et.booking_item_id = bi.id
             WHERE e.event_date = CURDATE()",
        )->getRowArray();

        $recent = model(BookingModel::class)->withEvent()->orderBy('bookings.id', 'DESC')->findAll(6);

        $popular = $db->query(
            "SELECT e.id, e.event_name, SUM(t.sold_qty) sold, SUM(t.quota) quota FROM events e
             JOIN ticket_categories t ON t.event_id = e.id AND t.deleted_at IS NULL
             WHERE e.deleted_at IS NULL AND e.status = 'published' AND e.event_date >= CURDATE()
             GROUP BY e.id ORDER BY sold DESC LIMIT 5",
        )->getResultArray();

        return view('admin/dashboard', [
            'title'   => 'Dashboard',
            'nav'     => 'dashboard',
            'period'  => $period,
            'label'   => $label,
            'from'    => $from,
            'kpi'     => $kpi,
            'series'  => $series,
            'cats'    => $cats,
            'today'   => $today,
            'recent'  => $recent,
            'popular' => $popular,
        ]);
    }

    private function organizer()
    {
        $db   = db_connect();
        $org  = user_id();
        $user = current_user();

        $events = $db->query(
            "SELECT e.*, c.color, c.icon, c.category_name,
                    COALESCE(SUM(t.quota),0) quota, COALESCE(SUM(t.sold_qty),0) sold, COALESCE(SUM(t.reserved_qty),0) reserved,
                    (SELECT COALESCE(SUM(b.total_amount),0) FROM bookings b WHERE b.event_id = e.id AND b.status = 'paid') revenue,
                    (SELECT COUNT(*) FROM e_tickets et JOIN booking_items bi ON bi.id = et.booking_item_id JOIN bookings b ON b.id = bi.booking_id WHERE b.event_id = e.id AND et.status = 'used') checked
             FROM events e JOIN event_categories c ON c.id = e.category_id
             LEFT JOIN ticket_categories t ON t.event_id = e.id AND t.deleted_at IS NULL
             WHERE e.deleted_at IS NULL AND e.organizer_id = ? AND e.status != 'archived' AND (e.event_date >= CURDATE() OR e.status = 'draft')
             GROUP BY e.id ORDER BY (e.event_date = CURDATE()) DESC, e.status = 'draft', e.event_date",
            [$org],
        )->getResultArray();

        $tot = ['events' => count($events), 'quota' => 0, 'sold' => 0, 'reserved' => 0, 'revenue' => 0, 'checked' => 0, 'live' => 0, 'draft' => 0];
        foreach ($events as $e) {
            $tot['quota'] += $e['quota'];
            $tot['sold'] += $e['sold'];
            $tot['reserved'] += $e['reserved'];
            $tot['revenue'] += $e['revenue'];
            $tot['checked'] += $e['checked'];
            $tot['live'] += $e['event_date'] === date('Y-m-d') && $e['status'] === 'published' ? 1 : 0;
            $tot['draft'] += $e['status'] === 'draft' ? 1 : 0;
        }

        // Statistik kehadiran untuk acara terdekat yang sudah punya peserta.
        $focus = null;
        foreach ($events as $e) {
            if ($e['status'] === 'published' && $e['sold'] > 0) {
                $focus = $e;
                break;
            }
        }
        $byCat = $recent = [];
        $att   = ['total' => 0, 'checked_in' => 0, 'pct' => 0];
        if ($focus) {
            $att   = service('checkin')->attendance((int) $focus['id']);
            $byCat = $db->query(
                "SELECT bi.ticket_name name, SUM(CASE WHEN et.status IN ('valid','used') THEN 1 ELSE 0 END) total, SUM(CASE WHEN et.status = 'used' THEN 1 ELSE 0 END) inn
                 FROM e_tickets et JOIN booking_items bi ON bi.id = et.booking_item_id JOIN bookings b ON b.id = bi.booking_id
                 WHERE b.event_id = ? AND b.status = 'paid' GROUP BY bi.ticket_name ORDER BY total DESC",
                [$focus['id']],
            )->getResultArray();
            $recent = model(CheckInModel::class)
                ->select('check_ins.checkin_time, e_tickets.attendee_name, booking_items.ticket_name')
                ->join('e_tickets', 'e_tickets.id = check_ins.e_ticket_id')
                ->join('booking_items', 'booking_items.id = e_tickets.booking_item_id')
                ->where('check_ins.event_id', $focus['id'])->where('check_ins.status', 'success')
                ->orderBy('check_ins.checkin_time', 'DESC')->findAll(5);
        }

        return view('admin/dashboard_organizer', [
            'title'  => 'Dashboard',
            'nav'    => 'dashboard',
            'user'   => $user,
            'events' => $events,
            'tot'    => $tot,
            'focus'  => $focus,
            'att'    => $att,
            'byCat'  => $byCat,
            'recent' => $recent,
        ]);
    }
}
