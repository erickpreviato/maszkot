<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class BusinessFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $session = session();
        if (!$session->get('is_logged_in') || !in_array($session->get('role'), ['admin', 'employee'])) {
            return redirect()->to('/business/login')->with('error', 'Por favor, faça login com sua conta do Estabelecimento.');
        }

        // Verify if tenant is active
        $db = \Config\Database::connect();
        $tenant = $db->table('tenants')->where('id', $session->get('tenant_id'))->get()->getRow();
        if (!$tenant || $tenant->status !== 'active') {
            $session->destroy();
            $msg = $tenant && $tenant->status === 'suspended' 
                ? 'Este estabelecimento está temporariamente suspenso por pendências financeiras. Entre em contato com o suporte.'
                : 'Este estabelecimento está desativado. Entre em contato com o suporte.';
            return redirect()->to('/business/login')->with('error', $msg);
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // Do nothing
    }
}
