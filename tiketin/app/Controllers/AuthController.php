<?php

namespace App\Controllers;

use App\Models\PasswordResetModel;
use App\Models\RoleModel;
use App\Models\UserModel;

/** FR-001..FR-004: registrasi, login, logout, lupa & reset password. */
class AuthController extends BaseController
{
    public const PASSWORD_RULE = 'required|min_length[8]|max_length[72]|regex_match[/^(?=.*[A-Za-z])(?=.*\d).+$/]';

    public function login()
    {
        return view('auth/auth', ['title' => 'Masuk', 'mode' => 'login']);
    }

    public function register()
    {
        return view('auth/auth', ['title' => 'Daftar', 'mode' => 'register']);
    }

    public function forgot()
    {
        return view('auth/auth', ['title' => 'Lupa password', 'mode' => 'forgot']);
    }

    public function reset(string $token)
    {
        if (! $this->findReset($token)) {
            return redirect()->to('forgot-password')->with('error', 'Tautan reset tidak valid atau sudah kedaluwarsa. Minta tautan baru.');
        }

        return view('auth/auth', ['title' => 'Buat password baru', 'mode' => 'reset', 'token' => $token]);
    }

    public function processLogin()
    {
        // Batasi percobaan login: 5 kali per menit per IP.
        $throttler = service('throttler');
        if ($throttler->check('login-' . md5($this->request->getIPAddress()), 5, MINUTE) === false) {
            return redirect()->back()->withInput()->with('error', 'Terlalu banyak percobaan. Coba lagi dalam ' . $throttler->getTokenTime() . ' detik.');
        }

        $rules = [
            'email'    => ['label' => 'Email', 'rules' => 'required|valid_email|max_length[150]'],
            'password' => ['label' => 'Password', 'rules' => 'required|max_length[72]'],
        ];
        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $user = model(UserModel::class)->findByEmail((string) $this->request->getPost('email'));
        if (! $user || ! password_verify((string) $this->request->getPost('password'), $user['password'])) {
            service('activity')->log('Login gagal', 'Email: ' . mb_substr((string) $this->request->getPost('email'), 0, 100), $user['id'] ?? null);

            return redirect()->back()->withInput()->with('error', 'Email atau password salah.');
        }
        if ($user['status'] !== 'active') {
            return redirect()->back()->withInput()->with('error', 'Akun kamu dinonaktifkan. Hubungi admin.');
        }

        if (password_needs_rehash($user['password'], PASSWORD_DEFAULT)) {
            model(UserModel::class)->update($user['id'], ['password' => password_hash((string) $this->request->getPost('password'), PASSWORD_DEFAULT)]);
        }

        $this->startSession($user);

        $target = session('redirect_after_login');
        session()->remove('redirect_after_login');

        return redirect()->to($target && $user['role_name'] === 'customer' ? site_url(ltrim($target, '/')) : role_home($user['role_name']))
            ->with('success', 'Selamat datang kembali, ' . explode(' ', $user['name'])[0] . '!');
    }

