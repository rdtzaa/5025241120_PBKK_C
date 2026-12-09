<?php

namespace App\Controllers\Admin;

use App\Models\BookingItemModel;
use App\Models\BookingModel;
use App\Models\ETicketModel;
use App\Models\PaymentLogModel;
use App\Models\PaymentModel;
use App\Services\BookingException;
use App\Services\PaymentService;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/** FR-042..FR-049: data pemesanan & pembayaran, verifikasi manual, refund (A5). */
class TransactionController extends AdminController
{
    private const BOOKING_STATUSES = ['pending', 'paid', 'expired', 'cancelled', 'refunded'];
    private const PAYMENT_STATUSES = ['pending', 'paid', 'failed', 'expired', 'refunded'];

    public function bookings()
    {
        return $this->listing('bookings');
    }

    public function payments()
    {
        return $this->listing('payments');
    }

    private function listing(string $tab)
    {
        service('booking')->expireOverdue();
        $status = (string) $this->request->getGet('status');
        $q      = trim((string) $this->request->getGet('q'));
        $event  = (int) $this->request->getGet('event');
        $valid  = $tab === 'bookings' ? self::BOOKING_STATUSES : self::PAYMENT_STATUSES;
        $col    = $tab === 'bookings' ? 'bookings.status' : 'payments.payment_status';

        $builder = fn () => $this->baseQuery($tab, $q, $event);
        $counts  = ['' => $builder()->countAllResults()];
        foreach ($valid as $s) {
            $counts[$s] = $builder()->where($col, $s)->countAllResults();
        }

        $model = $builder();
        if (in_array($status, $valid, true)) {
            $model->where($col, $status);
        }
        $rows = $model->orderBy($tab === 'bookings' ? 'bookings.id' : 'payments.id', 'DESC')->paginate(15);

        $detail = null;
        if ($open = $this->request->getGet('open')) {
            $detail = $this->detail((string) $open);
        }

        return view('admin/transactions/index', [
            'title'    => $tab === 'bookings' ? 'Pemesanan' : 'Pembayaran',
            'nav'      => $tab,
            'tab'      => $tab,
            'rows'     => $rows,
            'pager'    => $model->pager,
            'counts'   => $counts,
            'statuses' => $valid,
            'status'   => $status,
            'q'        => $q,
            'event'    => $event,
            'events'   => $this->eventOptions(),
            'detail'   => $detail,
        ]);
    }

    /** Builder dasar sesuai tab, dengan cakupan organizer & pencarian. */
    private function baseQuery(string $tab, string $q, int $event)
    {
        if ($tab === 'bookings') {
            $m = model(BookingModel::class, false)->withEvent()
                ->select('(SELECT SUM(bi.quantity) FROM booking_items bi WHERE bi.booking_id = bookings.id) AS qty')
                ->select('(SELECT p.payment_method FROM payments p WHERE p.booking_id = bookings.id ORDER BY p.id DESC LIMIT 1) AS payment_method');
        } else {
            $m = model(PaymentModel::class, false)
                ->select('payments.*, bookings.booking_code, bookings.buyer_name, bookings.status AS booking_status, events.event_name, events.organizer_id, users.name AS customer_name, users.email AS customer_email')
                ->join('bookings', 'bookings.id = payments.booking_id')
                ->join('events', 'events.id = bookings.event_id')
                ->join('users', 'users.id = bookings.user_id');
        }
        if ($org = $this->organizerScope()) {
            $m->where('events.organizer_id', $org);
        }
        if ($event) {
            $m->where('bookings.event_id', $event);
        }
        if ($q !== '') {
            $m->groupStart()->like('bookings.booking_code', $q)->orLike('bookings.buyer_name', $q)->orLike('bookings.buyer_email', $q)->orLike('users.name', $q);
            if ($tab === 'payments') {
                $m->orLike('payments.payment_reference', $q);
            }
            $m->groupEnd();
        }

        return $m;
    }

