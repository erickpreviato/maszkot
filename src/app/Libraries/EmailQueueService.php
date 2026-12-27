<?php

namespace App\Libraries;

/**
 * Central Outbox & Email Queue Service (email_queue table):
 * - Saves EVERY platform & tenant email in the database for full auditability.
 * - Priority 'critical' (OTP, password reset, security): saves + delivers IMMEDIATELY
 *   (and retries via cron if SMTP fails momentarily).
 * - Priority 'normal' (appointments, pet ready, bills, reminders, reviews): enqueues as 'pending'
 *   to be delivered asynchronously every 1 minute by `php spark maszkot:emails`.
 * - Co-branded HTML templates: uses Establishment colors/logo/name for tenant emails
 *   and official Maszkot branding for platform emails (preserving SPF/DKIM deliverability).
 */
class EmailQueueService
{
    /**
     * Renders a clean, responsive HTML email branded either for a specific Establishment
     * (co-branded "via Maszkot") or for the Maszkot Platform itself.
     */
    public static function renderBrandedHtml(
        ?object $tenant,
        string $subject,
        string $bodyText,
        ?string $ctaUrl = null,
        ?string $ctaLabel = null,
        ?string $highlightBoxHtml = null
    ): string {
        $safeSubject = esc($subject);
        $safeBody = nl2br(esc($bodyText));

        if ($tenant) {
            $primary = TenantHelper::sanitizeHexColor($tenant->primary_color ?? null, '#4f46e5');
            $secondary = TenantHelper::sanitizeHexColor($tenant->secondary_color ?? null, '#7c3aed');
            $headerFg = TenantHelper::contrastTextColor($primary);
            $brandName = esc((string) $tenant->company_name);
            $brandSub = esc(trim(($tenant->city ?? '') . (!empty($tenant->state) ? '/' . $tenant->state : '')));
            $footerLine = "Enviado em nome de <strong>{$brandName}</strong> via <strong>Maszkot</strong>.";
            $logoHtml = '';
            if (!empty($tenant->logo)) {
                $logoFullUrl = str_starts_with((string) $tenant->logo, 'http')
                    ? (string) $tenant->logo
                    : rtrim(base_url(), '/') . '/' . ltrim((string) $tenant->logo, '/');
                $logoHtml = '<img src="' . esc($logoFullUrl) . '" alt="' . $brandName . '" style="width:48px;height:48px;border-radius:12px;object-fit:cover;background:#ffffff;margin-bottom:10px;border:2px solid rgba(255,255,255,0.4);">';
            }
        } else {
            $primary = '#0f172a';
            $secondary = '#4f46e5';
            $headerFg = '#ffffff';
            $brandName = 'Maszkot';
            $brandSub = 'Plataforma Inteligente de Gestão Pet';
            $footerLine = 'Enviado automaticamente pela plataforma <strong>Maszkot</strong>.';
            $logoFullUrl = rtrim(base_url(), '/') . '/img/logo-dark-bg.png';
            $logoHtml = '<img src="' . esc($logoFullUrl) . '" alt="Maszkot" style="height:34px;width:auto;margin-bottom:8px;">';
        }

        $ctaHtml = '';
        if ($ctaUrl && $ctaLabel) {
            $btnColor = $tenant ? $primary : '#4f46e5';
            $btnText = TenantHelper::contrastTextColor($btnColor);
            $ctaHtml = '<div style="text-align:center;margin-top:24px;">'
                . '<a href="' . esc($ctaUrl) . '" style="display:inline-block;padding:12px 26px;background:' . $btnColor . ';color:' . $btnText . ';text-decoration:none;border-radius:10px;font-weight:700;font-size:14px;">'
                . esc($ctaLabel)
                . '</a></div>';
        }

        $extraBox = $highlightBoxHtml ?: '';

        return <<<HTML
<!DOCTYPE html>
<html lang="pt-BR">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0"></head>
<body style="margin:0;padding:24px 12px;background:#f1f5f9;font-family:Arial,Helvetica,sans-serif;color:#0f172a;">
    <div style="max-width:580px;margin:0 auto;background:#ffffff;border-radius:18px;overflow:hidden;border:1px solid #e2e8f0;box-shadow:0 8px 24px rgba(15,23,42,0.06);">
        <div style="background:linear-gradient(135deg, {$primary} 0%, {$secondary} 100%);padding:26px 28px;text-align:center;color:{$headerFg};">
            {$logoHtml}
            <div style="font-size:20px;font-weight:800;letter-spacing:-0.01em;">{$brandName}</div>
            <div style="font-size:12px;opacity:0.88;margin-top:4px;">{$brandSub}</div>
        </div>
        <div style="padding:28px;">
            <h2 style="margin:0 0 16px;font-size:18px;color:#0f172a;">{$safeSubject}</h2>
            <div style="font-size:14px;line-height:1.65;color:#334155;">{$safeBody}</div>
            {$extraBox}
            {$ctaHtml}
        </div>
        <div style="background:#f8fafc;border-top:1px solid #e2e8f0;padding:16px 28px;text-align:center;font-size:12px;color:#64748b;">
            {$footerLine}
        </div>
    </div>
</body>
</html>
HTML;
    }

