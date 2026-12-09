<?php

namespace App\Database\Seeds;

use App\Services\BookingService;
use CodeIgniter\Database\Seeder;
use Faker\Generator;

/**
 * Transaksi demo yang konsisten dengan stok (reserved/sold), pembayaran, e-ticket, dan check-in.
 */
class DemoTransactionSeeder extends Seeder
{
    private Generator $faker;
    private array $events  = [];
    private array $tickets = [];
    private array $users   = [];
    private int $now;

    public function run(): void
    {
        $this->now   = time();
        $this->faker = \Faker\Factory::create('id_ID');
        $this->faker->seed(99);
        mt_srand(99);

        foreach ($this->db->table('events')->get()->getResultArray() as $e) {
            $this->events[$e['slug']] = $e;
        }
        foreach ($this->db->table('ticket_categories')->get()->getResultArray() as $t) {
            $this->tickets[$t['event_id']][$t['ticket_name']] = $t;
        }
        $customers = $this->db->table('users')->select('users.*')->join('roles', 'roles.id = users.role_id')
            ->where('roles.role_name', 'customer')->where('users.status', 'active')->get()->getResultArray();
        foreach ($customers as $c) {
            $this->users[$c['email']] = $c;
        }
        $rina = $this->users['rina@email.com'];

        // --- Skenario milik Rina (akun demo customer) --------------------------------
        $this->book($rina, 'malam-akustik-di-taman-kota', ['VIP' => 2], 'paid', strtotime('-3 days 10:50'), ['Rina Amelia', 'Dimas Pratama']);
        $this->book($rina, 'festival-kuliner-nusantara', ['Regular' => 3], 'paid', strtotime('-19 days 14:20'));
        $orkestraRina = $this->book($rina, 'konser-orkestra-musim-hujan', ['Regular' => 1], 'paid', strtotime('-9 days 09:12'), ['Rina Amelia']);
        $this->book($rina, 'seminar-keamanan-siber', ['Regular' => 1], 'expired', strtotime('-7 days 13:02'));
        $this->book($rina, 'temu-komunitas-lari-pagi', ['Regular' => 2], 'refunded', strtotime('-15 days 08:15'));
        $this->book($rina, 'workshop-uiux-untuk-pemula', ['Regular' => 1], 'pending', $this->now - 120);

        // --- Penjualan umum ------------------------------------------------------------
        $targets = [
            'malam-akustik-di-taman-kota'    => ['Early Bird' => 60, 'Regular' => 150, 'VIP' => 42],
            'konser-orkestra-musim-hujan'    => ['Regular' => 196, 'VIP' => 52],
            'workshop-uiux-untuk-pemula'     => ['Regular' => 35],
            'festival-kuliner-nusantara'     => ['Regular' => 205, 'Keluarga (4 orang)' => 24],
            'temu-komunitas-lari-pagi'       => ['Regular' => 60],
            'seminar-keamanan-siber'         => ['Regular' => 38, 'Mahasiswa' => 18],
            'pameran-seni-rupa-kontemporer'  => ['Reguler' => 14],
            'meetup-fotografi-kota-tua'      => ['Peserta' => 4],
            'expo-kampus-beasiswa-2026'      => ['Gratis' => 240],
            'jalan-sehat-akhir-pekan'        => ['Peserta' => 118],
        ];
        $pool = array_values(array_filter($this->users, static fn ($u) => ! in_array($u['email'], ['rina@email.com'], true)));

        foreach ($targets as $slug => $cats) {
            $event = $this->events[$slug];
            foreach ($cats as $tName => $target) {
                $tc = $this->tickets[$event['id']][$tName];
                $sold = (int) $this->db->table('ticket_categories')->select('sold_qty')->where('id', $tc['id'])->get()->getRow()->sold_qty;
                while ($sold < $target) {
                    $qty    = min(mt_rand(1, (int) $tc['max_per_order']), $target - $sold);
                    $ts     = $this->randomTime($tc);
                    $roll   = mt_rand(1, 100);
                    $status = $roll <= 7 ? 'expired' : ($roll <= 9 ? 'failed' : ($roll <= 10 ? 'refunded' : 'paid'));
                    $this->book($pool[array_rand($pool)], $slug, [$tName => $qty], $status, $ts);
                    if ($status === 'paid') {
                        $sold += $qty;
                    }
                }
            }
        }

        // Beberapa booking pending yang masih berjalan (stok direservasi).
        foreach ([['malam-akustik-di-taman-kota', 'Regular', 2], ['malam-akustik-di-taman-kota', 'VIP', 1], ['festival-kuliner-nusantara', 'Regular', 4], ['workshop-uiux-untuk-pemula', 'Regular', 1]] as $i => [$slug, $t, $q]) {
            $this->book($pool[$i + 3], $slug, [$t => $q], 'pending', $this->now - 60 * ($i + 1));
        }

        // --- Check-in ----------------------------------------------------------------------
        $officers = $this->db->table('users')->select('users.id, users.email')->join('roles', 'roles.id = users.role_id')->where('roles.role_name', 'officer')->get()->getResultArray();
        $yoga  = (int) $officers[0]['id'];
        $nadia = (int) ($officers[1]['id'] ?? $officers[0]['id']);

        // Acara hari ini: ~70% sudah check-in sejak 1,5 jam sebelum mulai.
        $orkTo   = min($this->now, strtotime(date('Y-m-d') . ' 19:59'));
        $orkFrom = min(strtotime(date('Y-m-d') . ' ' . $this->events['konser-orkestra-musim-hujan']['start_time']) - 5400, $orkTo - 3600);
        $this->checkIns('konser-orkestra-musim-hujan', 0.7, $orkFrom, $orkTo, [$yoga, $nadia], $orkestraRina);
        $this->checkIns('expo-kampus-beasiswa-2026', 0.86, strtotime($this->events['expo-kampus-beasiswa-2026']['event_date'] . ' 07:30'), strtotime($this->events['expo-kampus-beasiswa-2026']['event_date'] . ' 14:00'), [$nadia]);
        $this->checkIns('jalan-sehat-akhir-pekan', 0.9, strtotime($this->events['jalan-sehat-akhir-pekan']['event_date'] . ' 05:20'), strtotime($this->events['jalan-sehat-akhir-pekan']['event_date'] . ' 06:30'), [$yoga]);

        // Pindaian yang ditolak (untuk riwayat).
        $orkId = (int) $this->events['konser-orkestra-musim-hujan']['id'];
        $base  = min($this->now, strtotime(date('Y-m-d') . ' 19:59'));
        foreach ([['ET-ZZ91X-04', 'notfound', 420], ['ET-QQ7PL-09', 'notfound', 1300]] as [$code, $reason, $ago]) {
            $this->db->table('check_ins')->insert(['e_ticket_id' => null, 'event_id' => $orkId, 'officer_id' => $yoga, 'scanned_code' => $code, 'checkin_time' => date('Y-m-d H:i:s', $base - $ago), 'status' => 'rejected', 'reason' => $reason]);
        }
        $used = $this->db->table('check_ins')->where('event_id', $orkId)->where('status', 'success')->orderBy('checkin_time')->limit(1)->get()->getRowArray();
        if ($used) {
            $this->db->table('check_ins')->insert(['e_ticket_id' => $used['e_ticket_id'], 'event_id' => $orkId, 'officer_id' => $yoga, 'scanned_code' => $this->db->table('e_tickets')->select('ticket_code')->where('id', $used['e_ticket_id'])->get()->getRow()->ticket_code, 'checkin_time' => date('Y-m-d H:i:s', $base - 240), 'status' => 'rejected', 'reason' => 'used']);
        }

        // Aktivitas contoh untuk Rina.
        foreach ([['Login', 'Chrome · Windows', '-3 days 10:47'], ['Password diubah', null, '-11 days 19:12'], ['Login', 'Safari · iOS', '-11 days 19:05']] as [$a, $desc, $when]) {
            $this->db->table('activity_logs')->insert(['user_id' => $rina['id'], 'activity' => $a, 'description' => $desc, 'ip_address' => '103.18.' . mt_rand(10, 99) . '.' . mt_rand(10, 200), 'user_agent' => $desc, 'created_at' => date('Y-m-d H:i:s', strtotime($when))]);
        }
    }

