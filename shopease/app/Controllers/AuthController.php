<?php

namespace App\Controllers;

use App\Models\UserModel;
use CodeIgniter\Database\Exceptions\DatabaseException;

class AuthController extends ShopController
{
    public function register()
    {
        return $this->page('auth', 'Daftar');
    }

    public function store()
    {
        $profile = [];
        foreach (['name', 'email', 'phone', 'address'] as $field) {
            $value = $this->request->getPost($field);
            $profile[$field] = is_string($value) ? trim($value) : '';
        }
        $profile['email'] = strtolower($profile['email']);
        $password = $this->request->getPost('password');
        $input = $profile + [
            'password' => $password,
            'password_confirm' => $this->request->getPost('password_confirm'),
        ];
        $rules = [
            'name' => 'required|min_length[3]|max_length[100]',
            'email' => 'required|valid_email|max_length[100]|is_unique[users.email]',
            'phone' => 'permit_empty|max_length[20]',
            'address' => 'permit_empty|max_length[1000]',
            'password' => 'required|string|min_length[8]',
            'password_confirm' => 'required|matches[password]',
        ];
        $messages = [
            'name' => array_fill_keys(['required', 'min_length', 'max_length'], 'Isi nama lengkap dengan 3–100 karakter.'),
            'email' => ['required' => 'Isi alamat email.', 'valid_email' => 'Format email tidak valid.', 'max_length' => 'Email maksimal 100 karakter.', 'is_unique' => 'Email sudah terdaftar.'],
            'phone' => ['max_length' => 'Nomor telepon maksimal 20 karakter.'],
            'address' => ['max_length' => 'Alamat maksimal 1.000 karakter.'],
            'password' => ['required' => 'Isi kata sandi.', 'min_length' => 'Kata sandi minimal 8 karakter.'],
            'password_confirm' => ['required' => 'Ulangi kata sandi.', 'matches' => 'Konfirmasi kata sandi berbeda.'],
        ];
        $errors = $this->validateData($input, $rules, $messages) ? [] : $this->validator->getErrors();
        if (is_string($password) && (strlen($password) > 72 || str_contains($password, "\0"))) {
            $errors['password'] = 'Kata sandi maksimal 72 byte dan tidak boleh memuat karakter NUL.';
        }
        if ($errors) {
            return $this->page('auth', 'Daftar', ['values' => $profile, 'errors' => $errors]);
        }

        try {
            model(UserModel::class)->insert($profile + [
                'password' => password_hash($password, PASSWORD_DEFAULT),
                'role' => 'customer',
            ]);
        } catch (DatabaseException $e) {
            if ((int) $e->getCode() !== 1062) {
                throw $e;
            }
            return $this->page('auth', 'Daftar', ['values' => $profile, 'errors' => ['email' => 'Email sudah terdaftar.']]);
        }

        return redirect()->to('/login')->with('message', 'Akun dibuat. Silakan masuk.');
    }

    public function login()
    {
        return $this->page('auth', 'Masuk');
    }

    public function authenticate()
    {
        $email = $this->request->getPost('email');
        $email = is_string($email) ? strtolower(trim($email)) : '';
        $password = $this->request->getPost('password');
        $values = ['email' => $email];
        $throttler = service('throttler');
        $key = 'login-' . hash('sha256', $this->request->getIPAddress() . '|' . $email);
        if (!$throttler->check($key, 5, 60)) {
            return $this->response->setStatusCode(429)->setHeader('Retry-After', (string) $throttler->getTokenTime())
                ->setBody($this->page('auth', 'Masuk', ['values' => $values, 'errors' => ['Terlalu banyak percobaan. Coba lagi sebentar.']]));
        }

        if (!$this->validateData($values, ['email' => 'required|valid_email|max_length[100]']) || !is_string($password) || $password === '' || str_contains($password, "\0")) {
            return $this->page('auth', 'Masuk', ['values' => $values, 'errors' => ['Isi email yang valid dan kata sandi.']]);
        }
        $user = model(UserModel::class)->where('email', $email)->first();
        if (!$user || !password_verify($password, $user['password'])) {
            return $this->page('auth', 'Masuk', ['values' => $values, 'errors' => ['Email atau kata sandi salah.']]);
        }

        $throttler->remove($key);
        session()->regenerate(true);
        session()->set([
            'isLoggedIn' => true,
            'user_id' => $user['id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'role' => $user['role'],
        ]);
        return redirect()->to(match ($user['role']) {
            'admin' => '/admin/dashboard',
            'operator' => '/admin/orders',
            default => '/',
        });
    }

    public function logout()
    {
        session()->destroy();
        return redirect()->to('/login');
    }
}
