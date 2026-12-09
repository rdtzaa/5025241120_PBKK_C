<?php

namespace App\Controllers;

use App\Models\BookingModel;
use App\Models\CheckInModel;
use App\Models\ETicketModel;
use App\Models\EventModel;
use App\Models\EventOfficerModel;
use App\Services\CheckinService;

/**
 * Portal Ticket Officer (FR-053..FR-060): pilih acara, pindai QR, hasil validasi, riwayat.
 * Petugas hanya dapat memvalidasi acara yang ditugaskan; admin semua acara; organizer acaranya sendiri.
 */
class ValidationController extends BaseController
{
    public function index()
    {
        $events = $this->accessibleEvents();
        $today  = $upcoming = $past = [];
        foreach ($events as $e) {
            $e['att'] = service('checkin')->attendance((int) $e['id']);
            if ($e['event_date'] === date('Y-m-d')) {
                $today[] = $e;
            } elseif ($e['event_date'] > date('Y-m-d')) {
                $upcoming[] = $e;
            } else {
                $past[] = $e;
            }
        }

        return view('officer/events', [
            'title'    => 'Pilih acara',
            'user'     => current_user(),
            'today'    => $today,
            'upcoming' => array_slice($upcoming, 0, 10),
            'past'     => array_slice(array_reverse($past), 0, 3),
            'tab'      => 'events',
        ]);
    }

    public function scan(int $eventId)
    {
        $event = $this->event($eventId);
        if (! $this->isOpen($event)) {
            return redirect()->to(site_url('officer'))->with('warning', 'Check-in untuk "' . $event['event_name'] . '" baru dibuka pada hari acara (' . tgl($event['event_date'], 'day') . ').');
        }
        session()->set('officer_event', $eventId);

        return view('officer/scan', [
            'title'      => 'Pindai QR',
            'event'      => $event,
            'att'        => service('checkin')->attendance($eventId),
            'gate'       => $this->gate($eventId),
            'user'       => current_user(),
            'dark'       => true,
            'tab'        => 'scan',
            'navEventId' => $eventId,
        ]);
    }

    public function validateTicket()
    {
        $eventId = (int) $this->request->getPost('event_id');
        $event   = $this->event($eventId);
        if (! $this->isOpen($event)) {
            return redirect()->to(site_url('officer'))->with('error', 'Check-in untuk acara ini belum dibuka.');
        }
        $code = trim((string) $this->request->getPost('code'));
        if ($code === '') {
            return redirect()->to(site_url('officer/scan/' . $eventId))->with('error', 'Masukkan kode tiket atau pindai QR Code.');
        }
        // QR berisi token acak; kode manual berformat ET-XXXXX-NN. Batasi panjang input.
        $id = service('checkin')->validate($eventId, user_id(), mb_substr($code, 0, 100));

        return redirect()->to(site_url('officer/result/' . $id));
    }

    public function result(int $id)
    {
        $ci = model(CheckInModel::class)->find($id);
        if (! $ci || ((int) $ci['officer_id'] !== user_id() && user_role() === 'officer')) {
            $this->notFound('Hasil pindaian tidak ditemukan.');
        }
        $event  = $this->event((int) $ci['event_id']);
        $ticket = $ci['e_ticket_id'] ? model(ETicketModel::class)->withDetails()->where('e_tickets.id', $ci['e_ticket_id'])->first() : null;
        $data   = [
            'title'      => $ci['status'] === 'success' ? 'Tiket valid' : 'Tiket ditolak',
            'ci'         => $ci,
            'event'      => $event,
            'ticket'     => $ticket,
            'gate'       => $this->gate((int) $event['id']),
            'user'       => current_user(),
            'noNav'      => true,
            'navEventId' => $event['id'],
        ];

        if ($ci['status'] === 'success') {
            return view('officer/valid', $data);
        }

        $data['reason'] = $ci['reason'];
        $data['facts']  = $this->rejectFacts($ci, $ticket);

        return view('officer/rejected', $data);
    }

    public function history(int $eventId)
    {
        $event  = $this->event($eventId);
        $filter = (string) $this->request->getGet('f');
        $q      = trim((string) $this->request->getGet('q'));
        $mine   = user_role() === 'officer';

        $base = function () use ($eventId, $mine) {
            $m = model(CheckInModel::class, false)
                ->select('check_ins.*, e_tickets.ticket_code, e_tickets.attendee_name, booking_items.ticket_name, users.name AS officer_name')
                ->join('e_tickets', 'e_tickets.id = check_ins.e_ticket_id', 'left')
                ->join('booking_items', 'booking_items.id = e_tickets.booking_item_id', 'left')
                ->join('users', 'users.id = check_ins.officer_id')
                ->where('check_ins.event_id', $eventId);
            if ($mine) {
                $m->where('check_ins.officer_id', user_id());
            }

            return $m;
        };
        $sums = [
            'all'      => $base()->countAllResults(),
            'success'  => $base()->where('check_ins.status', 'success')->countAllResults(),
            'rejected' => $base()->where('check_ins.status', 'rejected')->countAllResults(),
        ];
        $m = $base();
        if (in_array($filter, ['success', 'rejected'], true)) {
            $m->where('check_ins.status', $filter);
        }
        if ($q !== '') {
            $m->groupStart()->like('e_tickets.attendee_name', $q)->orLike('e_tickets.ticket_code', $q)->orLike('check_ins.scanned_code', $q)->groupEnd();
        }

        return view('officer/history', [
            'title'      => 'Riwayat check-in',
            'event'      => $event,
            'gate'       => $this->gate($eventId),
            'rows'       => $m->orderBy('check_ins.checkin_time', 'DESC')->findAll(100),
            'sums'       => $sums,
            'filter'     => $filter,
            'q'          => $q,
            'mine'       => $mine,
            'reasons'    => CheckinService::REASONS,
            'tab'        => 'history',
            'navEventId' => $eventId,
        ]);
    }

