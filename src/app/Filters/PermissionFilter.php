<?php

namespace App\Filters;

use App\Libraries\Rbac;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class PermissionFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (empty($arguments)) {
            return;
        }

        $requiredPermission = (string) $arguments[0];
        if (!Rbac::can($requiredPermission)) {
            return redirect()->to('/business/dashboard')
                ->with('error', 'Você não tem permissão para acessar este módulo. Solicite acesso ao administrador do estabelecimento.');
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // Do nothing
    }
}