    /**
     * @param array<string,int> $lines [nama kategori tiket => qty]
     * @param list<string>      $names nama peserta (opsional)
     */
    private function book(array $user, string $slug, array $lines, string $status, int $ts, array $names = []): int
    {
        $event = $this->events[$slug];
        $calc  = [];
        foreach ($lines as $tName => $q) {
            $calc[] = ['price' => $this->tickets[$event['id']][$tName]['price'], 'quantity' => $q];
        }
        $totals  = BookingService::calculateTotals($calc, 5000);
        $paidTs  = $ts + mt_rand(60, 840);
        $expires = $status === 'pending' ? $this->now + 15 * 60 - 120 : $ts + 900;
        $code    = service('booking')->newCode($ts);
        $date    = static fn (int $t) => date('Y-m-d H:i:s', $t);

        $this->db->table('bookings')->insert([
            'booking_code' => $code, 'user_id' => $user['id'], 'event_id' => $event['id'], 'booking_date' => $date($ts),
            'buyer_name' => $user['name'], 'buyer_email' => $user['email'], 'buyer_phone' => $user['phone'],
            'subtotal' => $totals['subtotal'], 'admin_fee' => $totals['admin_fee'], 'discount' => 0, 'total_amount' => $totals['total'],
            'status' => $status === 'failed' ? 'expired' : $status, 'expired_at' => $date($expires),
            'paid_at' => in_array($status, ['paid', 'refunded'], true) ? $date($paidTs) : null,
            'created_at' => $date($ts), 'updated_at' => $date($ts),
        ]);
        $bookingId = (int) $this->db->insertID();

        $n = 0;
        foreach ($lines as $tName => $q) {
            $tc  = $this->tickets[$event['id']][$tName];
            $att = [];
            for ($i = 0; $i < $q; $i++, $n++) {
                $nm    = $names[$n] ?? ($n === 0 ? $user['name'] : $this->faker->firstName() . ' ' . $this->faker->lastName());
                $att[] = ['name' => $nm, 'email' => $n === 0 ? $user['email'] : strtolower(explode(' ', $nm)[0]) . mt_rand(1, 99) . '@email.com'];
            }
            $this->db->table('booking_items')->insert([
                'booking_id' => $bookingId, 'ticket_category_id' => $tc['id'], 'ticket_name' => $tName, 'quantity' => $q,
                'unit_price' => $tc['price'], 'subtotal' => $tc['price'] * $q, 'attendees' => json_encode($att),
                'created_at' => $date($ts), 'updated_at' => $date($ts),
            ]);
            if (in_array($status, ['paid', 'refunded'], true)) {
                $this->db->query('UPDATE ticket_categories SET sold_qty = sold_qty + ? WHERE id = ?', [$status === 'paid' ? $q : 0, $tc['id']]);
            } elseif ($status === 'pending') {
                $this->db->query('UPDATE ticket_categories SET reserved_qty = reserved_qty + ? WHERE id = ?', [$q, $tc['id']]);
            }
        }

        $methods = [['va', 'bca'], ['va', 'bni'], ['va', 'mandiri'], ['qris', null], ['qris', null], ['ewallet', 'gopay'], ['ewallet', 'ovo'], ['manual', null]];
        [$method, $channel] = $totals['total'] > 0 ? $methods[array_rand($methods)] : ['va', 'bca'];
        $payStatus = ['paid' => 'paid', 'refunded' => 'refunded', 'expired' => 'expired', 'failed' => 'failed', 'pending' => 'pending'][$status];
        $ref = 'PAY-' . strtoupper(bin2hex(random_bytes(4)));
        $this->db->table('payments')->insert([
            'booking_id' => $bookingId, 'payment_reference' => $ref, 'payment_method' => $method, 'payment_channel' => $channel,
            'va_number' => $method === 'va' ? '8808' . $this->faker->numerify('############') : null,
            'amount' => $totals['total'], 'payment_status' => $payStatus,
            'paid_at' => in_array($status, ['paid', 'refunded'], true) ? $date($paidTs) : null,
            'expired_at' => $date($expires), 'created_at' => $date($ts + 30), 'updated_at' => $date($paidTs),
        ]);
        $paymentId = (int) $this->db->insertID();

        if (in_array($status, ['paid', 'refunded', 'failed'], true)) {
            $this->db->table('payment_logs')->insert([
                'payment_id' => $paymentId, 'gateway_event_id' => 'evt_seed_' . $paymentId,
                'event_type' => $status === 'failed' ? 'failed' : 'paid',
                'payload' => json_encode(['reference' => $ref, 'status' => $status === 'failed' ? 'failed' : 'paid', 'amount' => $totals['total']]),
                'signature_valid' => 1, 'notes' => $status === 'failed' ? 'Status -> Failed' : 'Status -> Paid, e-ticket diterbitkan',
                'processed_at' => $date($paidTs), 'created_at' => $date($paidTs),
            ]);
        }

        if (in_array($status, ['paid', 'refunded'], true)) {
            service('ticketing')->issueForBooking($bookingId);
            $this->db->query('UPDATE e_tickets et JOIN booking_items bi ON bi.id = et.booking_item_id SET et.issued_at = ?, et.created_at = ?, et.status = ? WHERE bi.booking_id = ?', [$date($paidTs), $date($paidTs), $status === 'refunded' ? 'cancelled' : 'valid', $bookingId]);
        }

        return $bookingId;
    }

