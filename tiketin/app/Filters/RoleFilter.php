<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Role-Based Access Control (FR-006). Pemakaian: 'role:admin,organizer'.
 * Jalankan setelah filter 'auth'.
 */
class RoleFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $user = current_user();
        if (! $user) {
            return redirect()->to(site_url('login'));
        }
        $allowed = (array) $arguments;
        if ($allowed !== [] && ! in_array($user['role_name'], $allowed, true)) {
            return service('response')
                ->setStatusCode(403)
                ->setBody(view('errors/forbidden'));
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