    public function processRegister()
    {
        $rules = [
            'name'             => ['label' => 'Nama lengkap', 'rules' => 'required|min_length[3]|max_length[100]'],
            'email'            => ['label' => 'Email', 'rules' => 'required|valid_email|max_length[150]|is_unique[users.email]'],
            'phone'            => ['label' => 'No. HP', 'rules' => 'required|regex_match[/^[0-9+ ]{9,20}$/]'],
            'password'         => ['label' => 'Password', 'rules' => self::PASSWORD_RULE],
            'password_confirm' => ['label' => 'Konfirmasi password', 'rules' => 'required|matches[password]'],
            'terms'            => ['label' => 'Syarat & Ketentuan', 'rules' => 'required'],
        ];
        $messages = [
            'password'         => ['regex_match' => 'Password harus kombinasi huruf dan angka.'],
            'password_confirm' => ['matches' => 'Password belum sama.'],
            'email'            => ['is_unique' => 'Email ini sudah terdaftar. Silakan masuk.'],
            'terms'            => ['required' => 'Kamu perlu menyetujui Syarat & Ketentuan.'],
            'phone'            => ['regex_match' => 'Nomor HP tidak valid.'],
        ];
        if (! $this->validate($rules, $messages)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $users = model(UserModel::class);
        $id    = $users->insert([
            'role_id'  => model(RoleModel::class)->idByName('customer'),
            'name'     => trim((string) $this->request->getPost('name')),
            'email'    => strtolower(trim((string) $this->request->getPost('email'))),
            'phone'    => trim((string) $this->request->getPost('phone')),
            'password' => password_hash((string) $this->request->getPost('password'), PASSWORD_DEFAULT),
            'status'   => 'active',
        ]);
        service('activity')->log('Registrasi akun', 'Akun customer baru', (int) $id);

        $this->startSession($users->withRole()->where('users.id', $id)->first());

        return redirect()->to(site_url('/'))->with('success', 'Akun berhasil dibuat. Selamat datang di TIKETIN!');
    }

    public function processForgot()
    {
        if (! $this->validate(['email' => ['label' => 'Email', 'rules' => 'required|valid_email']])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $email = strtolower(trim((string) $this->request->getPost('email')));
        $user  = model(UserModel::class)->findByEmail($email);
        $link  = null;

        if ($user && $user['status'] === 'active') {
            $token = bin2hex(random_bytes(32));
            model(PasswordResetModel::class)->insert([
                'email'      => $email,
                'token_hash' => hash('sha256', $token),
                'expires_at' => date('Y-m-d H:i:s', time() + 3600),
            ]);
            $link = site_url('reset-password/' . $token);
            $sent = service('mailer')->send($email, 'Reset password TIKETIN', view('emails/reset', ['name' => $user['name'], 'link' => $link]));
            service('activity')->log('Minta reset password', null, (int) $user['id']);
            if ($sent) {
                $link = null;
            }
        }

        $flash = redirect()->back()->with('success', 'Jika email terdaftar, tautan reset sudah dikirim. Cek kotak masuk email kamu.');
        // Mode pengembangan tanpa SMTP: tampilkan tautan agar alur tetap bisa diuji.
        if ($link && ENVIRONMENT !== 'production') {
            $flash->with('dev_link', $link);
        }

        return $flash;
    }

    public function processReset()
    {
        $token = (string) $this->request->getPost('token');
        $reset = $this->findReset($token);
        if (! $reset) {
            return redirect()->to('forgot-password')->with('error', 'Tautan reset tidak valid atau sudah kedaluwarsa.');
        }

        $rules = [
            'password'         => ['label' => 'Password baru', 'rules' => self::PASSWORD_RULE],
            'password_confirm' => ['label' => 'Konfirmasi password', 'rules' => 'required|matches[password]'],
        ];
        if (! $this->validate($rules, ['password' => ['regex_match' => 'Password harus kombinasi huruf dan angka.'], 'password_confirm' => ['matches' => 'Password belum sama.']])) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }

        $user = model(UserModel::class)->findByEmail($reset['email']);
        model(UserModel::class)->update($user['id'], ['password' => password_hash((string) $this->request->getPost('password'), PASSWORD_DEFAULT)]);
        model(PasswordResetModel::class)->where('email', $reset['email'])->where('used_at', null)->set(['used_at' => date('Y-m-d H:i:s')])->update();
        service('activity')->log('Password direset', 'Lewat tautan email', (int) $user['id']);

        return redirect()->to('login')->with('success', 'Password berhasil diubah. Silakan masuk dengan password baru.');
    }

    public function logout()
    {
        if (user_id()) {
            service('activity')->log('Logout');
        }
        session()->destroy();

        return redirect()->to(site_url('login'))->with('success', 'Kamu sudah keluar.');
    }

    private function startSession(array $user): void
    {
        session()->regenerate(true);
        session()->set([
            'user_id' => (int) $user['id'],
            'role'    => $user['role_name'],
        ]);
        model(UserModel::class)->update($user['id'], ['last_login_at' => date('Y-m-d H:i:s')]);
        service('activity')->log('Login', null, (int) $user['id']);
    }

    private function findReset(string $token): ?array
    {
        if (! preg_match('/^[a-f0-9]{64}$/', $token)) {
            return null;
        }

        return model(PasswordResetModel::class)
            ->where('token_hash', hash('sha256', $token))
            ->where('used_at', null)
            ->where('expires_at >', date('Y-m-d H:i:s'))
            ->first();
    }
}
