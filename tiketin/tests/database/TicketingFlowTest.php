<?php

namespace Tests\Database;

use App\Services\BookingException;
use App\Services\BookingService;
use App\Services\CheckinService;
use App\Services\PaymentService;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

/**
 * Alur inti PRD: reservasi stok, pembayaran via callback, penerbitan e-ticket, check-in atomik, expiry.
 *
 * @internal
 */
final class TicketingFlowTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $migrate     = true;
    protected $migrateOnce = false;
    protected $refresh     = true;
    protected $namespace   = 'App';

    private int $customer;
    private int $officer;
    private int $event;
    private int $ticket;

    protected function setUp(): void
    {
        parent::setUp();
        helper(['auth', 'ui', 'text', 'url']);

        $roles = [];
        foreach (['admin', 'organizer', 'officer', 'customer'] as $r) {
            $this->db->table('roles')->insert(['role_name' => $r, 'label' => ucfirst($r)]);
            $roles[$r] = (int) $this->db->insertID();
        }
        $user = fn (string $role, string $email) => $this->db->table('users')->insert(['role_id' => $roles[$role], 'name' => ucfirst($role) . ' Tes', 'email' => $email, 'password' => 'x', 'status' => 'active']) ? (int) $this->db->insertID() : 0;
        $org            = $user('organizer', 'org@test.id');
        $this->customer = $user('customer', 'cust@test.id');
        $this->officer  = $user('officer', 'off@test.id');

        $this->db->table('event_categories')->insert(['category_name' => 'Konser', 'slug' => 'konser', 'color' => '#C536A4', 'icon' => 'music-note-beamed']);
        $this->db->table('events')->insert([
            'organizer_id' => $org, 'category_id' => $this->db->insertID(), 'event_name' => 'Konser Tes', 'slug' => 'konser-tes',
            'event_date' => date('Y-m-d'), 'start_time' => '23:00:00', 'end_time' => '23:59:00', 'venue' => 'Aula', 'city' => 'Surabaya', 'address' => 'Jl. Tes', 'status' => 'published',
        ]);
        $this->event = (int) $this->db->insertID();
        $this->db->table('ticket_categories')->insert([
            'event_id' => $this->event, 'ticket_name' => 'Regular', 'price' => 100000, 'quota' => 3, 'reserved_qty' => 0, 'sold_qty' => 0,
            'max_per_order' => 3, 'sale_start' => date('Y-m-d H:i:s', strtotime('-1 day')), 'sale_end' => date('Y-m-d H:i:s', strtotime('+1 hour')), 'is_active' => 1,
        ]);
        $this->ticket = (int) $this->db->insertID();
    }

    private function stock(): array
    {
        return $this->db->table('ticket_categories')->select('quota, reserved_qty, sold_qty')->where('id', $this->ticket)->get()->getRowArray();
    }

    public function testBookingReservesStockAndRejectsOverQuota(): void
    {
        $svc     = new BookingService();
        $booking = $svc->create($this->customer, $this->event, [$this->ticket => 2]);

        $this->assertSame('pending', $booking['status']);
        $this->assertSame(205000.0, (float) $booking['total_amount']);
        $this->assertEquals(['quota' => 3, 'reserved_qty' => 2, 'sold_qty' => 0], array_map('intval', $this->stock()));

        $this->expectException(BookingException::class);
        $svc->create($this->customer, $this->event, [$this->ticket => 2]); // hanya tersisa 1
    }

    public function testPaidCallbackIssuesTicketsAndCheckinIsSingleUse(): void
    {
        $booking = (new BookingService())->create($this->customer, $this->event, [$this->ticket => 2]);
        $pay     = new PaymentService();
        $payment = $pay->create($booking, 'va', 'bca');

        $body = json_encode(['event_id' => 'evt_test_1', 'reference' => $payment['payment_reference'], 'status' => 'paid', 'amount' => (float) $payment['amount']]);
        $this->assertSame(401, $pay->handleNotification($body, 'salah')['code']);
        $this->assertTrue($pay->handleNotification($body, $pay->sign($body))['ok']);
        $this->assertSame('Duplicate ignored', $pay->handleNotification($body, $pay->sign($body))['message']);

        $this->seeInDatabase('bookings', ['id' => $booking['id'], 'status' => 'paid']);
        $this->assertEquals(['quota' => 3, 'reserved_qty' => 0, 'sold_qty' => 2], array_map('intval', $this->stock()));
        $tickets = $this->db->table('e_tickets')->orderBy('id')->get()->getResultArray();
        $this->assertCount(2, $tickets);

        $ci    = new CheckinService();
        $first = $this->db->table('check_ins')->where('id', $ci->validate($this->event, $this->officer, $tickets[0]['qr_token']))->get()->getRowArray();
        $again = $this->db->table('check_ins')->where('id', $ci->validate($this->event, $this->officer, $tickets[0]['ticket_code']))->get()->getRowArray();
        $fake  = $this->db->table('check_ins')->where('id', $ci->validate($this->event, $this->officer, 'ET-XXXXX-99'))->get()->getRowArray();

        $this->assertSame('success', $first['status']);
        $this->assertSame(['rejected', 'used'], [$again['status'], $again['reason']]);
        $this->assertSame('notfound', $fake['reason']);
        $this->seeInDatabase('e_tickets', ['id' => $tickets[0]['id'], 'status' => 'used']);
    }

    public function testExpiredBookingReleasesReservedStock(): void
    {
        $svc     = new BookingService();
        $booking = $svc->create($this->customer, $this->event, [$this->ticket => 3]);
        $this->db->table('bookings')->where('id', $booking['id'])->update(['expired_at' => date('Y-m-d H:i:s', time() - 60)]);

        $this->assertSame(1, $svc->expireOverdue());
        $this->seeInDatabase('bookings', ['id' => $booking['id'], 'status' => 'expired']);
        $this->assertSame(0, (int) $this->stock()['reserved_qty']);
    }

    public function testAmountMismatchIsRejected(): void
    {
        $booking = (new BookingService())->create($this->customer, $this->event, [$this->ticket => 1]);
        $pay     = new PaymentService();
        $payment = $pay->create($booking, 'qris');
        $body    = json_encode(['event_id' => 'evt_x', 'reference' => $payment['payment_reference'], 'status' => 'paid', 'amount' => 1000]);

        $this->assertSame(422, $pay->handleNotification($body, $pay->sign($body))['code']);
        $this->seeInDatabase('bookings', ['id' => $booking['id'], 'status' => 'pending']);
    }
}
