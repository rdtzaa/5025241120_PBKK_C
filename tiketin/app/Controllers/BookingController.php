<?php

namespace App\Controllers;

use App\Models\BookingItemModel;
use App\Models\BookingModel;
use App\Models\EventModel;
use App\Services\BookingException;
use App\Services\PaymentService;

/** FR-026..FR-035: pemesanan tiket oleh customer. */
class BookingController extends BaseController
{
    public function index()
    {
        return redirect()->to(site_url('customer/tickets?tab=history'));
    }

    public function store()
    {
        $eventId = (int) $this->request->getPost('event_id');
        $qty     = (array) $this->request->getPost('qty');

        try {
            $booking = service('booking')->create(user_id(), $eventId, $qty);
        } catch (BookingException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->to(site_url('customer/bookings/' . $booking['booking_code']));
    }

    /** Langkah 2: data pemesan, peserta, dan metode pembayaran. */
    public function show(string $code)
    {
        service('booking')->expireOverdue();
        $booking = $this->ownedBooking($code);
        $payment = service('booking')->latestPayment((int) $booking['id']);

        if ($booking['status'] !== 'pending' || ($payment && $payment['payment_status'] === 'pending' && ! $this->request->getGet('change'))) {
            if ($payment) {
                return redirect()->to(site_url('customer/payments/' . $payment['payment_reference']));
            }

            return view('customer/payment', [
                'title'   => 'Status pemesanan',
                'active'  => 'events',
                'surface' => true,
                'booking' => $booking,
                'items'   => $this->items((int) $booking['id']),
                'payment' => null,
                'state'   => $booking['status'] === 'paid' ? 'paid' : 'expired',
            ]);
        }

        $items = $this->items((int) $booking['id']);
        $user  = current_user();

        return view('customer/checkout', [
            'title'    => 'Checkout',
            'active'   => 'events',
            'surface'  => true,
            'booking'  => $booking,
            'items'    => $items,
            'user'     => $user,
            'methods'  => PaymentService::METHODS,
            'banks'    => PaymentService::VA_BANKS,
            'wallets'  => PaymentService::EWALLETS,
            'current'  => $payment,
        ]);
    }

    public function cancel(string $code)
    {
        $booking = $this->ownedBooking($code);

        try {
            service('booking')->cancel($booking);
        } catch (BookingException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->to(site_url('customer/tickets?tab=history'))->with('success', 'Booking ' . $code . ' dibatalkan dan tiket yang direservasi sudah dilepas.');
    }

    private function ownedBooking(string $code): array
    {
        $booking = model(BookingModel::class)->withEvent()
            ->where('bookings.booking_code', $code)
            ->where('bookings.user_id', user_id())
            ->first();
        if (! $booking) {
            $this->notFound('Booking tidak ditemukan.');
        }

        return $booking;
    }

    private function items(int $bookingId): array
    {
        return model(BookingItemModel::class)->where('booking_id', $bookingId)->orderBy('id')->findAll();
    }
}
