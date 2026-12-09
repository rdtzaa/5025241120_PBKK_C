<?php

namespace App\Controllers\Admin;

use App\Controllers\AuthController;
use App\Models\EventModel;
use App\Models\EventOfficerModel;
use App\Models\RoleModel;
use App\Models\UserModel;

/** FR-005..FR-007: manajemen pengguna & peran (khusus Super Admin, A7). */
class UserController extends AdminController
{
    private const ROLES = ['admin', 'organizer', 'officer', 'customer'];

    public function index()
    {
        $role = (string) $this->request->getGet('role');
        $q    = trim((string) $this->request->getGet('q'));

        $build = function () use ($q) {
            $m = model(UserModel::class, false)->withRole();
            if ($q !== '') {
                $m->groupStart()->like('users.name', $q)->orLike('users.email', $q)->orLike('users.organization', $q)->groupEnd();
            }

            return $m;
        };
        $counts = ['' => $build()->countAllResults()];
        foreach (self::ROLES as $r) {
            $counts[$r] = $build()->where('roles.role_name', $r)->countAllResults();
        }
        $m = $build();
        if (in_array($role, self::ROLES, true)) {
            $m->where('roles.role_name', $role);
        }
        $users = $m->orderBy('roles.id')->orderBy('users.name')->paginate(15);

        $assign = [];
        if ($ids = array_column($users, 'id')) {
            $rows = model(EventOfficerModel::class)->select('event_officers.officer_id, events.event_name')
                ->join('events', 'events.id = event_officers.event_id')->whereIn('event_officers.officer_id', $ids)->findAll();
            foreach ($rows as $r) {
                $assign[$r['officer_id']][] = $r['event_name'];
            }
        }

        $editing = null;
        if ($id = (int) $this->request->getGet('edit')) {
            $editing = model(UserModel::class)->withRole()->where('users.id', $id)->first();
            if ($editing) {
                $editing['events'] = array_map('intval', array_column(model(EventOfficerModel::class)->where('officer_id', $id)->findAll(), 'event_id'));
            }
        }

        return view('admin/users/index', [
            'title'   => 'Pengguna',
            'nav'     => 'users',
            'users'   => $users,
            'pager'   => $m->pager,
            'counts'  => $counts,
            'role'    => $role,
            'q'       => $q,
            'roles'   => model(RoleModel::class)->orderBy('id')->findAll(),
            'assign'  => $assign,
            'editing' => $editing,
            'events'  => model(EventModel::class)->select('id, event_name, event_date, status')->where('status !=', 'archived')->orderBy('event_date')->findAll(),
            'openNew' => $this->request->getGet('new') !== null,
        ]);
    }

    public function create()
    {
        $rules             = $this->rules();
        $rules['email']['rules'] .= '|is_unique[users.email]';
        $rules['password'] = ['label' => 'Password', 'rules' => AuthController::PASSWORD_RULE, 'errors' => ['regex_match' => 'Password minimal 8 karakter, kombinasi huruf dan angka.', 'min_length' => 'Password minimal 8 karakter.']];
        if (! $this->validate($rules)) {
            return redirect()->to(site_url('admin/users?new'))->withInput()->with('errors', $this->validator->getErrors());
        }
        $p    = $this->request->getPost();
        $role = model(RoleModel::class)->where('role_name', $p['role'])->first();
        $id   = model(UserModel::class)->insert([
            'role_id'      => $role['id'],
            'name'         => trim($p['name']),
            'email'        => strtolower(trim($p['email'])),
            'password'     => password_hash($p['password'], PASSWORD_DEFAULT),
            'phone'        => trim((string) ($p['phone'] ?? '')) ?: null,
            'organization' => trim((string) ($p['organization'] ?? '')) ?: null,
            'status'       => 'active',
        ]);
        $this->syncEvents((int) $id, $p['role'], (array) ($p['events'] ?? []));
        service('activity')->log('Tambah pengguna', $p['email'] . ' (' . $p['role'] . ')');

        return redirect()->to(site_url('admin/users'))->with('success', 'Pengguna ' . $p['name'] . ' ditambahkan.');
    }

