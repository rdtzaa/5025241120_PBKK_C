<?php

namespace App\Controllers;

use App\Models\BookingItemModel;
use App\Models\BookingModel;
use App\Models\PaymentModel;
use App\Services\BookingException;
use App\Services\PaymentService;

/** FR-036..FR-044: pembayaran, status, bukti transaksi, dan webhook gateway. */
class PaymentController extends BaseController
{
    public function store()
    {
        $code    = (string) $this->request->getPost('booking_code');
        $booking = model(BookingModel::class)->where('booking_code', $code)->where('user_id', user_id())->first();
        if (! $booking) {
            $this->notFound('Booking tidak ditemukan.');
        }
        service('booking')->expireOverdue();
        $booking = model(BookingModel::class)->find($booking['id']);

        $items = model(BookingItemModel::class)->where('booking_id', $booking['id'])->findAll();
        $rules = [
            'buyer_name'  => ['label' => 'Nama pemesan', 'rules' => 'required|min_length[3]|max_length[100]'],
            'buyer_email' => ['label' => 'Email pemesan', 'rules' => 'required|valid_email|max_length[150]'],
            'buyer_phone' => ['label' => 'No. HP', 'rules' => 'required|regex_match[/^[0-9+ ]{9,20}$/]'],
            'method'      => ['label' => 'Metode pembayaran', 'rules' => 'required|in_list[' . implode(',', array_keys(PaymentService::METHODS)) . ']'],
            'agree'       => ['label' => 'Persetujuan', 'rules' => 'required'],
        ];
        foreach ($items as $item) {
            for ($i = 0; $i < (int) $item['quantity']; $i++) {
                $n = $i + 1;
                $rules["attendees.{$item['id']}.{$i}.name"]  = ['label' => "Nama peserta {$item['ticket_name']} #{$n}", 'rules' => 'required|min_length[2]|max_length[100]'];
                $rules["attendees.{$item['id']}.{$i}.email"] = ['label' => "Email peserta {$item['ticket_name']} #{$n}", 'rules' => 'permit_empty|valid_email|max_length[150]'];
            }
        }
        $messages = ['agree' => ['required' => 'Centang persetujuan syarat pembelian tiket.'], 'buyer_phone' => ['regex_match' => 'Nomor HP tidak valid.']];

        if (! $this->validate($rules, $messages)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        try {
            service('booking')->saveAttendees(
                $booking,
                [
                    'name'  => trim((string) $this->request->getPost('buyer_name')),
                    'email' => strtolower(trim((string) $this->request->getPost('buyer_email'))),
                    'phone' => trim((string) $this->request->getPost('buyer_phone')),
                ],
                (array) $this->request->getPost('attendees'),
            );
            $method  = (string) $this->request->getPost('method');
            $channel = (string) $this->request->getPost($method === 'ewallet' ? 'wallet' : 'bank');
            $payment = service('payment')->create(model(BookingModel::class)->find($booking['id']), $method, $channel);
        } catch (BookingException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->to(site_url('customer/payments/' . $payment['payment_reference']));
    }

    public function show(string $ref)
    {
        service('booking')->expireOverdue();
        [$payment, $booking] = $this->owned($ref);

        return view('customer/payment', [
            'title'   => 'Pembayaran',
            'active'  => 'events',
            'surface' => true,
            'booking' => $booking,
            'items'   => model(BookingItemModel::class)->where('booking_id', $booking['id'])->findAll(),
            'payment' => $payment,
            'state'   => $this->state($payment, $booking),
            'qris'    => $payment['payment_method'] === 'qris' && $payment['payment_status'] === 'pending'
                ? service('qrcode')->svg('QRIS-SANDBOX|' . $payment['payment_reference'] . '|' . (int) $payment['amount'])
                : null,
            'sandbox' => PaymentService::sandbox(),
        ]);
    }

    /** Endpoint polling ringan agar halaman pembayaran ter-update otomatis. */
    public function status(string $ref)
    {
        service('booking')->expireOverdue();
        [$payment, $booking] = $this->owned($ref);

        return $this->response->setJSON(['state' => $this->state($payment, $booking)]);
    }

    /** Mode sandbox: simulasikan notifikasi gateway (melewati verifikasi signature yang sama). */
    public function simulate(string $ref)
    {
        if (! PaymentService::sandbox()) {
            $this->notFound();
        }
        [$payment] = $this->owned($ref);
        $outcome   = $this->request->getPost('outcome') === 'failed' ? 'failed' : 'paid';
        $result    = service('payment')->simulate($payment, $outcome);

        return redirect()->to(site_url('customer/payments/' . $ref))
            ->with($result['ok'] ? 'info' : 'error', 'Sandbox: ' . $result['message']);
    }

    public function uploadProof(string $ref)
    {
        [$payment] = $this->owned($ref);
        if ($payment['payment_method'] !== 'manual' || $payment['payment_status'] !== 'pending') {
            return redirect()->back()->with('error', 'Bukti transfer hanya untuk pembayaran manual yang masih Pending.');
        }

        $rules = ['proof' => ['label' => 'Bukti transfer', 'rules' => 'uploaded[proof]|max_size[proof,2048]|is_image[proof]|mime_in[proof,image/jpeg,image/png,image/webp]']];
        if (! $this->validate($rules)) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }

        $file = $this->request->getFile('proof');
        $name = $file->getRandomName();
        $file->move(WRITEPATH . 'uploads/proofs', $name);
        model(PaymentModel::class)->update($payment['id'], ['proof_file' => $name]);
        service('activity')->log('Unggah bukti transfer', $payment['payment_reference']);

        return redirect()->back()->with('success', 'Bukti transfer terkirim. Admin akan memverifikasi pembayaranmu.');
    }

    /** FR-044: bukti transaksi (PDF). */
    public function receipt(string $ref)
    {
        [$payment, $booking] = $this->owned($ref);
        if ($payment['payment_status'] !== 'paid') {
            return redirect()->back()->with('error', 'Bukti transaksi tersedia setelah pembayaran berhasil.');
        }
        $html = view('pdf/receipt', [
            'booking' => $booking,
            'payment' => $payment,
            'items'   => model(BookingItemModel::class)->where('booking_id', $booking['id'])->findAll(),
        ]);

        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'attachment; filename="Bukti-' . $booking['booking_code'] . '.pdf"')
            ->setBody(service('pdf')->render($html));
    }