    private function detail(string $code): ?array
    {
        $booking = model(BookingModel::class)->withEvent()->where('bookings.booking_code', $code)->first();
        if (! $booking || ! $this->canManageEvent(['organizer_id' => $booking['organizer_id']])) {
            return null;
        }
        $payments = model(PaymentModel::class)->where('booking_id', $booking['id'])->orderBy('id', 'DESC')->findAll();
        $logs     = $payments ? model(PaymentLogModel::class)->whereIn('payment_id', array_column($payments, 'id'))->orderBy('id', 'DESC')->findAll(20) : [];
        $tickets  = model(ETicketModel::class)->withDetails()->where('bookings.id', $booking['id'])->findAll();

        return [
            'booking'  => $booking,
            'items'    => model(BookingItemModel::class)->where('booking_id', $booking['id'])->findAll(),
            'payments' => $payments,
            'payment'  => $payments[0] ?? null,
            'logs'     => $logs,
            'tickets'  => $tickets,
        ];
    }

    private function scopedBooking(int $id): array
    {
        $b = model(BookingModel::class)->withEvent()->where('bookings.id', $id)->first();
        if (! $b || ! $this->canManageEvent(['organizer_id' => $b['organizer_id']])) {
            $this->notFound('Booking tidak ditemukan.');
        }

        return $b;
    }

