<?php

namespace App\Controllers\Admin;

use App\Models\EventCategoryModel;
use App\Models\EventModel;
use App\Models\TicketCategoryModel;
use App\Models\UserModel;

/** FR-008..FR-015: pengelolaan acara (A2 Data Acara, A3 Form Acara). */
class EventController extends AdminController
{
    public function index()
    {
        $status = (string) ($this->request->getGet('status') ?: 'all');
        $q      = trim((string) $this->request->getGet('q'));
        $cat    = (int) $this->request->getGet('category');

        $counts = [];
        foreach (['all', 'published', 'draft', 'archived'] as $s) {
            $b = $this->scopedEvents();
            if ($s !== 'all') {
                $b->where('events.status', $s);
            }
            $counts[$s] = $b->countAllResults();
        }

        $model = $this->scopedEvents()->withDetails();
        if (in_array($status, ['published', 'draft', 'archived'], true)) {
            $model->where('events.status', $status);
        }
        if ($q !== '') {
            $model->groupStart()->like('events.event_name', $q)->orLike('events.city', $q)->orLike('users.organization', $q)->groupEnd();
        }
        if ($cat) {
            $model->where('events.category_id', $cat);
        }
        $events = $model->orderBy('events.event_date', 'DESC')->paginate(10);

        return view('admin/events/index', [
            'title'      => 'Acara',
            'nav'        => 'events',
            'events'     => $events,
            'pager'      => $model->pager,
            'counts'     => $counts,
            'status'     => $status,
            'q'          => $q,
            'cat'        => $cat,
            'categories' => model(EventCategoryModel::class)->orderBy('id')->findAll(),
        ]);
    }

    public function new()
    {
        return $this->form(null);
    }

    public function edit(int $id)
    {
        return $this->form($this->managedEvent($id));
    }

    public function create()
    {
        return $this->save(null);
    }

    public function update(int $id)
    {
        return $this->save($this->managedEvent($id));
    }

    /** Arsipkan (soft delete): disembunyikan dari pelanggan, histori transaksi tetap ada (FR-010). */
    public function delete(int $id)
    {
        $event = $this->managedEvent($id);
        model(EventModel::class)->update($id, ['status' => 'archived']);
        service('activity')->log('Arsipkan acara', $event['event_name']);

        return redirect()->back()->with('success', 'Acara "' . $event['event_name'] . '" diarsipkan.');
    }

    public function bulk()
    {
        $action = (string) $this->request->getPost('action');
        $ids    = array_map('intval', (array) $this->request->getPost('ids'));
        if (! in_array($action, ['publish', 'archive'], true) || $ids === []) {
            return redirect()->back()->with('error', 'Pilih acara dan aksi terlebih dahulu.');
        }
        $n = 0;
        foreach ($ids as $id) {
            $event = model(EventModel::class)->find($id);
            if (! $event || ! $this->canManageEvent($event)) {
                continue;
            }
            if ($action === 'publish' && $event['event_date'] < date('Y-m-d')) {
                continue;
            }
            model(EventModel::class)->update($id, ['status' => $action === 'publish' ? 'published' : 'archived']);
            $n++;
        }
        service('activity')->log($action === 'publish' ? 'Publikasi massal acara' : 'Arsip massal acara', $n . ' acara');

        return redirect()->back()->with('success', $n . ' acara ' . ($action === 'publish' ? 'dipublikasikan' : 'diarsipkan') . '.');
    }

    private function form(?array $event)
    {
        $organizers = user_role() === 'admin'
            ? model(UserModel::class)->withRole()->where('roles.role_name', 'organizer')->where('users.status', 'active')->orderBy('users.name')->findAll()
            : [];
        $tickets = $event ? model(TicketCategoryModel::class)->where('event_id', $event['id'])->findAll() : [];

        return view('admin/events/form', [
            'title'      => $event ? 'Edit acara' : 'Tambah acara',
            'nav'        => 'events',
            'event'      => $event,
            'categories' => model(EventCategoryModel::class)->orderBy('id')->findAll(),
            'organizers' => $organizers,
            'tickets'    => $tickets,
            'color'      => $event ? (model(EventCategoryModel::class)->find($event['category_id'])['color'] ?? '#172029') : '#172029',
        ]);
    }

