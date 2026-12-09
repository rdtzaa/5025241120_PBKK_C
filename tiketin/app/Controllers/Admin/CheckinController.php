<?php

namespace App\Controllers\Admin;

use App\Models\CheckInModel;
use App\Services\CheckinService;

/** FR-060: rekap kehadiran & riwayat check-in per acara. */
class CheckinController extends AdminController
{
    public function index()
    {
        $events = $this->scopedEvents()->select('events.id, events.event_name, events.event_date, events.start_time, events.city')
            ->where('events.status', 'published')->orderBy('ABS(DATEDIFF(events.event_date, CURDATE()))', '', false)->findAll();
        $eventId = (int) ($this->request->getGet('event') ?: ($events[0]['id'] ?? 0));
        $event   = $eventId ? $this->managedEvent($eventId) : null;
        $result  = (string) $this->request->getGet('result');

        $att = $byCat = $logs = [];
        $stats = ['success' => 0, 'rejected' => 0];
        $pager = null;
        if ($event) {
            $att   = service('checkin')->attendance($eventId);
            $byCat = db_connect()->query(
                "SELECT bi.ticket_name name, SUM(CASE WHEN et.status IN ('valid','used') THEN 1 ELSE 0 END) total, SUM(CASE WHEN et.status = 'used' THEN 1 ELSE 0 END) inn
                 FROM e_tickets et JOIN booking_items bi ON bi.id = et.booking_item_id JOIN bookings b ON b.id = bi.booking_id
                 WHERE b.event_id = ? AND b.status = 'paid' GROUP BY bi.ticket_name ORDER BY total DESC",
                [$eventId],
            )->getResultArray();
            foreach (db_connect()->query('SELECT status, COUNT(*) n FROM check_ins WHERE event_id = ? GROUP BY status', [$eventId])->getResultArray() as $r) {
                $stats[$r['status']] = (int) $r['n'];
            }
            $m = model(CheckInModel::class, false)
                ->select('check_ins.*, e_tickets.ticket_code, e_tickets.attendee_name, booking_items.ticket_name, users.name AS officer_name')
                ->join('e_tickets', 'e_tickets.id = check_ins.e_ticket_id', 'left')
                ->join('booking_items', 'booking_items.id = e_tickets.booking_item_id', 'left')
                ->join('users', 'users.id = check_ins.officer_id')
                ->where('check_ins.event_id', $eventId);
            if (in_array($result, ['success', 'rejected'], true)) {
                $m->where('check_ins.status', $result);
            }
            $logs  = $m->orderBy('check_ins.checkin_time', 'DESC')->paginate(15);
            $pager = $m->pager;
        }

        return view('admin/checkins/index', [
            'title'   => 'Check-in',
            'nav'     => 'checkin',
            'events'  => $events,
            'event'   => $event,
            'att'     => $att,
            'byCat'   => $byCat,
            'stats'   => $stats,
            'logs'    => $logs,
            'pager'   => $pager,
            'result'  => $result,
            'reasons' => CheckinService::REASONS,
        ]);
    }
}