    /**
     * Enqueues an email in `email_queue`.
     * If `priority === 'critical'`, attempts immediate delivery right away.
     *
     * @param array<string, mixed> $opts
     */
    public static function enqueue(array $opts): int
    {
        $db = \Config\Database::connect();
        $now = date('Y-m-d H:i:s');

        $tenantId = isset($opts['tenant_id']) && $opts['tenant_id'] !== null ? (int) $opts['tenant_id'] : null;
        $tenant = null;
        if ($tenantId !== null && $tenantId > 0) {
            $tenant = $db->table('tenants')->where('id', $tenantId)->get()->getRow();
        }

        $subject = (string) ($opts['subject'] ?? 'Notificação Maszkot');
        $bodyText = (string) ($opts['body_text'] ?? '');
        $bodyHtml = $opts['body_html'] ?? self::renderBrandedHtml(
            $tenant,
            $subject,
            $bodyText,
            $opts['cta_url'] ?? null,
            $opts['cta_label'] ?? null,
            $opts['highlight_html'] ?? null
        );

        $fromName = (string) ($opts['from_name'] ?? ($tenant ? ($tenant->company_name . ' (via Maszkot)') : 'Maszkot'));

        $replyTo = $opts['reply_to'] ?? null;
        if ($replyTo === null && $tenant) {
            // Use tenant admin's email as Reply-To while keeping SPF/DKIM authenticated From address
            $owner = $db->table('user_tenants')
                ->select('users.email')
                ->join('users', 'users.id = user_tenants.user_id')
                ->where('user_tenants.tenant_id', $tenant->id)
                ->where('user_tenants.role', 'admin')
                ->where('users.deleted_at', null)
                ->orderBy('users.id', 'ASC')
                ->get()
                ->getRow();
            if ($owner && !empty($owner->email)) {
                $replyTo = (string) $owner->email;
            }
        }

        $priority = ($opts['priority'] ?? 'normal') === 'critical' ? 'critical' : 'normal';

        $db->table('email_queue')->insert([
            'tenant_id'    => $tenantId,
            'client_id'    => isset($opts['client_id']) ? (int) $opts['client_id'] : null,
            'priority'     => $priority,
            'category'     => (string) ($opts['category'] ?? 'general'),
            'to_email'     => (string) $opts['to_email'],
            'to_name'      => $opts['to_name'] ?? null,
            'from_name'    => substr($fromName, 0, 180),
            'reply_to'     => $replyTo,
            'subject'      => substr($subject, 0, 255),
            'body_html'    => $bodyHtml,
            'body_text'    => $bodyText,
            'status'       => 'pending',
            'attempts'     => 0,
            'max_attempts' => (int) ($opts['max_attempts'] ?? 3),
            'scheduled_at' => $opts['scheduled_at'] ?? $now,
            'created_at'   => $now,
            'updated_at'   => $now,
        ]);

        $queueId = (int) $db->insertID();

        if ($priority === 'critical' && $queueId > 0) {
            self::deliverOne($queueId);
        }

        return $queueId;
    }

