<?php

namespace App\Libraries;

/**
 * Helpers for Tenant Slugs, Whitelabel Color Contrast, Business Segments
 * with auto-suggested starter services, and Trial status calculation.
 */
class TenantHelper
{
    public const TRIAL_DAYS = 14;

    public const RESERVED_SLUGS = [
        'super-admin', 'admin', 'business', 'app', 'meu-pet', 'api',
        'login', 'logout', 'register', 'onboarding', 'files', 'uploads',
        'assets', 'planos', 'precos', 'suporte', 'sobre', 'contato',
        'termos', 'privacidade', 'robots.txt', 'favicon.ico', 'index.php',
        'verify-otp', 'auth', 'webhook', 'webhooks', 'health', 'status', 'mapa', 'explorar',
    ];

    public const SERVICE_MODES = [
        'local'      => 'No meu endereço (Estabelecimento físico)',
        'home_visit' => 'A domicílio (Vou até a casa do tutor)',
        'both'       => 'No local e a domicílio',
    ];

    public const SEGMENTS = [
        // --- Estabelecimentos Físicos ---
        'petshop' => [
            'group'        => 'establishment',
            'default_mode' => 'local',
            'label'        => 'Pet Shop & Banho e Tosa',
            'icon'         => 'fa-bath',
            'desc'         => 'Estética animal, banhos, tosas, produtos e cuidados gerais.',
            'services'     => [
                ['name' => 'Banho Simples (Porte P/M)', 'price' => 55.00, 'duration' => 45, 'type' => 'unit', 'recurrence' => 'biweekly'],
                ['name' => 'Banho Simples (Porte G)', 'price' => 85.00, 'duration' => 60, 'type' => 'unit', 'recurrence' => 'biweekly'],
                ['name' => 'Tosa Higiênica', 'price' => 45.00, 'duration' => 30, 'type' => 'unit', 'recurrence' => 'monthly'],
                ['name' => 'Banho & Tosa Completa', 'price' => 110.00, 'duration' => 90, 'type' => 'unit', 'recurrence' => 'monthly'],
                ['name' => 'Pacote Mensal (4 Banhos)', 'price' => 190.00, 'duration' => 45, 'type' => 'unit', 'recurrence' => 'monthly'],
            ],
        ],
        'hotel_creche' => [
            'group'        => 'establishment',
            'default_mode' => 'local',
            'label'        => 'Hotel & Creche Pet',
            'icon'         => 'fa-hotel',
            'desc'         => 'Hospedagem, pernoite, recreação e pacotes mensais.',
            'services'     => [
                ['name' => 'Diária de Creche', 'price' => 65.00, 'duration' => 600, 'type' => 'daily', 'recurrence' => 'weekly'],
                ['name' => 'Diária de Hospedagem (Hotel)', 'price' => 120.00, 'duration' => 1440, 'type' => 'daily', 'recurrence' => 'single'],
                ['name' => 'Pacote Mensal Creche (2x/semana)', 'price' => 460.00, 'duration' => 600, 'type' => 'daily', 'recurrence' => 'monthly'],
                ['name' => 'Pacote Mensal Creche (4x/semana)', 'price' => 820.00, 'duration' => 600, 'type' => 'daily', 'recurrence' => 'monthly'],
                ['name' => 'Banho de Saída', 'price' => 50.00, 'duration' => 45, 'type' => 'unit', 'recurrence' => 'single'],
            ],
        ],
        'clinica' => [
            'group'        => 'establishment',
            'default_mode' => 'local',
            'label'        => 'Clínica Veterinária',
            'icon'         => 'fa-stethoscope',
            'desc'         => 'Consultas, vacinas, exames e acompanhamento clínico.',
            'services'     => [
                ['name' => 'Consulta Veterinária Geral', 'price' => 150.00, 'duration' => 30, 'type' => 'unit', 'recurrence' => 'single'],
                ['name' => 'Aplicação de Vacina (V10 / Antirrábica)', 'price' => 95.00, 'duration' => 20, 'type' => 'unit', 'recurrence' => 'single'],
                ['name' => 'Retorno / Curativo', 'price' => 60.00, 'duration' => 20, 'type' => 'unit', 'recurrence' => 'single'],
                ['name' => 'Exame Hemograma Completo', 'price' => 85.00, 'duration' => 15, 'type' => 'unit', 'recurrence' => 'single'],
            ],
        ],
        'misto' => [
            'group'        => 'establishment',
            'default_mode' => 'both',
            'label'        => 'Centro Pet Completo (Banho + Hotel + Vet)',
            'icon'         => 'fa-paw',
            'desc'         => 'Combina estética, hotel/creche e atendimento veterinário.',
            'services'     => [
                ['name' => 'Banho & Tosa Completa', 'price' => 110.00, 'duration' => 90, 'type' => 'unit', 'recurrence' => 'monthly'],
                ['name' => 'Tosa Higiênica', 'price' => 45.00, 'duration' => 30, 'type' => 'unit', 'recurrence' => 'monthly'],
                ['name' => 'Diária de Creche', 'price' => 65.00, 'duration' => 600, 'type' => 'daily', 'recurrence' => 'weekly'],
                ['name' => 'Diária de Hospedagem (Hotel)', 'price' => 120.00, 'duration' => 1440, 'type' => 'daily', 'recurrence' => 'single'],
                ['name' => 'Consulta Veterinária Geral', 'price' => 150.00, 'duration' => 30, 'type' => 'unit', 'recurrence' => 'single'],
            ],
        ],

        // --- Profissionais Autônomos (CPF / MEI / Domiciliar) ---
        'pet_sitter' => [
            'group'        => 'autonomous',
            'default_mode' => 'home_visit',
            'label'        => 'Pet Sitter (Babá de Pet)',
            'icon'         => 'fa-house-chimney-user',
            'desc'         => 'Visitas na casa do tutor, alimentação, medicação e companhia.',
            'services'     => [
                ['name' => 'Visita Pet Sitter (1 hora)', 'price' => 70.00, 'duration' => 60, 'type' => 'unit', 'recurrence' => 'single'],
                ['name' => 'Visita Dupla no Dia (Manhã + Noite)', 'price' => 125.00, 'duration' => 120, 'type' => 'daily', 'recurrence' => 'single'],
                ['name' => 'Pernoite na Casa do Tutor', 'price' => 160.00, 'duration' => 720, 'type' => 'daily', 'recurrence' => 'single'],
                ['name' => 'Pacote Fim de Semana (4 Visitas)', 'price' => 250.00, 'duration' => 60, 'type' => 'unit', 'recurrence' => 'single'],
            ],
        ],
        'dog_walker' => [
            'group'        => 'autonomous',
            'default_mode' => 'home_visit',
            'label'        => 'Dog Walker (Passeador)',
            'icon'         => 'fa-person-walking-with-cane',
            'desc'         => 'Passeios individuais ou em grupo com rotina recorrente.',
            'services'     => [
                ['name' => 'Passeio Individual (45 min)', 'price' => 45.00, 'duration' => 45, 'type' => 'unit', 'recurrence' => 'weekly'],
                ['name' => 'Passeio Individual (1 hora)', 'price' => 60.00, 'duration' => 60, 'type' => 'unit', 'recurrence' => 'weekly'],
                ['name' => 'Pacote Semanal (3 Passeios)', 'price' => 120.00, 'duration' => 45, 'type' => 'unit', 'recurrence' => 'weekly'],
                ['name' => 'Pacote Mensal (12 Passeios)', 'price' => 440.00, 'duration' => 45, 'type' => 'unit', 'recurrence' => 'monthly'],
            ],
        ],
        'adestrador' => [
            'group'        => 'autonomous',
            'default_mode' => 'home_visit',
            'label'        => 'Adestrador & Comportamento',
            'icon'         => 'fa-award',
            'desc'         => 'Aulas de obediência, socialização e correção comportamental.',
            'services'     => [
                ['name' => 'Avaliação Comportamental Inicial', 'price' => 140.00, 'duration' => 60, 'type' => 'unit', 'recurrence' => 'single'],
                ['name' => 'Aula de Adestramento Individual (1h)', 'price' => 120.00, 'duration' => 60, 'type' => 'unit', 'recurrence' => 'weekly'],
                ['name' => 'Consultoria para Filhotes (Online ou Presencial)', 'price' => 110.00, 'duration' => 60, 'type' => 'unit', 'recurrence' => 'single'],
                ['name' => 'Pacote 8 Aulas de Obediência', 'price' => 840.00, 'duration' => 60, 'type' => 'unit', 'recurrence' => 'monthly'],
            ],
        ],
        'groomer_domicilio' => [
            'group'        => 'autonomous',
            'default_mode' => 'both',
            'label'        => 'Groomer Especializado / A Domicílio',
            'icon'         => 'fa-scissors',
            'desc'         => 'Tosa na tesoura, stripping, estética especializada em casa ou estúdio.',
            'services'     => [
                ['name' => 'Banho & Tosa na Tesoura (Especializada)', 'price' => 160.00, 'duration' => 120, 'type' => 'unit', 'recurrence' => 'monthly'],
                ['name' => 'Banho & Tosa a Domicílio', 'price' => 130.00, 'duration' => 90, 'type' => 'unit', 'recurrence' => 'biweekly'],
                ['name' => 'Tosa Higiênica + Corte de Unhas', 'price' => 60.00, 'duration' => 40, 'type' => 'unit', 'recurrence' => 'biweekly'],
                ['name' => 'Hidratação & Desembolo Profundo', 'price' => 85.00, 'duration' => 45, 'type' => 'unit', 'recurrence' => 'monthly'],
            ],
        ],
        'vet_domicilio' => [
            'group'        => 'autonomous',
            'default_mode' => 'home_visit',
            'label'        => 'Veterinário a Domicílio',
            'icon'         => 'fa-user-doctor',
            'desc'         => 'Atendimento clínico sem estresse direto na casa do tutor.',
            'services'     => [
                ['name' => 'Consulta Veterinária a Domicílio', 'price' => 190.00, 'duration' => 45, 'type' => 'unit', 'recurrence' => 'single'],
                ['name' => 'Vacinação Domiciliar (com Registro Digital)', 'price' => 120.00, 'duration' => 30, 'type' => 'unit', 'recurrence' => 'single'],
                ['name' => 'Coleta de Exames em Casa', 'price' => 95.00, 'duration' => 30, 'type' => 'unit', 'recurrence' => 'single'],
                ['name' => 'Curativo / Aplicação de Medicação', 'price' => 80.00, 'duration' => 30, 'type' => 'unit', 'recurrence' => 'single'],
            ],
        ],
    ];

