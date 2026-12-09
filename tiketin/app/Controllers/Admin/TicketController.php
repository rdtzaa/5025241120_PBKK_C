<?php

namespace App\Controllers\Admin;

use App\Models\TicketCategoryModel;

/** FR-016..FR-020: kategori tiket, harga, kuota, periode penjualan (A4). */
class TicketController extends AdminController
{
    public function index()
    {
        $events  = $this->eventOptions();
        $eventId = (int) ($this->request->getGet('event') ?: ($events[0]['id'] ?? 0));
        $event   = $eventId ? $this->managedEvent($eventId) : null;
        $tickets = $event ? model(TicketCategoryModel::class)->where('event_id', $eventId)->orderBy('price')->findAll() : [];
        $editId  = (int) $this->request->getGet('edit');
        $editing = null;
        foreach ($tickets as $t) {
            if ((int) $t['id'] === $editId) {
                $editing = $t;
            }
        }

        return view('admin/tickets/index', [
            'title'   => 'Kategori tiket',
            'nav'     => 'tickets',
            'events'  => $events,
            'event'   => $event,
            'tickets' => $tickets,
            'editing' => $editing,
            'mode'    => $editing ? 'edit' : ($this->request->getGet('new') !== null || ($event && ! $tickets) ? 'new' : null),
        ]);
    }

    public function create()
    {
        $event = $this->managedEvent((int) $this->request->getPost('event_id'));
        if (! $this->validate($this->rules())) {
            return $this->back($event['id'], 'new')->withInput()->with('errors', $this->validator->getErrors());
        }
        $data = $this->payload();
        if ($err = $this->checkDates($data, $event)) {
            return $this->back($event['id'], 'new')->withInput()->with('errors', $err);
        }
        $data['event_id']     = $event['id'];
        $data['sold_qty']     = 0;
        $data['reserved_qty'] = 0;
        $data['is_active']    = 1;
        model(TicketCategoryModel::class)->insert($data);
        service('activity')->log('Tambah kategori tiket', $event['event_name'] . ' · ' . $data['ticket_name']);

        return redirect()->to(site_url('admin/tickets?event=' . $event['id']))->with('success', 'Kategori tiket "' . $data['ticket_name'] . '" ditambahkan.');
    }

    public function update(int $id)
    {
        $ticket = $this->ticket($id);
        $event  = $this->managedEvent((int) $ticket['event_id']);
        if (! $this->validate($this->rules())) {
            return $this->back($event['id'], 'edit=' . $id)->withInput()->with('errors', $this->validator->getErrors());
        }
        $data = $this->payload();
        if ($err = $this->checkDates($data, $event)) {
            return $this->back($event['id'], 'edit=' . $id)->withInput()->with('errors', $err);
        }

        // Kunci baris agar kuota tidak diturunkan di bawah tiket terjual + direservasi (PRD 8.4).
        $db = db_connect();
        $db->transStart();
        $row = $db->query('SELECT sold_qty, reserved_qty FROM ticket_categories WHERE id = ? FOR UPDATE', [$id])->getRowArray();
        $min = (int) $row['sold_qty'] + (int) $row['reserved_qty'];
        if ($data['quota'] < $min) {
            $db->transRollback();

            return $this->back($event['id'], 'edit=' . $id)->withInput()->with('errors', ['quota' => 'Kuota minimal ' . $min . ' (terjual + direservasi).']);
        }
        model(TicketCategoryModel::class)->update($id, $data);
        $db->transComplete();
        service('activity')->log('Ubah kategori tiket', $event['event_name'] . ' · ' . $data['ticket_name']);

        return redirect()->to(site_url('admin/tickets?event=' . $event['id']))->with('success', 'Kategori tiket diperbarui. Harga baru hanya berlaku untuk pemesanan berikutnya.');
    }

    public function toggle(int $id)
    {
        $ticket = $this->ticket($id);
        $this->managedEvent((int) $ticket['event_id']);
        $on = (int) $ticket['is_active'] === 1 ? 0 : 1;
        model(TicketCategoryModel::class)->update($id, ['is_active' => $on]);
        service('activity')->log($on ? 'Aktifkan tiket' : 'Nonaktifkan tiket', $ticket['ticket_name']);

        return redirect()->to(site_url('admin/tickets?event=' . $ticket['event_id']))->with('success', '"' . $ticket['ticket_name'] . '" ' . ($on ? 'diaktifkan' : 'dinonaktifkan') . '.');
    }

    private function ticket(int $id): array
    {
        $t = model(TicketCategoryModel::class)->find($id);
        if (! $t) {
            $this->notFound('Kategori tiket tidak ditemukan.');
        }

        return $t;
    }

    private function rules(): array
    {
        return [
            'ticket_name'   => ['label' => 'Nama kategori', 'rules' => 'required|max_length[100]'],
            'price'         => ['label' => 'Harga', 'rules' => 'required|numeric|greater_than_equal_to[0]|less_than_equal_to[100000000]'],
            'quota'         => ['label' => 'Kuota', 'rules' => 'required|is_natural_no_zero|less_than_equal_to[1000000]'],
            'max_per_order' => ['label' => 'Maks. per pesanan', 'rules' => 'required|is_natural_no_zero|less_than_equal_to[20]'],
            'sale_start'    => ['label' => 'Mulai dijual', 'rules' => 'required|valid_date'],
            'sale_end'      => ['label' => 'Akhir penjualan', 'rules' => 'required|valid_date'],
        ];
    }

    private function payload(): array
    {
        $p = $this->request->getPost();

        return [
            'ticket_name'   => trim($p['ticket_name']),
            'price'         => (float) $p['price'],
            'quota'         => (int) $p['quota'],
            'max_per_order' => (int) $p['max_per_order'],
            'sale_start'    => date('Y-m-d H:i:s', strtotime($p['sale_start'])),
            'sale_end'      => date('Y-m-d H:i:s', strtotime($p['sale_end'])),
        ];
    }

    private function checkDates(array $d, array $event): array
    {
        if ($d['sale_end'] <= $d['sale_start']) {
            return ['sale_end' => 'Harus setelah waktu mulai penjualan.'];
        }
        if ($d['sale_end'] > $event['event_date'] . ' ' . $event['end_time']) {
            return ['sale_end' => 'Penjualan harus berakhir sebelum acara selesai.'];
        }

        return [];
    }

    private function back(int $eventId, string $q)
    {
        return redirect()->to(site_url('admin/tickets?event=' . $eventId . '&' . $q));
    }
}
