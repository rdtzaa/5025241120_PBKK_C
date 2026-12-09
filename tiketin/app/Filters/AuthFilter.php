<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/** Wajib login dan akun masih aktif. */
class AuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $user = current_user();

        if (! $user || $user['status'] !== 'active' || ! empty($user['deleted_at'])) {
            if ($user) {
                session()->destroy();
            }
            if (strtolower($request->getMethod()) === 'get') {
                $query = $request->getUri()->getQuery();
                session()->set('redirect_after_login', uri_string() . ($query ? '?' . $query : ''));
            } else {
                // Mis. tamu menekan "Pesan sekarang": kembalikan ke halaman sebelumnya setelah login.
                $prev = previous_url(true);
                $path = trim($prev->getPath(), '/');
                if (str_starts_with($path, 'events/')) {
                    session()->set('redirect_after_login', $path);
                }
            }

            return redirect()->to(site_url('login'))->with('warning', $user ? 'Akun kamu dinonaktifkan. Hubungi admin.' : 'Silakan masuk terlebih dahulu.');
        }

        // Sinkronkan peran di sesi bila diubah admin.
        if (session('role') !== $user['role_name']) {
            session()->set('role', $user['role_name']);
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