    /** Verifikasi manual transfer bank — hanya Super Admin (FR-046). */
    public function verify(int $paymentId)
    {
        if (user_role() !== 'admin') {
            return redirect()->back()->with('error', 'Verifikasi manual hanya dapat dilakukan Super Admin.');
        }
        $payment = model(PaymentModel::class)->find($paymentId);
        if (! $payment) {
            $this->notFound();
        }
        $booking = $this->scopedBooking((int) $payment['booking_id']);

        try {
            $msg = service('payment')->verifyManual($payment, user_id());
        } catch (BookingException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->to(site_url('admin/payments?open=' . $booking['booking_code']))->with('success', 'Pembayaran ' . $payment['payment_reference'] . ' diverifikasi. ' . $msg);
    }

    public function refund(int $id)
    {
        if (user_role() !== 'admin') {
            return redirect()->back()->with('error', 'Refund hanya dapat diproses Super Admin.');
        }
        $booking = $this->scopedBooking($id);

        try {
            service('booking')->refund($booking);
        } catch (BookingException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->to(site_url('admin/bookings?open=' . $booking['booking_code']))->with('success', 'Booking ' . $booking['booking_code'] . ' direfund. E-ticket dibatalkan dan stok dikembalikan.');
    }

    public function resend(int $id)
    {
        $booking = $this->scopedBooking($id);
        $tickets = model(ETicketModel::class)->withDetails()->where('bookings.id', $id)->where('e_tickets.status', 'valid')->findAll();
        if (! $tickets) {
            return redirect()->back()->with('error', 'Tidak ada e-ticket valid pada booking ini.');
        }
        $attachments = [];
        foreach ($tickets as $t) {
            $attachments[] = [
                'content' => service('pdf')->render(view('pdf/eticket', ['ticket' => $t, 'qr' => service('qrcode')->pngDataUri($t['qr_token'])])),
                'name'    => 'E-Ticket-' . $t['ticket_code'] . '.pdf',
                'mime'    => 'application/pdf',
            ];
        }
        $ok = service('mailer')->send($booking['buyer_email'], 'E-ticket ' . $booking['event_name'] . ' · ' . $booking['booking_code'], view('emails/eticket', ['ticket' => $tickets[0], 'count' => count($tickets)]), $attachments);
        if (! $ok) {
            return redirect()->back()->with('warning', 'Email belum dapat dikirim: SMTP belum dikonfigurasi di file .env.');
        }
        service('activity')->log('Kirim ulang e-ticket', $booking['booking_code'] . ' → ' . $booking['buyer_email']);

        return redirect()->back()->with('success', count($tickets) . ' e-ticket dikirim ulang ke ' . $booking['buyer_email'] . '.');
    }

    /** Bukti transfer disimpan di luar web root; ditayangkan lewat controller dengan otorisasi. */
    public function proof(int $paymentId)
    {
        $payment = model(PaymentModel::class)->find($paymentId);
        if (! $payment || ! $payment['proof_file']) {
            $this->notFound('Bukti pembayaran tidak ditemukan.');
        }
        $this->scopedBooking((int) $payment['booking_id']);
        $path = WRITEPATH . 'uploads/proofs/' . basename($payment['proof_file']);
        if (! is_file($path)) {
            $this->notFound('File bukti tidak ditemukan.');
        }

        return $this->response->setHeader('Content-Type', mime_content_type($path) ?: 'application/octet-stream')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setHeader('Content-Disposition', 'inline; filename="' . basename($path) . '"')
            ->setBody(file_get_contents($path));
    }

    /** Ekspor Excel sesuai tab & filter aktif (FR-049). */
    public function export()
    {
        $tab    = $this->request->getGet('tab') === 'payments' ? 'payments' : 'bookings';
        $status = (string) $this->request->getGet('status');
        $m      = $this->baseQuery($tab, trim((string) $this->request->getGet('q')), (int) $this->request->getGet('event'));
        $valid  = $tab === 'bookings' ? self::BOOKING_STATUSES : self::PAYMENT_STATUSES;
        if (in_array($status, $valid, true)) {
            $m->where($tab === 'bookings' ? 'bookings.status' : 'payments.payment_status', $status);
        }
        $rows = $m->orderBy($tab . '.id', 'DESC')->findAll(5000);

        if ($tab === 'bookings') {
            $head = ['Kode booking', 'Tanggal', 'Pelanggan', 'Email', 'Acara', 'Jumlah tiket', 'Subtotal', 'Biaya admin', 'Diskon', 'Total', 'Status', 'Dibayar'];
            $data = array_map(static fn ($r) => [$r['booking_code'], $r['booking_date'], $r['buyer_name'], $r['buyer_email'], $r['event_name'], (int) $r['qty'], (float) $r['subtotal'], (float) $r['admin_fee'], (float) $r['discount'], (float) $r['total_amount'], status_meta('booking', $r['status'])['label'], $r['paid_at']], $rows);
        } else {
            $head = ['Referensi', 'Kode booking', 'Pelanggan', 'Acara', 'Metode', 'Nominal', 'Status', 'Dibuat', 'Dibayar'];
            $data = array_map(static fn ($r) => [$r['payment_reference'], $r['booking_code'], $r['buyer_name'], $r['event_name'], PaymentService::methodLabel($r), (float) $r['amount'], status_meta('payment', $r['payment_status'])['label'], $r['created_at'], $r['paid_at']], $rows);
        }

        $book  = new Spreadsheet();
        $sheet = $book->getActiveSheet();
        $sheet->setTitle($tab === 'bookings' ? 'Pemesanan' : 'Pembayaran');
        $sheet->fromArray($head, null, 'A1');
        $sheet->fromArray($data ?: [[]], null, 'A2');
        $last = $sheet->getHighestColumn();
        $sheet->getStyle("A1:{$last}1")->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
        $sheet->getStyle("A1:{$last}1")->getFill()->setFillType('solid')->getStartColor()->setARGB('FF172029');
        foreach ($tab === 'bookings' ? ['G', 'H', 'I', 'J'] : ['F'] as $c) {
            $sheet->getStyle($c . '2:' . $c . (count($data) + 1))->getNumberFormat()->setFormatCode('"Rp"#,##0');
        }
        foreach (range('A', $last) as $c) {
            $sheet->getColumnDimension($c)->setAutoSize(true);
        }
        $sheet->freezePane('A2');

        $tmp = tempnam(WRITEPATH . 'cache', 'xls');
        (new Xlsx($book))->save($tmp);
        $body = file_get_contents($tmp);
        @unlink($tmp);
        service('activity')->log('Ekspor transaksi', $tab . ' · ' . count($data) . ' baris');

        return $this->response->setHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->setHeader('Content-Disposition', 'attachment; filename="TIKETIN-' . $tab . '-' . date('Ymd-His') . '.xlsx"')
            ->setBody($body);
    }
}
