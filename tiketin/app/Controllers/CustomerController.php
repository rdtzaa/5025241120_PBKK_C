<?php

namespace App\Controllers;

use App\Models\ActivityLogModel;
use App\Models\UserModel;

/** Profil pelanggan: data akun, ubah password, riwayat aktivitas (PRD 9.2). */
class CustomerController extends BaseController
{
    public function index()
    {
        return redirect()->to(site_url('customer/tickets'));
    }

    public function profile()
    {
        $tab = (string) ($this->request->getGet('tab') ?: 'account');

        return view('customer/profile', [
            'title'   => 'Profil',
            'active'  => 'profile',
            'surface' => true,
            'tab'     => in_array($tab, ['account', 'password', 'activity'], true) ? $tab : 'account',
            'user'    => current_user(),
            'logs'    => model(ActivityLogModel::class)->where('user_id', user_id())->orderBy('id', 'DESC')->findAll(30),
        ]);
    }

    public function updateProfile()
    {
        $rules = [
            'name'  => ['label' => 'Nama lengkap', 'rules' => 'required|min_length[3]|max_length[100]'],
            'phone' => ['label' => 'No. HP', 'rules' => 'required|regex_match[/^[0-9+ ]{9,20}$/]'],
        ];
        if (! $this->validate($rules, ['phone' => ['regex_match' => 'Nomor HP tidak valid.']])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        model(UserModel::class)->update(user_id(), [
            'name'  => trim((string) $this->request->getPost('name')),
            'phone' => trim((string) $this->request->getPost('phone')),
        ]);
        service('activity')->log('Memperbarui profil');

        return redirect()->to(site_url('customer/profile'))->with('success', 'Tersimpan. Data ini dipakai untuk mengisi otomatis form pemesanan.');
    }

    public function updatePassword()
    {
        $rules = [
            'current_password' => ['label' => 'Password saat ini', 'rules' => 'required'],
            'password'         => ['label' => 'Password baru', 'rules' => AuthController::PASSWORD_RULE],
            'password_confirm' => ['label' => 'Ulangi password baru', 'rules' => 'required|matches[password]'],
        ];
        $back = redirect()->to(site_url('customer/profile?tab=password'));
        if (! $this->validate($rules, ['password' => ['regex_match' => 'Password harus kombinasi huruf dan angka.'], 'password_confirm' => ['matches' => 'Password belum sama.']])) {
            return $back->with('errors', $this->validator->getErrors());
        }

        $user = model(UserModel::class)->find(user_id());
        if (! password_verify((string) $this->request->getPost('current_password'), $user['password'])) {
            return $back->with('errors', ['current_password' => 'Password saat ini salah.']);
        }

        model(UserModel::class)->update(user_id(), ['password' => password_hash((string) $this->request->getPost('password'), PASSWORD_DEFAULT)]);
        session()->regenerate(true);
        service('activity')->log('Password diubah');

        return $back->with('success', 'Password berhasil diperbarui.');
    }
}
