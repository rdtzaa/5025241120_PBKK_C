<?php

namespace App\Controllers;

use App\Models\EventCategoryModel;
use App\Models\EventModel;
use App\Models\TicketCategoryModel;

/** Halaman publik: daftar & detail acara (FR-016, FR-017, FR-026). */
class EventController extends BaseController
{
    public function index()
    {
        $f = [
            'q'        => trim((string) $this->request->getGet('q')),
            'category' => (string) $this->request->getGet('category'),
            'city'     => (string) $this->request->getGet('city'),
            'date'     => (string) $this->request->getGet('date'),
            'sort'     => (string) ($this->request->getGet('sort') ?: 'date'),
        ];

        $model = model(EventModel::class);
        $q     = $model->publicListing();
        if ($f['q'] !== '') {
            $q->groupStart()
                ->like('events.event_name', $f['q'])
                ->orLike('events.venue', $f['q'])
                ->orLike('users.organization', $f['q'])
                ->orLike('users.name', $f['q'])
                ->groupEnd();
        }
        if ($f['category'] !== '') {
            $q->where('event_categories.slug', $f['category']);
        }
        if ($f['city'] !== '') {
            $q->where('events.city', $f['city']);
        }
        if ($f['date'] !== '' && strtotime($f['date'])) {
            $q->where('events.event_date', date('Y-m-d', strtotime($f['date'])));
        }
        match ($f['sort']) {
            'newest' => $q->orderBy('events.created_at', 'DESC'),
            'price'  => $q->orderBy('min_price IS NULL', '', false)->orderBy('min_price', 'ASC'),
            default  => $q->orderBy('events.event_date', 'ASC')->orderBy('events.start_time', 'ASC'),
        };

        $events = $q->paginate(12, 'default');

        $cities = model(EventModel::class)->builder()->select('city')->distinct()
            ->where('status', 'published')->where('deleted_at', null)->where('event_date >=', date('Y-m-d'))
            ->orderBy('city')->get()->getResultArray();

        return view('events/index', [
            'title'      => 'Jelajahi Acara',
            'active'     => 'events',
            'events'     => $events,
            'pager'      => $model->pager,
            'filters'    => $f,
            'categories' => model(EventCategoryModel::class)->orderBy('id')->findAll(),
            'cities'     => array_column($cities, 'city'),
        ]);
    }

    public function show(string $slug)
    {
        $event = model(EventModel::class)->withDetails()->where('events.slug', $slug)->first();
        if (! $event) {
            $this->notFound('Acara tidak ditemukan.');
        }

        $preview = $event['status'] !== 'published';
        if ($preview && ! (current_user() && $this->canManageEvent($event))) {
            $this->notFound('Acara tidak ditemukan.');
        }

        $tickets = model(TicketCategoryModel::class)
            ->where('event_id', $event['id'])->where('is_active', 1)
            ->orderBy('price', 'ASC')->findAll();

        $now = time();
        foreach ($tickets as &$t) {
            $t['available'] = TicketCategoryModel::available($t);
            $t['on_sale']   = TicketCategoryModel::onSale($t, $now);
            $t['not_yet']   = strtotime($t['sale_start']) > $now;
            $t['ended']     = strtotime($t['sale_end']) < $now;
        }
        unset($t);

        $avail = max(0, (int) $event['total_quota'] - (int) $event['total_sold'] - (int) $event['total_reserved']);

        return view('events/show', [
            'title'      => $event['event_name'],
            'active'     => 'events',
            'event'      => $event,
            'tickets'    => $tickets,
            'preview'    => $preview,
            'past'       => $event['event_date'] < date('Y-m-d'),
            'stockState' => (int) $event['total_quota'] > 0 ? stock_state($avail, (int) $event['total_quota']) : 'out',
            'adminFee'   => service('settings')->int('admin_fee'),
            'maxTotal'   => service('settings')->int('max_tickets_per_order'),
        ]);
    }
}
