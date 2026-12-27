<?php

namespace App\Libraries;

class AuditLogger
{
    public static function log(string $actorType, ?int $actorId, ?int $tenantId, string $action, ?string $details = null): void
    {
        try {
            $db = \Config\Database::connect();
            $req = \Config\Services::request();
            $db->table('audit_logs')->insert([
                'actor_type' => $actorType,
                'actor_id'   => $actorId,
                'tenant_id'  => $tenantId,
                'action'     => $action,
                'details'    => $details,
                'ip_address' => method_exists($req, 'getIPAddress') ? (string) $req->getIPAddress() : null,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'AuditLogger error: ' . $e->getMessage());
        }
    }
}