    public static function validSegmentKeys(): array
    {
        return array_keys(self::SEGMENTS);
    }

    public static function serviceModeBadge(?string $mode, int $radiusKm = 10): string
    {
        if ($mode === 'home_visit') {
            return 'Atende a domicílio (raio de ' . max(1, $radiusKm) . ' km)';
        }
        if ($mode === 'both') {
            return 'No local e a domicílio (até ' . max(1, $radiusKm) . ' km)';
        }
        return 'Atendimento no local';
    }

    public const PET_UPDATE_MOODS = [
        'happy'     => ['label' => 'Super Feliz', 'icon' => 'fa-face-smile-beam', 'color' => 'success'],
        'walking'   => ['label' => 'No Passeio', 'icon' => 'fa-person-walking', 'color' => 'primary'],
        'playing'   => ['label' => 'Brincando', 'icon' => 'fa-baseball', 'color' => 'info'],
        'eating'    => ['label' => 'Se Alimentando Bem', 'icon' => 'fa-bowl-food', 'color' => 'warning'],
        'resting'   => ['label' => 'Descansando Tranquilo', 'icon' => 'fa-moon', 'color' => 'secondary'],
        'bath_done' => ['label' => 'Cheiroso & Pronto', 'icon' => 'fa-sparkles', 'color' => 'danger'],
    ];