    private function randomTime(array $tc): int
    {
        $start = strtotime($tc['sale_start']);
        $end   = min($this->now - 3600, strtotime($tc['sale_end']));
        if ($end <= $start) {
            return $start;
        }
        // Condong ke 3 minggu terakhir agar grafik dashboard hidup.
        $recent = max($start, $this->now - 21 * 86400);
        if ($recent < $end && mt_rand(1, 100) <= 60) {
            $start = $recent;
        }
        $ts = mt_rand($start, $end);
        $h  = (int) date('G', $ts);

        return $h < 7 ? $ts + 8 * 3600 : $ts;
    }

    private function checkIns(string $slug, float $ratio, int $from, int $to, array $officerIds, ?int $forceBookingId = null): void
    {
        $event   = $this->events[$slug];
        $tickets = $this->db->query(
            "SELECT et.id, et.ticket_code, bi.booking_id FROM e_tickets et JOIN booking_items bi ON bi.id = et.booking_item_id
             JOIN bookings b ON b.id = bi.booking_id WHERE b.event_id = ? AND b.status = 'paid' AND et.status = 'valid' ORDER BY et.id",
            [$event['id']],
        )->getResultArray();
        shuffle($tickets);
        $take = (int) round(count($tickets) * $ratio);
        $sel  = array_slice($tickets, 0, $take);
        if ($forceBookingId) {
            foreach ($tickets as $t) {
                if ((int) $t['booking_id'] === $forceBookingId && ! in_array($t, $sel, true)) {
                    $sel[] = $t;
                }
            }
        }
        foreach ($sel as $t) {
            $when = date('Y-m-d H:i:s', mt_rand($from, max($from, $to)));
            $this->db->table('e_tickets')->where('id', $t['id'])->update(['status' => 'used', 'used_at' => $when]);
            $this->db->table('check_ins')->insert([
                'e_ticket_id' => $t['id'], 'event_id' => $event['id'], 'officer_id' => $officerIds[array_rand($officerIds)],
                'scanned_code' => $t['ticket_code'], 'checkin_time' => $when, 'status' => 'success', 'reason' => null,
            ]);
        }
    }
}
