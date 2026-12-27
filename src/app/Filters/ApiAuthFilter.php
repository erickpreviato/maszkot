<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Bearer Token authentication filter for App-Ready REST API (/api/v1/*).
 */
class ApiAuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $authHeader = $request->getHeaderLine('Authorization');
        if (!preg_match('/^Bearer\s+([a-f0-9]{64})$/i', trim($authHeader), $m)) {
            return \Config\Services::response()
                ->setStatusCode(401)
                ->setJSON(['error' => 'Token de autenticação ausente ou inválido.']);
        }

        $tokenHash = hash('sha256', $m[1]);
        $db = \Config\Database::connect();
        $row = $db->table('api_tokens')
            ->where('token_hash', $tokenHash)
            ->where('revoked_at', null)
            ->where('expires_at >=', date('Y-m-d H:i:s'))
            ->get()
            ->getRow();

        if (!$row) {
            return \Config\Services::response()
                ->setStatusCode(401)
                ->setJSON(['error' => 'Sessão API expirada ou revogada. Faça login novamente.']);
        }

        $client = $db->table('clients')
            ->where('id', $row->client_id)
            ->where('deleted_at', null)
            ->get()
            ->getRow();

        if (!$client) {
            return \Config\Services::response()
                ->setStatusCode(401)
                ->setJSON(['error' => 'Conta de tutor inativa ou removida.']);
        }

        $db->table('api_tokens')->where('id', $row->id)->update([
            'last_used_at' => date('Y-m-d H:i:s'),
        ]);

        // Store authenticated API client in request attribute/global registry for controller access
        $_SERVER['MASZKOT_API_CLIENT_ID'] = (int) $client->id;
        $_SERVER['MASZKOT_API_TOKEN_ID'] = (int) $row->id;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // Do nothing
    }
}