    /**
     * POST /webhooks/payment — callback payment gateway. Tidak memakai sesi/CSRF;
     * keaslian dipastikan lewat signature HMAC (PRD 10.2 & 11.5).
     */
    public function webhook()
    {
        $result = service('payment')->handleNotification(
            (string) $this->request->getBody(),
            $this->request->getHeaderLine('X-Tiketin-Signature') ?: null,
        );

        return $this->response->setStatusCode($result['code'])->setJSON(['ok' => $result['ok'], 'message' => $result['message']]);
    }

    /** @return array{0:array,1:array} */
    private function owned(string $ref): array
    {
        $payment = model(PaymentModel::class)->where('payment_reference', $ref)->first();
        $booking = $payment ? model(BookingModel::class)->withEvent()->where('bookings.id', $payment['booking_id'])->first() : null;
        if (! $payment || ! $booking || (int) $booking['user_id'] !== user_id()) {
            $this->notFound('Pembayaran tidak ditemukan.');
        }

        return [$payment, $booking];
    }

    private function state(array $payment, array $booking): string
    {
        return match (true) {
            $booking['status'] === 'paid'                                   => 'paid',
            $booking['status'] === 'refunded'                               => 'refunded',
            in_array($booking['status'], ['expired', 'cancelled'], true)    => 'expired',
            $payment['payment_status'] === 'failed'                         => 'failed',
            $payment['payment_status'] === 'expired'                        => 'superseded',
            default                                                         => 'pending',
        };
    }
}
