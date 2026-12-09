<?php

namespace App\Services;

use App\Models\BookingModel;
use App\Models\PaymentLogModel;
use App\Models\PaymentModel;
use CodeIgniter\Database\BaseConnection;

/**
 * Pembayaran & callback payment gateway (sandbox).
 *
 * Kontrak callback (POST /webhooks/payment):
 *   Header  X-Tiketin-Signature: hex(HMAC-SHA256(raw_body, payment.webhookSecret))
 *   Body    {"event_id":"evt_...","reference":"PAY-...","status":"paid|failed|expired","amount":505000,"paid_at":"Y-m-d H:i:s"}
 * Aturan (PRD 11.5): verifikasi signature, cocokkan referensi & nominal, transisi status sah,
 * idempoten (event_id), dan semua callback disimpan di payment_logs.
 */
class PaymentService
{
    public const METHODS = [
        'va'      => ['label' => 'Virtual Account', 'desc' => 'BCA, BNI, Mandiri, BRI. Terverifikasi otomatis.', 'icon' => 'bank'],
        'qris'    => ['label' => 'QRIS', 'desc' => 'Scan dari aplikasi bank atau e-wallet apa pun.', 'icon' => 'qr-code'],
        'ewallet' => ['label' => 'E-wallet', 'desc' => 'Diarahkan ke aplikasi e-wallet untuk konfirmasi.', 'icon' => 'wallet2'],
        'manual'  => ['label' => 'Transfer bank (manual)', 'desc' => 'Unggah bukti transfer, diverifikasi admin.', 'icon' => 'bookmark'],
    ];

    public const VA_BANKS = [
        'bca'     => ['label' => 'BCA Virtual Account', 'prefix' => '8808'],
        'bni'     => ['label' => 'BNI Virtual Account', 'prefix' => '9881'],
        'mandiri' => ['label' => 'Mandiri Virtual Account', 'prefix' => '8900'],
        'bri'     => ['label' => 'BRI Virtual Account', 'prefix' => '2626'],
    ];

    public const EWALLETS = ['gopay' => 'GoPay', 'ovo' => 'OVO', 'dana' => 'DANA', 'shopeepay' => 'ShopeePay'];

    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    public static function methodLabel(array $payment): string
    {
        return match ($payment['payment_method']) {
            'va'      => self::VA_BANKS[$payment['payment_channel']]['label'] ?? 'Virtual Account',
            'ewallet' => self::EWALLETS[$payment['payment_channel']] ?? 'E-wallet',
            'qris'    => 'QRIS',
            'manual'  => 'Transfer bank (manual)',
            default   => strtoupper((string) $payment['payment_method']),
        };
    }

    /** Membuat transaksi pembayaran (FR-037). Percobaan sebelumnya yang masih pending ditutup. */
    public function create(array $booking, string $method, ?string $channel = null): array
    {
        if ($booking['status'] !== 'pending') {
            throw new BookingException('Booking ini tidak lagi menunggu pembayaran.');
        }
        if (! isset(self::METHODS[$method])) {
            throw new BookingException('Metode pembayaran tidak dikenal.');
        }
        if ($method === 'va' && ! isset(self::VA_BANKS[$channel])) {
            $channel = 'bca';
        }
        if ($method === 'ewallet' && ! isset(self::EWALLETS[$channel])) {
            $channel = 'gopay';
        }
        if (! in_array($method, ['va', 'ewallet'], true)) {
            $channel = null;
        }

        $model = model(PaymentModel::class);
        $this->db->query(
            "UPDATE payments SET payment_status = 'expired', updated_at = ? WHERE booking_id = ? AND payment_status = 'pending'",
            [date('Y-m-d H:i:s'), $booking['id']],
        );

        $id = $model->insert([
            'booking_id'        => $booking['id'],
            'payment_reference' => $this->newReference(),
            'payment_method'    => $method,
            'payment_channel'   => $channel,
            'va_number'         => $method === 'va' ? $this->vaNumber($channel) : null,
            'amount'            => $booking['total_amount'],
            'payment_status'    => 'pending',
            'expired_at'        => $booking['expired_at'],
        ]);

        $payment = $model->find($id);
        service('activity')->log('Membuat pembayaran', $booking['booking_code'] . ' · ' . self::methodLabel($payment));

        return $payment;
    }