    /**
     * Attempts SMTP delivery for a single email_queue row and updates status/attempts.
     */
    public static function deliverOne(int $queueId): bool
    {
        $db = \Config\Database::connect();
        $row = $db->table('email_queue')->where('id', $queueId)->get()->getRow();
        if (!$row) {
            return false;
        }

        $now = date('Y-m-d H:i:s');
        $attempts = ((int) $row->attempts) + 1;
        $maxAttempts = max(1, (int) $row->max_attempts);

        $db->table('email_queue')->where('id', $queueId)->update([
            'status'     => 'processing',
            'attempts'   => $attempts,
            'updated_at' => $now,
        ]);

        $sent = false;
        $error = null;

        try {
            $config = config('Email');
            if (empty($config->SMTPHost) && $config->protocol === 'smtp') {
                $error = 'SMTP não configurado no arquivo .env.';
            } else {
                $email = \Config\Services::email();
                $email->clear(true);
                $fromAddr = $config->fromEmail ?: 'no-reply@maszkot.com.br';
                $email->setFrom($fromAddr, $row->from_name ?: 'Maszkot');
                if (!empty($row->reply_to)) {
                    $email->setReplyTo($row->reply_to, $row->from_name ?: 'Maszkot');
                }
                $email->setTo($row->to_email);
                $email->setSubject($row->subject);
                $email->setMailType('html');
                $email->setMessage($row->body_html);
                if (!empty($row->body_text)) {
                    $email->setAltMessage($row->body_text);
                }

                if ($email->send(false)) {
                    $sent = true;
                } else {
                    $error = trim(strip_tags((string) $email->printDebugger(['headers'])));
                    if ($error === '') {
                        $error = 'Falha desconhecida no envio SMTP.';
                    }
                }
            }
        } catch (\Throwable $e) {
            $error = $e->getMessage();
        }

        $finishedAt = date('Y-m-d H:i:s');
        if ($sent) {
            $db->table('email_queue')->where('id', $queueId)->update([
                'status'     => 'sent',
                'last_error' => null,
                'sent_at'    => $finishedAt,
                'updated_at' => $finishedAt,
            ]);
            return true;
        }

        $nextStatus = ($attempts >= $maxAttempts) ? 'failed' : 'pending';
        $nextSchedule = date('Y-m-d H:i:s', strtotime('+' . ($attempts * 2) . ' minutes'));
        $db->table('email_queue')->where('id', $queueId)->update([
            'status'       => $nextStatus,
            'last_error'   => substr((string) $error, 0, 1000),
            'scheduled_at' => $nextStatus === 'pending' ? $nextSchedule : $row->scheduled_at,
            'updated_at'   => $finishedAt,
        ]);

        return false;
    }

    /**
     * Processes up to $limit pending emails whose scheduled_at <= NOW().
     * Called every 1 minute by `php spark maszkot:emails` or manually by Super Admin.
     *
     * @return array{processed: int, sent: int, failed: int}
     */
    public static function processPending(int $limit = 30): array
    {
        $db = \Config\Database::connect();
        $now = date('Y-m-d H:i:s');

        $rows = $db->table('email_queue')
            ->select('id')
            ->where('status', 'pending')
            ->where('scheduled_at <=', $now)
            ->orderBy("CASE WHEN priority = 'critical' THEN 0 ELSE 1 END", 'ASC', false)
            ->orderBy('id', 'ASC')
            ->limit($limit)
            ->get()
            ->getResult();

        $stats = ['processed' => 0, 'sent' => 0, 'failed' => 0];
        foreach ($rows as $r) {
            $stats['processed']++;
            if (self::deliverOne((int) $r->id)) {
                $stats['sent']++;
            } else {
                $stats['failed']++;
            }
        }

        return $stats;
    }
}
