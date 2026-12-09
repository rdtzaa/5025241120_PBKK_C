<?php

namespace App\Controllers;

use App\Models\BookingModel;
use App\Models\ETicketModel;

/** FR-045..FR-051: e-ticket di akun pelanggan, unduh PDF, kirim email. */
class ETicketController extends BaseController
{
    public function index()
    {
        service('booking')->expireOverdue();
        $tab    = $this->request->getGet('tab') === 'history' ? 'history' : 'active';
        $filter = (string) ($this->request->getGet('status') ?: 'all');

        $tickets = model(ETicketModel::class)->withDetails()
            ->where('bookings.user_id', user_id())
            ->where('bookings.status', 'paid')
            ->where('events.event_date >=', date('Y-m-d', strtotime('-7 days')))
            ->orderBy('events.event_date', 'ASC')->orderBy('e_tickets.ticket_code', 'ASC')
            ->findAll();

        $bq = model(BookingModel::class)->withEvent()->where('bookings.user_id', user_id());
        if (in_array($filter, ['pending', 'paid', 'expired', 'cancelled', 'refunded'], true)) {
            $bq->where('bookings.status', $filter);
        }
        $bookings = $bq->orderBy('bookings.booking_date', 'DESC')->findAll(100);

        // Ringkasan item per booking + pembayaran terakhir (untuk tombol "Bayar sekarang").
        $ids = array_column($bookings, 'id');
        $itemsBy = $payBy = [];
        if ($ids) {
            foreach (db_connect()->table('booking_items')->select('booking_id, ticket_name, quantity')->whereIn('booking_id', $ids)->get()->getResultArray() as $r) {
                $itemsBy[$r['booking_id']][] = $r['ticket_name'] . ' × ' . $r['quantity'];
            }
            foreach (db_connect()->table('payments')->select('booking_id, payment_reference, payment_status')->whereIn('booking_id', $ids)->orderBy('id')->get()->getResultArray() as $r) {
                $payBy[$r['booking_id']] = $r;
            }
        }

        return view('customer/tickets', [
            'title'    => 'Tiket saya',
            'active'   => 'tickets',
            'surface'  => true,
            'tab'      => $tab,
            'filter'   => $filter,
            'tickets'  => $tickets,
            'bookings' => $bookings,
            'itemsBy'  => $itemsBy,
            'payBy'    => $payBy,
        ]);
    }

    public function show(string $code)
    {
        $ticket = $this->owned($code);
        $siblings = model(ETicketModel::class)->withDetails()
            ->where('booking_items.booking_id', $ticket['booking_id'])
            ->orderBy('e_tickets.ticket_code')->findAll();

        return view('customer/eticket', [
            'title'    => 'E-ticket ' . $ticket['ticket_code'],
            'active'   => 'tickets',
            'surface'  => true,
            'ticket'   => $ticket,
            'siblings' => $siblings,
            'qr'       => service('qrcode')->svg($ticket['qr_token'], $ticket['status'] !== 'valid'),
            'mailReady' => service('mailer')->configured(),
        ]);
    }

    public function pdf(string $code)
    {
        $ticket = $this->owned($code);
        service('activity')->log('Mengunduh e-ticket', $ticket['ticket_code'] . ' · PDF');

        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'attachment; filename="E-Ticket-' . $ticket['ticket_code'] . '.pdf"')
            ->setBody($this->renderPdf($ticket));
    }

    public function resend(string $code)
    {
        $ticket = $this->owned($code);
        $to     = $ticket['attendee_email'] ?: current_user()['email'];
        $ok     = service('mailer')->send(
            $to,
            'E-ticket ' . $ticket['event_name'] . ' · ' . $ticket['ticket_code'],
            view('emails/eticket', ['ticket' => $ticket]),
            [['content' => $this->renderPdf($ticket), 'name' => 'E-Ticket-' . $ticket['ticket_code'] . '.pdf', 'mime' => 'application/pdf']],
        );

        if ($ok) {
            service('activity')->log('Kirim ulang e-ticket', $ticket['ticket_code'] . ' → ' . $to);

            return redirect()->back()->with('success', 'E-ticket terkirim ke ' . $to . '.');
        }

        return redirect()->back()->with('warning', 'Email belum bisa dikirim karena layanan email (SMTP) belum dikonfigurasi. Unduh PDF sebagai gantinya.');
    }

    /** File .ics untuk "Tambah ke kalender". */
    public function calendar(string $code)
    {
        $t     = $this->owned($code);
        $fmt   = static fn (string $d, string $time) => gmdate('Ymd\THis\Z', strtotime($d . ' ' . $time));
        $clean = static fn (string $s) => preg_replace('/([,;\\\\])/', '\\\\$1', str_replace(["\r", "\n"], ' ', $s));
        $ics   = implode("\r\n", [
            'BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//TIKETIN//E-Ticket//ID', 'BEGIN:VEVENT',
            'UID:' . $t['ticket_code'] . '@tiketin',
            'DTSTAMP:' . gmdate('Ymd\THis\Z'),
            'DTSTART:' . $fmt($t['event_date'], $t['start_time']),
            'DTEND:' . $fmt($t['event_date'], $t['end_time']),
            'SUMMARY:' . $clean($t['event_name']),
            'LOCATION:' . $clean($t['venue'] . ', ' . $t['city']),
            'DESCRIPTION:' . $clean('Tiket ' . $t['ticket_code'] . ' (' . $t['ticket_name'] . ') atas nama ' . $t['attendee_name']),
            'END:VEVENT', 'END:VCALENDAR', '',
        ]);

        return $this->response->setHeader('Content-Type', 'text/calendar; charset=utf-8')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $t['ticket_code'] . '.ics"')
            ->setBody($ics);
    }

    private function renderPdf(array $ticket): string
    {
        return service('pdf')->render(view('pdf/eticket', [
            'ticket' => $ticket,
            'qr'     => service('qrcode')->pngDataUri($ticket['qr_token']),
        ]));
    }

    private function owned(string $code): array
    {
        $ticket = model(ETicketModel::class)->withDetails()
            ->where('e_tickets.ticket_code', strtoupper($code))
            ->where('bookings.user_id', user_id())
            ->first();
        if (! $ticket) {
            $this->notFound('E-ticket tidak ditemukan.');
        }

        return $ticket;
    }
}