    public function sign(string $rawBody): string
    {
        return hash_hmac('sha256', $rawBody, $this->secret());
    }

    /**
     * Proses notifikasi payment gateway (FR-039..FR-043).
     *
     * @return array{ok:bool,code:int,message:string}
     */
    public function handleNotification(string $rawBody, ?string $signature): array
    {
        $logs     = model(PaymentLogModel::class);
        $data     = json_decode($rawBody, true);
        $validSig = $signature !== null && $signature !== '' && hash_equals($this->sign($rawBody), $signature);
        $eventId  = is_array($data) ? (string) ($data['event_id'] ?? '') : '';
        $payment  = is_array($data) && ! empty($data['reference'])
            ? model(PaymentModel::class)->where('payment_reference', (string) $data['reference'])->first()
            : null;

        $logId = $logs->insert([
            'payment_id'       => $payment['id'] ?? null,
            'gateway_event_id' => $eventId ?: null,
            'event_type'       => is_array($data) ? mb_substr((string) ($data['status'] ?? ''), 0, 40) : null,
            'payload'          => mb_substr($rawBody, 0, 60000),
            'signature_valid'  => $validSig ? 1 : 0,
        ]);
        $finish = static function (string $notes, bool $processed = false) use ($logs, $logId): void {
            $logs->update($logId, ['notes' => $notes, 'processed_at' => $processed ? date('Y-m-d H:i:s') : null]);
        };

        if (! $validSig) {
            $finish('Signature tidak valid');

            return ['ok' => false, 'code' => 401, 'message' => 'Invalid signature'];
        }
        if (! is_array($data) || $eventId === '' || empty($data['status'])) {
            $finish('Payload tidak lengkap');

            return ['ok' => false, 'code' => 422, 'message' => 'Invalid payload'];
        }
        if (! $payment) {
            $finish('Referensi pembayaran tidak ditemukan');

            return ['ok' => false, 'code' => 404, 'message' => 'Payment not found'];
        }

        // Idempotency: event yang sama tidak diproses dua kali.
        $dup = $logs->where('gateway_event_id', $eventId)->where('processed_at IS NOT NULL')->where('id !=', $logId)->countAllResults();
        if ($dup > 0) {
            $finish('Duplikat event, diabaikan (idempotent)', true);

            return ['ok' => true, 'code' => 200, 'message' => 'Duplicate ignored'];
        }

        if (round((float) ($data['amount'] ?? -1), 2) !== round((float) $payment['amount'], 2)) {
            $finish('Nominal tidak cocok dengan tagihan');

            return ['ok' => false, 'code' => 422, 'message' => 'Amount mismatch'];
        }

        $status = (string) $data['status'];
        $result = match ($status) {
            'paid'              => $this->applyPaid($payment, (string) ($data['paid_at'] ?? date('Y-m-d H:i:s'))),
            'failed', 'expired' => $this->applyFinal($payment, $status),
            default             => 'Status tidak dikenal: ' . $status,
        };
        $finish($result, true);

        return ['ok' => true, 'code' => 200, 'message' => $result];
    }

