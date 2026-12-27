<?php

namespace App\Libraries;

/**
 * Persistent Notification Service (DB-backed notification_logs).
 * - Email is the active default channel right now.
 * - Evolution API (WhatsApp) connector is ready & plug-and-play once enabled by the tenant.
 */
class NotificationService
{
    public static function notifyClient(
        int $tenantId,
        int $clientId,
        string $subject,
        string $message,
        string $category = 'general',
        ?string $ctaUrl = null,
        ?string $ctaLabel = null
    ): void {
        $db = \Config\Database::connect();
        $client = $db->table('clients')->where('id', $clientId)->where('deleted_at', null)->get()->getRow();
        if (!$client) {
            return;
        }

        $settings = $db->table('tenant_notification_settings')
            ->where('tenant_id', $tenantId)
            ->get()
            ->getRow();

        $emailEnabled = $settings ? ((int) $settings->email_enabled === 1) : true;
        $waEnabled = $settings && ((int) $settings->whatsapp_enabled === 1)
            && !empty($settings->evolution_url)
            && !empty($settings->evolution_instance)
            && !empty($settings->evolution_api_key_encrypted);

        // 1. Primary Channel: Enqueue co-branded email in email_queue (cron delivers every 1 min)
        if ($emailEnabled && !empty($client->email)) {
            $queueId = EmailQueueService::enqueue([
                'tenant_id' => $tenantId,
                'client_id' => $clientId,
                'priority'  => 'normal',
                'category'  => $category,
                'to_email'  => (string) $client->email,
                'to_name'   => (string) $client->name,
                'subject'   => $subject,
                'body_text' => $message,
                'cta_url'   => $ctaUrl,
                'cta_label' => $ctaLabel,
            ]);

            $now = date('Y-m-d H:i:s');
            $db->table('notification_logs')->insert([
                'tenant_id'     => $tenantId,
                'client_id'     => $clientId,
                'channel'       => 'email',
                'recipient'     => (string) $client->email,
                'subject'       => $subject,
                'message'       => $message,
                'status'        => $queueId > 0 ? 'queued' : 'failed',
                'error_message' => null,
                'sent_at'       => $now,
                'created_at'    => $now,
            ]);
        }

        // 2. Optional Future Channel: Evolution API WhatsApp (only fires when configured & enabled)
        if ($waEnabled && !empty($client->phone)) {
            $apiKey = CryptoHelper::decrypt($settings->evolution_api_key_encrypted);
            if ($apiKey) {
                self::sendEvolutionWhatsapp(
                    $tenantId,
                    $clientId,
                    (string) $client->phone,
                    $message,
                    rtrim((string) $settings->evolution_url, '/'),
                    (string) $settings->evolution_instance,
                    $apiKey
                );
            }
        }
    }

    private static function sendEvolutionWhatsapp(
        int $tenantId,
        int $clientId,
        string $phone,
        string $text,
        string $baseUrl,
        string $instance,
        string $apiKey
    ): void {
        $db = \Config\Database::connect();
        $digits = preg_replace('/\D+/', '', $phone);
        if (strlen($digits) <= 11) {
            $digits = '55' . $digits;
        }

        $status = 'failed';
        $error = null;

        try {
            $ch = curl_init("{$baseUrl}/message/sendText/" . rawurlencode($instance));
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST           => true,
                CURLOPT_TIMEOUT        => 8,
                CURLOPT_HTTPHEADER     => [
                    'Content-Type: application/json',
                    'apikey: ' . $apiKey,
                ],
                CURLOPT_POSTFIELDS     => json_encode([
                    'number' => $digits,
                    'text'   => $text,
                ]),
            ]);
            $resp = curl_exec($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlErr = curl_error($ch);
            curl_close($ch);

            if ($code >= 200 && $code < 300) {
                $status = 'sent';
            } else {
                $error = $curlErr ?: "HTTP {$code}: " . substr((string) $resp, 0, 200);
            }
        } catch (\Throwable $e) {
            $error = $e->getMessage();
        }

        $now = date('Y-m-d H:i:s');
        $db->table('notification_logs')->insert([
            'tenant_id'     => $tenantId,
            'client_id'     => $clientId,
            'channel'       => 'whatsapp',
            'recipient'     => $digits,
            'subject'       => 'WhatsApp (Evolution API)',
            'message'       => $text,
            'status'        => $status,
            'error_message' => $error,
            'sent_at'       => $now,
            'created_at'    => $now,
        ]);
    }
}
