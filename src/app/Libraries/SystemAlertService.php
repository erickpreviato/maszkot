<?php

namespace App\Libraries;

use Throwable;

/**
 * Central Super Admin Alerting Service (Review Moderation + Critical 500 System Errors).
 *
 * Recipient Resolution Order (Hybrid DB + .env Resilience):
 * 1. `saas_settings.superadmin_alert_email` (editable in /super-admin/settings, supports comma-separated emails)
 * 2. `.env` `MASZKOT_ALERT_EMAIL` (critical fallback when DB itself is down!)
 * 3. First active `role = 'superadmin'` user email in `users` table.
 */
class SystemAlertService
{
    /**
     * @return list<string>
     */
    public static function getAlertRecipients(): array
    {
        $raw = '';

        // 1. Try DB setting first
        try {
            $db = \Config\Database::connect();
            $row = $db->table('saas_settings')
                ->where('setting_key', 'superadmin_alert_email')
                ->get()
                ->getRow();
            if ($row && trim((string) $row->setting_value) !== '') {
                $raw = trim((string) $row->setting_value);
            }
        } catch (Throwable $e) {
            // DB may be unavailable during a DB outage — fall back silently to .env
        }

        // 2. Fallback to .env (essential if DB is down or setting not yet configured)
        if ($raw === '') {
            $envVal = env('MASZKOT_ALERT_EMAIL', '');
            if (is_string($envVal) && trim($envVal) !== '') {
                $raw = trim($envVal);
            }
        }

        // 3. Final fallback: first active superadmin user in DB
        if ($raw === '') {
            try {
                $db = \Config\Database::connect();
                $sa = $db->table('users')
                    ->select('email')
                    ->where('role', 'superadmin')
                    ->where('status', 'active')
                    ->where('deleted_at', null)
                    ->orderBy('id', 'ASC')
                    ->get()
                    ->getRow();
                if ($sa && !empty($sa->email)) {
                    $raw = (string) $sa->email;
                }
            } catch (Throwable $e) {
                // Ignore
            }
        }

        $emails = [];
        foreach (preg_split('/[;,]+/', $raw) as $item) {
            $addr = trim($item);
            if ($addr !== '' && filter_var($addr, FILTER_VALIDATE_EMAIL)) {
                $emails[] = strtolower($addr);
            }
        }

        return array_values(array_unique($emails));
    }

    /**
     * Notifies Super Admin immediately when a review enters moderation (auto-filter, AI, or tenant abuse report).
     */
    public static function notifyReviewNeedsModeration(
        int $reviewId,
        int $tenantId,
        string $storeName,
        int $rating,
        string $comment,
        string $reason,
        string $source
    ): void {
        $recipients = self::getAlertRecipients();
        if (count($recipients) === 0) {
            return;
        }

        $modUrl = rtrim(base_url(), '/') . '/super-admin/reviews?status=pending_review';
        $subject = "[Moderação Maszkot] Nova avaliação #{$reviewId} aguardando análise ({$storeName})";
        $body = "Uma avaliação foi retida para moderação no painel do Super Admin.\n\n"
            . "Estabelecimento: {$storeName} (Tenant #{$tenantId})\n"
            . "Avaliação: #{$reviewId} — Nota: {$rating}/5 estrelas\n"
            . "Origem da Sinalização: {$source}\n"
            . "Motivo: {$reason}\n\n"
            . "Comentário enviado:\n\"{$comment}\"";

        foreach ($recipients as $to) {
            try {
                EmailQueueService::enqueue([
                    'tenant_id' => null,
                    'priority'  => 'critical',
                    'category'  => 'review_moderation',
                    'to_email'  => $to,
                    'to_name'   => 'Super Admin Maszkot',
                    'from_name' => 'Maszkot Alertas',
                    'subject'   => $subject,
                    'body_text' => $body,
                    'cta_url'   => $modUrl,
                    'cta_label' => 'Abrir Fila de Moderação',
                ]);
            } catch (Throwable $e) {
                if (function_exists('log_message')) {
                    log_message('warning', 'Falha ao enfileirar alerta de review: ' . $e->getMessage());
                }
            }
        }
    }

    /**
     * Notifies Super Admin immediately on unhandled 500 / critical system errors.
     * Includes 5-minute deduplication per (class+file+line) to prevent alert floods,
     * and falls back to direct SMTP if the database itself is down.
     */
    public static function notifyCriticalError(Throwable $exception, int $statusCode, string $incidentId): void
    {
        try {
            // 5-minute anti-flood deduplication lock per error signature
            $sig = md5(get_class($exception) . '|' . $exception->getFile() . '|' . $exception->getLine());
            $lockDir = rtrim(WRITEPATH, '/\\') . DIRECTORY_SEPARATOR . 'cache';
            $lockFile = $lockDir . DIRECTORY_SEPARATOR . 'err_alert_' . $sig . '.ts';
            if (is_file($lockFile) && (time() - (int) @file_get_contents($lockFile)) < 300) {
                return;
            }
            @file_put_contents($lockFile, (string) time());

            $recipients = self::getAlertRecipients();
            if (count($recipients) === 0) {
                return;
            }

            $method = $_SERVER['REQUEST_METHOD'] ?? 'CLI';
            $uri = $_SERVER['REQUEST_URI'] ?? 'N/A';
            $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
            $ip = $_SERVER['REMOTE_ADDR'] ?? 'N/A';
            $ua = substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? 'N/A'), 0, 180);
            $env = defined('ENVIRONMENT') ? ENVIRONMENT : 'unknown';