    // ------------------------------------------------------------------

    private function accessibleEvents(): array
    {
        $m = model(EventModel::class)
            ->select('events.*, event_categories.color, event_categories.icon, event_categories.category_name')
            ->join('event_categories', 'event_categories.id = events.category_id')
            ->where('events.status', 'published')
            ->where('events.event_date >=', date('Y-m-d', strtotime('-7 days')))
            ->orderBy('events.event_date')->orderBy('events.start_time');
        if (user_role() === 'officer') {
            $m->select('event_officers.gate')->join('event_officers', 'event_officers.event_id = events.id')->where('event_officers.officer_id', user_id());
        } elseif (user_role() === 'organizer') {
            $m->where('events.organizer_id', user_id());
        }

        return $m->findAll();
    }

    private function event(int $id): array
    {
        $event = model(EventModel::class)->withDetails()->where('events.id', $id)->first();
        if (! $event || $event['status'] !== 'published') {
            $this->notFound('Acara tidak ditemukan.');
        }
        $ok = match (user_role()) {
            'admin'     => true,
            'organizer' => (int) $event['organizer_id'] === user_id(),
            default     => model(EventOfficerModel::class)->where('event_id', $id)->where('officer_id', user_id())->countAllResults() > 0,
        };
        if (! $ok) {
            $this->notFound('Anda tidak ditugaskan pada acara ini.');
        }

        return $event;
    }

    /** Check-in dibuka pada hari acara. */
    private function isOpen(array $event): bool
    {
        return $event['event_date'] === date('Y-m-d');
    }

    private function gate(int $eventId): ?string
    {
        $row = model(EventOfficerModel::class)->where('event_id', $eventId)->where('officer_id', user_id())->first();

        return $row['gate'] ?? null;
    }

    /** Rincian alasan penolakan (desain Officer-Rejected). */
    private function rejectFacts(array $ci, ?array $ticket): array
    {
        $time = tgl($ci['checkin_time'], 'time') . ' WIB';

        switch ($ci['reason']) {
            case 'used':
                $first = model(CheckInModel::class)->select('check_ins.checkin_time, users.name AS officer_name, event_officers.gate')
                    ->join('users', 'users.id = check_ins.officer_id')
                    ->join('event_officers', 'event_officers.event_id = check_ins.event_id AND event_officers.officer_id = check_ins.officer_id', 'left')
                    ->where('check_ins.e_ticket_id', $ci['e_ticket_id'])->where('check_ins.status', 'success')
                    ->orderBy('check_ins.id')->first();

                return [
                    ['Kode tiket', $ticket['ticket_code'], true],
                    ['Peserta', $ticket['attendee_name'] . ' · ' . $ticket['ticket_name'], false],
                    ['Check-in pertama', $first ? tgl($first['checkin_time'], 'time') . ' WIB' : ($ticket['used_at'] ? tgl($ticket['used_at'], 'time') . ' WIB' : '—'), false],
                    ['Dicatat oleh', $first ? $first['officer_name'] . ($first['gate'] ? ' · ' . $first['gate'] : '') : '—', false],
                ];

            case 'unpaid':
                $b = model(BookingModel::class)->find($ticket['booking_id']);
                $p = service('booking')->latestPayment((int) $ticket['booking_id']);

                return [
                    ['Kode booking', $ticket['booking_code'], true],
                    ['Status booking', status_meta('booking', $b['status'])['label'], false],
                    ['Status bayar', $p ? status_meta('payment', $p['payment_status'])['label'] : '—', false],
                ];

            case 'wrongevent':
                return [
                    ['Kode tiket', $ticket['ticket_code'], true],
                    ['Acara di tiket', $ticket['event_name'], false],
                    ['Tanggal', tgl($ticket['event_date'], 'day'), false],
                ];

            case 'cancelled':
                return [
                    ['Kode tiket', $ticket['ticket_code'], true],
                    ['Peserta', $ticket['attendee_name'] . ' · ' . $ticket['ticket_name'], false],
                    ['Status booking', status_meta('booking', $ticket['booking_status'])['label'], false],
                ];

            default:
                return [
                    ['Kode terbaca', mb_strimwidth($ci['scanned_code'], 0, 40, '…'), true],
                    ['Waktu pindai', $time, false],
                ];
        }
    }
}