    /**
     * Normalizes an Instagram handle or URL into clean "@handle" (or null if empty).
     */
    public static function normalizeHandle(?string $input): ?string
    {
        $val = trim((string) $input);
        if ($val === '') {
            return null;
        }
        // Strip full URL if user pasted https://instagram.com/user or https://tiktok.com/@user
        $val = (string) preg_replace('#^https?://(www\.)?(instagram\.com|instagr\.am|tiktok\.com)/#i', '', $val);
        $val = explode('?', $val)[0];
        $val = trim($val, "/ \t\n\r\0\x0B@");
        $val = (string) preg_replace('/[^a-zA-Z0-9._-]/', '', $val);
        return $val !== '' ? '@' . substr($val, 0, 60) : null;
    }

    public static function instagramUrl(?string $handle): ?string
    {
        $h = self::normalizeHandle($handle);
        return $h ? 'https://instagram.com/' . rawurlencode(ltrim($h, '@')) : null;
    }

    public static function tiktokUrl(?string $handle): ?string
    {
        $h = self::normalizeHandle($handle);
        return $h ? 'https://www.tiktok.com/' . rawurlencode($h) : null;
    }

    public static function safeExternalUrl(?string $input): ?string
    {
        $val = trim((string) $input);
        if ($val === '') {
            return null;
        }
        if (!preg_match('#^https?://#i', $val)) {
            $val = 'https://' . $val;
        }
        $scheme = strtolower((string) parse_url($val, PHP_URL_SCHEME));
        if (!in_array($scheme, ['http', 'https'], true) || !filter_var($val, FILTER_VALIDATE_URL)) {
            return null;
        }
        return substr($val, 0, 250);
    }