    /** Verifikasi manual oleh admin untuk transfer bank (konfirmasi manual). */
    public function verifyManual(array $payment, int $adminId): string
    {
        if ($payment['payment_status'] !== 'pending') {
            throw new BookingException('Pembayaran ini tidak lagi berstatus Pending.');
        }
        model(PaymentLogModel::class)->insert([
            'payment_id'       => $payment['id'],
            'gateway_event_id' => 'manual_' . $payment['id'],
            'event_type'       => 'manual_verification',
            'payload'          => json_encode(['verified_by' => $adminId, 'reference' => $payment['payment_reference']]),
            'signature_valid'  => 1,
            'notes'            => 'Diverifikasi manual oleh admin',
            'processed_at'     => date('Y-m-d H:i:s'),
        ]);
        model(PaymentModel::class)->update($payment['id'], ['verified_by' => $adminId]);
        $result = $this->applyPaid($payment, date('Y-m-d H:i:s'));
        service('activity')->log('Verifikasi pembayaran manual', $payment['payment_reference'], $adminId);

        return $result;
    }

    /**
     * Mode sandbox: mensimulasikan payment gateway mengirim callback ber-signature.
     * Melewati jalur yang sama persis dengan webhook sungguhan.
     */
    public function simulate(array $payment, string $status): array
    {
        $body = json_encode([
            'event_id'  => 'evt_' . bin2hex(random_bytes(8)),
            'reference' => $payment['payment_reference'],
            'status'    => $status,
            'amount'    => (float) $payment['amount'],
            'paid_at'   => date('Y-m-d H:i:s'),
        ]);

        return $this->handleNotification($body, $this->sign($body));
    }

    private function applyPaid(array $payment, string $paidAt): string
    {
        $this->db->transBegin();

        try {
            $this->db->query(
                "UPDATE payments SET payment_status = 'paid', paid_at = ?, updated_at = ? WHERE id = ? AND payment_status = 'pending'",
                [$paidAt, date('Y-m-d H:i:s'), $payment['id']],
            );
            if ($this->db->affectedRows() !== 1) {
                $this->db->transRollback();

                return 'Transisi ditolak: status pembayaran sudah ' . (model(PaymentModel::class)->find($payment['id'])['payment_status'] ?? '?');
            }

            $changed = service('booking')->markPaid((int) $payment['booking_id'], $paidAt);
            if (! $changed) {
                // Booking sudah kedaluwarsa/dibatalkan: jangan terbitkan tiket.
                $this->db->transRollback();

                return 'Transisi ditolak: booking tidak lagi pending';
            }
            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();

            throw $e;
        }

        $booking = model(BookingModel::class)->find($payment['booking_id']);
        service('activity')->log('Pembayaran berhasil', $booking['booking_code'] . ' · ' . rupiah($booking['total_amount']), (int) $booking['user_id']);

        return 'Status -> Paid, e-ticket diterbitkan';
    }

    private function applyFinal(array $payment, string $status): string
    {
        $this->db->query(
            'UPDATE payments SET payment_status = ?, updated_at = ? WHERE id = ? AND payment_status = ?',
            [$status, date('Y-m-d H:i:s'), $payment['id'], 'pending'],
        );

        return $this->db->affectedRows() === 1
            ? 'Status -> ' . ucfirst($status)
            : 'Transisi ditolak: status pembayaran bukan Pending';
    }

    private function newReference(): string
    {
        $model = model(PaymentModel::class);
        do {
            $ref = 'PAY-' . strtoupper(bin2hex(random_bytes(4)));
        } while ($model->where('payment_reference', $ref)->countAllResults() > 0);

        return $ref;
    }

    private function vaNumber(string $bank): string
    {
        $digits = '';
        for ($i = 0; $i < 12; $i++) {
            $digits .= random_int(0, 9);
        }

        return self::VA_BANKS[$bank]['prefix'] . $digits;
    }

    private function secret(): string
    {
        $secret = (string) env('payment.webhookSecret', '');
        if ($secret === '') {
            throw new \RuntimeException('payment.webhookSecret belum diatur di .env');
        }

        return $secret;
    }

    public static function sandbox(): bool
    {
        return filter_var(env('payment.sandbox', true), FILTER_VALIDATE_BOOLEAN);
    }
}