    private function save(?array $event)
    {
        $rules = [
            'event_name'  => ['label' => 'Nama acara', 'rules' => 'required|min_length[5]|max_length[150]'],
            'category_id' => ['label' => 'Kategori acara', 'rules' => 'required|is_not_unique[event_categories.id]'],
            'description' => ['label' => 'Deskripsi', 'rules' => 'permit_empty|max_length[5000]'],
            'event_date'  => ['label' => 'Tanggal acara', 'rules' => 'required|valid_date[Y-m-d]'],
            'start_time'  => ['label' => 'Jam mulai', 'rules' => 'required|regex_match[/^\d{2}:\d{2}(:\d{2})?$/]'],
            'end_time'    => ['label' => 'Jam selesai', 'rules' => 'required|regex_match[/^\d{2}:\d{2}(:\d{2})?$/]'],
            'venue'       => ['label' => 'Nama venue', 'rules' => 'required|max_length[150]'],
            'city'        => ['label' => 'Kota', 'rules' => 'required|max_length[80]'],
            'address'     => ['label' => 'Alamat lengkap', 'rules' => 'required|max_length[500]'],
            'status'      => ['label' => 'Status publikasi', 'rules' => 'required|in_list[draft,published,archived]'],
        ];
        if (user_role() === 'admin') {
            $rules['organizer_id'] = ['label' => 'Penyelenggara', 'rules' => 'required|is_natural_no_zero'];
        }
        $poster = $this->request->getFile('poster');
        if ($poster && $poster->getError() !== UPLOAD_ERR_NO_FILE) {
            // Validasi MIME & ukuran, nama file acak (PRD 7.3).
            $rules['poster'] = ['label' => 'Poster', 'rules' => 'uploaded[poster]|max_size[poster,2048]|is_image[poster]|mime_in[poster,image/jpeg,image/png,image/webp]|ext_in[poster,jpg,jpeg,png,webp]'];
        }

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $data = $this->validator->getValidated();
        $errors = [];
        if (substr($data['end_time'], 0, 5) <= substr($data['start_time'], 0, 5)) {
            $errors['end_time'] = 'Harus setelah jam mulai.';
        }
        if (! $event && $data['event_date'] < date('Y-m-d')) {
            $errors['event_date'] = 'Tanggal acara tidak boleh di masa lalu.';
        }
        if ($data['status'] === 'published' && $data['event_date'] < date('Y-m-d') && (! $event || $event['status'] !== 'published')) {
            $errors['status'] = 'Acara yang sudah lewat tidak dapat dipublikasikan.';
        }
        $organizerId = user_role() === 'admin' ? (int) $data['organizer_id'] : user_id();
        if (user_role() === 'admin') {
            $org = model(UserModel::class)->withRole()->where('users.id', $organizerId)->first();
            if (! $org || $org['role_name'] !== 'organizer') {
                $errors['organizer_id'] = 'Penyelenggara tidak valid.';
            }
        }
        if ($errors) {
            return redirect()->back()->withInput()->with('errors', $errors);
        }

        $model  = model(EventModel::class);
        $values = [
            'organizer_id' => $organizerId,
            'category_id'  => (int) $data['category_id'],
            'event_name'   => trim($data['event_name']),
            'description'  => trim((string) ($data['description'] ?? '')),
            'event_date'   => $data['event_date'],
            'start_time'   => substr($data['start_time'], 0, 5) . ':00',
            'end_time'     => substr($data['end_time'], 0, 5) . ':00',
            'venue'        => trim($data['venue']),
            'city'         => trim($data['city']),
            'address'      => trim($data['address']),
            'status'       => $data['status'],
        ];
        if (! $event || $event['event_name'] !== $values['event_name']) {
            $values['slug'] = $model->uniqueSlug($values['event_name'], $event['id'] ?? null);
        }

        if ($poster && $poster->isValid() && ! $poster->hasMoved()) {
            $name = $poster->getRandomName();
            $poster->move(FCPATH . 'uploads/posters', $name);
            $values['poster'] = $name;
            if ($event && $event['poster'] && is_file(FCPATH . 'uploads/posters/' . $event['poster'])) {
                @unlink(FCPATH . 'uploads/posters/' . $event['poster']);
            }
        }

        if ($event) {
            $model->update($event['id'], $values);
            $id = (int) $event['id'];
            service('activity')->log('Ubah acara', $values['event_name']);
            $msg = 'Perubahan tersimpan.';
        } else {
            $id = (int) $model->insert($values);
            service('activity')->log('Tambah acara', $values['event_name']);
            $msg = 'Acara tersimpan. Lanjutkan dengan menambah kategori tiket.';

            return redirect()->to(site_url('admin/tickets?event=' . $id))->with('success', $msg);
        }

        return redirect()->to(site_url('admin/events/' . $id . '/edit'))->with('success', $msg);
    }
}