    public function update(int $id)
    {
        $user = model(UserModel::class)->withRole()->where('users.id', $id)->first();
        if (! $user) {
            $this->notFound('Pengguna tidak ditemukan.');
        }
        $rules           = $this->rules();
        $rules['email']['rules'] .= '|is_unique[users.email,id,' . $id . ']';
        if ((string) $this->request->getPost('password') !== '') {
            $rules['password'] = ['label' => 'Password baru', 'rules' => AuthController::PASSWORD_RULE, 'errors' => ['regex_match' => 'Password minimal 8 karakter, kombinasi huruf dan angka.', 'min_length' => 'Password minimal 8 karakter.']];
        }
        if (! $this->validate($rules)) {
            return redirect()->to(site_url('admin/users?edit=' . $id))->withInput()->with('errors', $this->validator->getErrors());
        }
        $p = $this->request->getPost();
        if ($id === user_id() && $p['role'] !== 'admin') {
            return redirect()->to(site_url('admin/users?edit=' . $id))->withInput()->with('errors', ['role' => 'Anda tidak dapat mengubah peran akun sendiri.']);
        }
        $role = model(RoleModel::class)->where('role_name', $p['role'])->first();
        $data = [
            'role_id'      => $role['id'],
            'name'         => trim($p['name']),
            'email'        => strtolower(trim($p['email'])),
            'phone'        => trim((string) ($p['phone'] ?? '')) ?: null,
            'organization' => trim((string) ($p['organization'] ?? '')) ?: null,
        ];
        if (! empty($p['password'])) {
            $data['password'] = password_hash($p['password'], PASSWORD_DEFAULT);
        }
        model(UserModel::class)->update($id, $data);
        $this->syncEvents($id, $p['role'], (array) ($p['events'] ?? []));
        service('activity')->log(! empty($p['password']) ? 'Reset password pengguna' : 'Ubah pengguna', $data['email']);

        return redirect()->to(site_url('admin/users'))->with('success', 'Data ' . $data['name'] . ' diperbarui' . (! empty($p['password']) ? ' dan password direset' : '') . '.');
    }

    public function toggle(int $id)
    {
        $user = model(UserModel::class)->find($id);
        if (! $user) {
            $this->notFound();
        }
        if ($id === user_id()) {
            return redirect()->back()->with('error', 'Anda tidak dapat menonaktifkan akun sendiri.');
        }
        $status = $user['status'] === 'active' ? 'inactive' : 'active';
        model(UserModel::class)->update($id, ['status' => $status]);
        service('activity')->log($status === 'active' ? 'Aktifkan pengguna' : 'Nonaktifkan pengguna', $user['email']);

        return redirect()->back()->with('success', $user['name'] . ' ' . ($status === 'active' ? 'diaktifkan' : 'dinonaktifkan — tidak dapat login') . '.');
    }

    private function rules(): array
    {
        return [
            'name'         => ['label' => 'Nama lengkap', 'rules' => 'required|min_length[3]|max_length[100]'],
            'email'        => ['label' => 'Email', 'rules' => 'required|valid_email|max_length[150]'],
            'role'         => ['label' => 'Peran', 'rules' => 'required|in_list[' . implode(',', self::ROLES) . ']'],
            'phone'        => ['label' => 'Nomor HP', 'rules' => 'permit_empty|regex_match[/^\+?[0-9 \-]{8,20}$/]'],
            'organization' => ['label' => 'Organisasi', 'rules' => 'permit_empty|max_length[150]'],
        ];
    }

    /** Penugasan petugas ke acara (event_officers). */
    private function syncEvents(int $userId, string $role, array $eventIds): void
    {
        $model = model(EventOfficerModel::class);
        $model->where('officer_id', $userId)->delete();
        if ($role !== 'officer') {
            return;
        }
        foreach (array_unique(array_map('intval', $eventIds)) as $eid) {
            if ($eid > 0 && model(EventModel::class)->find($eid)) {
                $model->insert(['event_id' => $eid, 'officer_id' => $userId, 'assigned_at' => date('Y-m-d H:i:s')]);
            }
        }
    }
}