    public static function slugify(string $text): string
    {
        $map = [
            'á'=>'a','à'=>'a','ã'=>'a','â'=>'a','ä'=>'a','Á'=>'a','À'=>'a','Ã'=>'a','Â'=>'a','Ä'=>'a',
            'é'=>'e','è'=>'e','ê'=>'e','ë'=>'e','É'=>'e','È'=>'e','Ê'=>'e','Ë'=>'e',
            'í'=>'i','ì'=>'i','î'=>'i','ï'=>'i','Í'=>'i','Ì'=>'i','Î'=>'i','Ï'=>'i',
            'ó'=>'o','ò'=>'o','õ'=>'o','ô'=>'o','ö'=>'o','Ó'=>'o','Ò'=>'o','Õ'=>'o','Ô'=>'o','Ö'=>'o',
            'ú'=>'u','ù'=>'u','û'=>'u','ü'=>'u','Ú'=>'u','Ù'=>'u','Û'=>'u','Ü'=>'u',
            'ç'=>'c','Ç'=>'c','ñ'=>'n','Ñ'=>'n',
        ];
        $clean = strtolower(strtr($text, $map));
        $clean = (string) preg_replace('/[^a-z0-9]+/', '-', $clean);
        return trim($clean, '-');
    }

    public static function isReservedSlug(string $slug): bool
    {
        return in_array(strtolower($slug), self::RESERVED_SLUGS, true);
    }

    public static function isValidSlugFormat(string $slug): bool
    {
        return (bool) preg_match('/^[a-z0-9][a-z0-9-]{1,78}[a-z0-9]$/', $slug);
    }

    public static function isSlugAvailable(string $slug, ?int $ignoreTenantId = null): bool
    {
        if (!self::isValidSlugFormat($slug) || self::isReservedSlug($slug)) {
            return false;
        }
        $db = \Config\Database::connect();
        $q = $db->table('tenants')->where('slug', $slug);
        if ($ignoreTenantId !== null) {
            $q->where('id !=', $ignoreTenantId);
        }
        return $q->countAllResults() === 0;
    }

    public static function generateUniqueSlug(string $companyName, ?int $ignoreTenantId = null): string
    {
        $base = self::slugify($companyName);
        if (strlen($base) < 3 || self::isReservedSlug($base)) {
            $base = 'pet-' . ($base !== '' ? $base : 'loja');
        }
        $slug = substr($base, 0, 70);
        $i = 2;
        while (!self::isSlugAvailable($slug, $ignoreTenantId)) {
            $slug = substr($base, 0, 65) . '-' . $i;
            $i++;
        }
        return $slug;
    }

    public static function sanitizeHexColor(?string $color, string $fallback = '#4f46e5'): string
    {
        $c = trim((string) $color);
        return preg_match('/^#[0-9a-fA-F]{6}$/', $c) ? strtolower($c) : $fallback;
    }

    /**
     * Computes readable foreground text color (#ffffff or #0f172a) on top of any hex background.
     */
    public static function contrastTextColor(string $hex): string
    {
        $hex = ltrim(self::sanitizeHexColor($hex), '#');
        $r = hexdec(substr($hex, 0, 2));
        $g = hexdec(substr($hex, 2, 2));
        $b = hexdec(substr($hex, 4, 2));
        $yiq = (($r * 299) + ($g * 587) + ($b * 114)) / 1000;
        return ($yiq >= 150) ? '#0f172a' : '#ffffff';
    }

    public static function trialDaysRemaining(?string $trialEndsAt): int
    {
        if (empty($trialEndsAt)) {
            return 0;
        }
        $diff = strtotime($trialEndsAt) - time();
        return $diff <= 0 ? 0 : (int) ceil($diff / 86400);
    }

    /**
     * Saves OTP email in email_queue with priority='critical' and dispatches immediately.
     */
    public static function sendOtpEmail(string $toEmail, string $name, string $code): bool
    {
        try {
            $safeCode = esc($code);
            $highlight = '<div style="text-align:center;margin:22px 0;padding:18px;background:#f8fafc;border:2px dashed #4f46e5;border-radius:12px;">'
                . '<span style="font-size:32px;font-weight:800;letter-spacing:8px;color:#0f172a;">' . $safeCode . '</span>'
                . '</div>';

            $queueId = EmailQueueService::enqueue([
                'tenant_id'      => null, // Platform Maszkot email
                'priority'       => 'critical', // Saved to DB AND delivered immediately
                'category'       => 'otp',
                'to_email'       => $toEmail,
                'to_name'        => $name,
                'from_name'      => 'Maszkot',
                'subject'        => 'Seu código de acesso Maszkot: ' . $code,
                'body_text'      => "Olá, {$name}!\n\nUse o código abaixo para validar seu e-mail e iniciar seus 14 dias gratuitos no Maszkot. Este código expira em 15 minutos.",
                'highlight_html' => $highlight,
            ]);

            if ($queueId <= 0) {
                return false;
            }

            $row = \Config\Database::connect()->table('email_queue')->select('status')->where('id', $queueId)->get()->getRow();
            return $row && $row->status === 'sent';
        } catch (\Throwable $e) {
            log_message('warning', 'Falha no envio de OTP por e-mail: ' . $e->getMessage());
            return false;
        }
    }
}
