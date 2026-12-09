<?php

namespace App\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

/**
 * @property IncomingRequest $request
 */
abstract class BaseController extends Controller
{
    protected $helpers = ['url', 'form', 'text', 'auth', 'ui'];

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
    }

    protected function notFound(string $message = 'Halaman tidak ditemukan.'): never
    {
        throw PageNotFoundException::forPageNotFound($message);
    }

    /** ID organizer bila yang login adalah organizer (untuk membatasi data), selain itu null. */
    protected function organizerScope(): ?int
    {
        return user_role() === 'organizer' ? user_id() : null;
    }

    /** Otorisasi kepemilikan acara: admin semua, organizer hanya acaranya sendiri. */
    protected function canManageEvent(array $event): bool
    {
        return user_role() === 'admin'
            || (user_role() === 'organizer' && (int) $event['organizer_id'] === user_id());
    }
}
