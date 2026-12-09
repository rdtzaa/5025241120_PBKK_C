<?php

namespace App\Controllers\Admin;

use App\Models\ActivityLogModel;

/** Pengaturan aplikasi + log aktivitas (PRD 7.3, khusus Super Admin). */
class SettingController extends AdminController
{
    public function index()
    {
        $logs = model(ActivityLogModel::class)
            ->select('activity_logs.*, users.name AS user_name')
            ->join('users', 'users.id = activity_logs.user_id', 'left')
            ->orderBy('activity_logs.id', 'DESC');

        return view('admin/settings/index', [
            'title'    => 'Pengaturan',
            'nav'      => 'settings',
            's'        => service('settings')->all(),
            'logs'     => $logs->paginate(15),
            'pager'    => $logs->pager,
            'sandbox'  => \App\Services\PaymentService::sandbox(),
            'mailOk'   => service('mailer')->configured(),
        ]);
    }

    public function update()
    {
        $rules = [
            'app_name'                => ['label' => 'Nama aplikasi', 'rules' => 'required|max_length[40]'],
            'admin_fee'               => ['label' => 'Biaya admin', 'rules' => 'required|is_natural|less_than_equal_to[1000000]'],
            'payment_timeout_minutes' => ['label' => 'Batas waktu pembayaran', 'rules' => 'required|is_natural_no_zero|greater_than_equal_to[5]|less_than_equal_to[1440]'],
            'max_tickets_per_order'   => ['label' => 'Maks. tiket per pesanan', 'rules' => 'required|is_natural_no_zero|less_than_equal_to[50]'],
            'support_email'           => ['label' => 'Email bantuan', 'rules' => 'required|valid_email'],
        ];
        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        foreach ($this->validator->getValidated() as $k => $v) {
            service('settings')->set($k, trim((string) $v));
        }
        service('activity')->log('Ubah pengaturan', 'Biaya admin ' . $this->request->getPost('admin_fee') . ', timeout ' . $this->request->getPost('payment_timeout_minutes') . ' menit');

        return redirect()->to(site_url('admin/settings'))->with('success', 'Pengaturan tersimpan. Berlaku untuk pemesanan berikutnya.');
    }
}
