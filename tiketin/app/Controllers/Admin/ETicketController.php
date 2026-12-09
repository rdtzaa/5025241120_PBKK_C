<?php

namespace App\Controllers\Admin;

use App\Models\ETicketModel;

/** FR-050..FR-052: data e-ticket & peserta (admin: E-ticket, organizer: Peserta). */
class ETicketController extends AdminController
{
    public function index()
    {
        $status = (string) $this->request->getGet('status');
        $q      = trim((string) $this->request->getGet('q'));
        $event  = (int) $this->request->getGet('event');
        $nav    = user_role() === 'organizer' || str_contains(uri_string(), 'attendees') ? 'attendees' : 'etickets';

        $build = function () use ($q, $event) {
            $m = model(ETicketModel::class, false)->withDetails()
                ->select('bookings.buyer_name, (SELECT ci.checkin_time FROM check_ins ci WHERE ci.e_ticket_id = e_tickets.id AND ci.status = \'success\' ORDER BY ci.id DESC LIMIT 1) AS checkin_time');
            if ($org = $this->organizerScope()) {
                $m->where('events.organizer_id', $org);
            }
            if ($event) {
                $m->where('events.id', $event);
            }
            if ($q !== '') {
                $m->groupStart()->like('e_tickets.ticket_code', $q)->orLike('e_tickets.attendee_name', $q)->orLike('e_tickets.attendee_email', $q)->orLike('bookings.booking_code', $q)->groupEnd();
            }

            return $m;
        };
        $counts = ['' => $build()->countAllResults()];
        foreach (['valid', 'used', 'cancelled'] as $s) {
            $counts[$s] = $build()->where('e_tickets.status', $s)->countAllResults();
        }
        $m = $build();
        if (isset($counts[$status]) && $status !== '') {
            $m->where('e_tickets.status', $status);
        }
        $rows = $m->orderBy('e_tickets.id', 'DESC')->paginate(20);

        return view('admin/etickets/index', [
            'title'  => $nav === 'attendees' ? 'Peserta' : 'E-ticket',
            'nav'    => $nav,
            'rows'   => $rows,
            'pager'  => $m->pager,
            'counts' => $counts,
            'status' => $status,
            'q'      => $q,
            'event'  => $event,
            'events' => $this->eventOptions(),
        ]);
    }
}
