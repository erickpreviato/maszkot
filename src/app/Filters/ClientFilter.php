<?php

namespace App\Filters;

use App\Libraries\AuthSession;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class ClientFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (!AuthSession::isClient()) {
            return redirect()->to('/meu-pet/login')->with('error', 'Por favor, faça login com sua conta de Tutor.');
        }

        $db = \Config\Database::connect();
        $client = $db->table('clients')
            ->where('id', AuthSession::client('client_id'))
            ->where('deleted_at', null)
            ->get()
            ->getRow();

        if (!$client) {
            AuthSession::logoutClient();
            return redirect()->to('/meu-pet/login')->with('error', 'Conta não encontrada ou desativada.');
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // Do nothing
    }
}
