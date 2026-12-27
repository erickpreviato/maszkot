<?php

namespace App\Filters;

use App\Libraries\AuthSession;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class SuperAdminFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (!AuthSession::isSuperAdmin()) {
            return redirect()->to('/super-admin/login')->with('error', 'Por favor, faça login como Administrador Geral.');
        }

        // Verify user is still active in DB
        $db = \Config\Database::connect();
        $user = $db->table('users')
            ->where('id', AuthSession::superAdmin('user_id'))
            ->where('role', 'superadmin')
            ->where('status', 'active')
            ->where('deleted_at', null)
            ->get()
            ->getRow();

        if (!$user) {
            AuthSession::logoutSuperAdmin();
            return redirect()->to('/super-admin/login')->with('error', 'Sua conta administrativa está inativa.');
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // Do nothing
    }
}