            $traceLines = array_slice(explode("\n", $exception->getTraceAsString()), 0, 12);
            $traceSnippet = implode("\n", $traceLines);

            $subject = "[ERRO {$statusCode} | {$incidentId}] " . basename(str_replace('\\', '/', get_class($exception))) . " — Maszkot";
            $body = "Um erro crítico foi capturado na plataforma Maszkot.\n\n"
                . "Protocolo do Incidente: {$incidentId}\n"
                . "Status HTTP: {$statusCode}\n"
                . "Ambiente: {$env}\n"
                . "Data/Hora: " . date('d/m/Y H:i:s') . "\n"
                . "Requisição: {$method} http://{$host}{$uri}\n"
                . "IP: {$ip}\n"
                . "User-Agent: {$ua}\n\n"
                . "Exceção: " . get_class($exception) . "\n"
                . "Mensagem: " . $exception->getMessage() . "\n"
                . "Arquivo: " . $exception->getFile() . " (Linha " . $exception->getLine() . ")\n\n"
                . "Stack Trace (resumo):\n{$traceSnippet}";

            $safeTraceHtml = '<pre style="background:#0f172a;color:#e2e8f0;padding:14px;border-radius:10px;font-size:11px;overflow:auto;white-space:pre-wrap;margin-top:16px;">'
                . htmlspecialchars($traceSnippet, ENT_QUOTES, 'UTF-8')
                . '</pre>';

            $shortBody = "Protocolo: {$incidentId}\n"
                . "Status HTTP: {$statusCode} ({$env})\n"
                . "Requisição: {$method} {$uri}\n"
                . "IP: {$ip}\n\n"
                . "Exceção: " . get_class($exception) . "\n"
                . "Mensagem: " . $exception->getMessage() . "\n"
                . "Local: " . $exception->getFile() . ':' . $exception->getLine();

            foreach ($recipients as $to) {
                $queued = false;
                try {
                    EmailQueueService::enqueue([
                        'tenant_id'      => null,
                        'priority'       => 'critical',
                        'category'       => 'system_error',
                        'to_email'       => $to,
                        'to_name'        => 'Super Admin Maszkot',
                        'from_name'      => 'Maszkot Monitoramento',
                        'subject'        => $subject,
                        'body_text'      => $shortBody,
                        'highlight_html' => $safeTraceHtml,
                    ]);
                    $queued = true;
                } catch (Throwable $dbErr) {
                    $queued = false;
                }

                // Direct SMTP fallback if DB is down!
                if (!$queued) {
                    self::sendDirectSmtpFallback($to, $subject, $body);
                }
            }
        } catch (Throwable $fatal) {
            // Never allow alert code to throw inside an exception handler
        }
    }

    private static function sendDirectSmtpFallback(string $to, string $subject, string $body): void
    {
        try {
            $email = \Config\Services::email();
            $config = config('Email');
            $email->clear(true);
            $email->setFrom($config->fromEmail ?: 'no-reply@maszkot.com.br', 'Maszkot Monitoramento');
            $email->setTo($to);
            $email->setSubject($subject);
            $email->setMailType('text');
            $email->setMessage($body);
            $email->send(false);
        } catch (Throwable $e) {
            // Swallow safely
        }
    }

    /**
     * Sends a manual test alert email from /super-admin/settings.
     *
     * @return array{ok: bool, recipients: list<string>, error?: string}
     */
    public static function sendTestAlert(): array
    {
        $recipients = self::getAlertRecipients();
        if (count($recipients) === 0) {
            return ['ok' => false, 'recipients' => [], 'error' => 'Nenhum e-mail de alerta configurado no banco nem no .env.'];
        }

        foreach ($recipients as $to) {
            EmailQueueService::enqueue([
                'tenant_id' => null,
                'priority'  => 'critical',
                'category'  => 'system_error',
                'to_email'  => $to,
                'to_name'   => 'Super Admin Maszkot',
                'from_name' => 'Maszkot Monitoramento',
                'subject'   => '[Teste de Alerta] Monitoramento Maszkot Ativo!',
                'body_text' => "Este é um e-mail de teste disparado em " . date('d/m/Y H:i:s') . ".\n\nSempre que ocorrer um Erro 500 crítico ou uma avaliação entrar na fila de moderação, você será notificado automaticamente neste endereço.",
                'cta_url'   => rtrim(base_url(), '/') . '/super-admin/emails',
                'cta_label' => 'Abrir Central de E-mails',
            ]);
        }

        return ['ok' => true, 'recipients' => $recipients];
    }
}
