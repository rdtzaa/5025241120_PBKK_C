<?php
namespace App\Filters;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
class AuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (!session('user_id')) {
            return redirect()->to('/login')->with('error', 'Silakan masuk terlebih dahulu.');
        }
        if ($arguments && !in_array(session('role'), $arguments, true)) {
            return service('response')->setStatusCode(403)->setBody('Akses ditolak.');
        }
    }
    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null) {}
}
