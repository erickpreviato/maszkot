<?php

namespace App\Libraries;

/**
 * 3-Layer Review Moderation & LGPD Name Privacy Helper:
 * 1. Deterministic local filter (profanity, hate speech, spam links, leaked CPF/phone/email).
 * 2. Optional AI moderation layer (OpenAI Moderation API or Google Gemini Flash) configured in Super Admin.
 * 3. LGPD-compliant author name masking for public display (e.g. "João Silva" -> "João S.").
 */
class ReviewModerator
{
    /**
     * Core PT-BR profanity / severe offensive stems (matched on normalized words).
     */
    private const BLOCKED_WORDS = [
        'porra', 'caralho', 'karalho', 'cacete', 'puta', 'putaria', 'puto', 'putinha',
        'fdp', 'filhodaputa', 'arrombado', 'arrombada', 'desgraca', 'desgracado', 'desgracada',
        'merda', 'bosta', 'cuzao', 'cuzona', 'viado', 'veado', 'bicha', 'sapatona',
        'vagabundo', 'vagabunda', 'piranha', 'vadia', 'corno', 'otario', 'otaria',
        'idiota', 'imbecil', 'retardado', 'retardada', 'lixo humano', 'bandido', 'ladrao',
        'estelionatario', 'golpista', 'picareta', 'maldito', 'maldita', 'vai se foder',
        'foder', 'fuder', 'foda-se', 'fodase', 'vsf', 'tnc', 'vtnc', 'pqp', 'kct', 'crlh',
        'buceta', 'xoxota', 'rola', 'pinto', 'pau no cu', 'tomar no cu', 'matar', 'morte',
    ];

    /**
     * LGPD-safe public name masking: "Maria Aparecida Santos" -> "Maria S."
     */
    public static function maskAuthorName(?string $fullName): string
    {
        $clean = trim(preg_replace('/\s+/', ' ', (string) $fullName));
        if ($clean === '') {
            return 'Tutor Verificado';
        }

        $parts = explode(' ', $clean);
        $first = $parts[0];
        if (mb_strlen($first, 'UTF-8') > 1) {
            $firstFormatted = mb_strtoupper(mb_substr($first, 0, 1, 'UTF-8'), 'UTF-8')
                . mb_strtolower(mb_substr($first, 1, null, 'UTF-8'), 'UTF-8');
        } else {
            $firstFormatted = mb_strtoupper($first, 'UTF-8');
        }

        if (count($parts) === 1) {
            if (mb_strlen($firstFormatted, 'UTF-8') <= 2) {
                return mb_substr($firstFormatted, 0, 1, 'UTF-8') . '***';
            }
            return $firstFormatted . ' (Tutor)';
        }

        $last = $parts[count($parts) - 1];
        $lastInitial = mb_strtoupper(mb_substr($last, 0, 1, 'UTF-8'), 'UTF-8');
        return $firstFormatted . ' ' . $lastInitial . '.';
    }

    /**
     * Moderates a review comment across Layer 1 (local rules) and optional Layer 3 (AI).
     *
     * @return array{status: string, reason: ?string, source: string}
     */
    public static function moderate(string $comment): array
    {
        $text = trim($comment);
        if ($text === '') {
            return ['status' => 'approved', 'reason' => null, 'source' => 'auto_clean'];
        }

        // Layer 1A: Spam links / external URLs
        if (preg_match('/(https?:\/\/|www\.|\b[a-z0-9-]+\.(com|com\.br|net|org|io|vip|xyz)\b)/i', $text)) {
            return [
                'status' => 'pending_review',
                'reason' => 'Comentário contém link externo (retido para verificação anti-spam).',
                'source' => 'local_filter',
            ];
        }

        // Layer 1B: LGPD personal data leak detection (CPF, email, phone)
        if (preg_match('/\b\d{3}\.?\d{3}\.?\d{3}-?\d{2}\b/', $text)) {
            return [
                'status' => 'pending_review',
                'reason' => 'Possível número de CPF detectado no texto (proteção LGPD).',
                'source' => 'local_filter',
            ];
        }
        if (preg_match('/[a-z0-9._%+-]+@[a-z0-9.-]+\.[a-z]{2,}/i', $text)) {
            return [
                'status' => 'pending_review',
                'reason' => 'Endereço de e-mail detectado no comentário público (proteção LGPD).',
                'source' => 'local_filter',
            ];
        }
        if (preg_match('/(?:\+?55\s?)?(?:\(?\d{2}\)?[\s.-]?)?\b9?\d{4}[\s.-]?\d{4}\b/', $text)) {
            return [
                'status' => 'pending_review',
                'reason' => 'Possível número de telefone/WhatsApp detectado no comentário (proteção LGPD/anti-spam).',
                'source' => 'local_filter',
            ];
        }

        // Layer 1C: Normalized profanity / abuse filter (handles accents, leetspeak, repeated letters)
        $normalized = self::normalizeForFilter($text);
        $collapsed = preg_replace('/(.)\1{2,}/', '$1', $normalized);

        foreach (self::BLOCKED_WORDS as $bad) {
            $pattern = '/(?<![a-z])' . preg_quote($bad, '/') . '(?![a-z])/';
            if (preg_match($pattern, $normalized) || preg_match($pattern, $collapsed)) {
                return [
                    'status' => 'pending_review',
                    'reason' => 'Linguagem imprópria ou ofensiva detectada pelo filtro automático.',
                    'source' => 'local_filter',
                ];
            }
        }

        // Layer 3: Optional AI Moderation (configured in Super Admin -> saas_settings)
        $aiResult = self::checkOptionalAi($text);
        if ($aiResult !== null) {
            return $aiResult;
        }

        return ['status' => 'approved', 'reason' => null, 'source' => 'auto_clean'];
    }

    private static function normalizeForFilter(string $text): string
    {
        $str = mb_strtolower($text, 'UTF-8');
        $accents = [
            'á'=>'a','à'=>'a','â'=>'a','ã'=>'a','ä'=>'a',
            'é'=>'e','è'=>'e','ê'=>'e','ë'=>'e',
            'í'=>'i','ì'=>'i','î'=>'i','ï'=>'i',
            'ó'=>'o','ò'=>'o','ô'=>'o','õ'=>'o','ö'=>'o',
            'ú'=>'u','ù'=>'u','û'=>'u','ü'=>'u','ç'=>'c',
            '0'=>'o','1'=>'i','3'=>'e','4'=>'a','5'=>'s','7'=>'t','@'=>'a','$'=>'s',
        ];
        $str = strtr($str, $accents);
        $str = preg_replace('/[^a-z\s-]/', ' ', $str);
        return trim(preg_replace('/\s+/', ' ', $str));
    }

    /**
     * Optional AI layer (OpenAI Moderation API or Google Gemini Flash).
     * Never breaks submission on network/API timeout — falls back gracefully.
     */
    private static function checkOptionalAi(string $text): ?array
    {
        try {
            $db = \Config\Database::connect();
            $rows = $db->table('saas_settings')
                ->whereIn('setting_key', ['ai_moderation_provider', 'ai_moderation_api_key_encrypted'])
                ->get()
                ->getResult();

            $map = [];
            foreach ($rows as $r) {
                $map[$r->setting_key] = $r->setting_value;
            }

            $provider = $map['ai_moderation_provider'] ?? 'none';
            if (!in_array($provider, ['openai', 'gemini'], true) || empty($map['ai_moderation_api_key_encrypted'])) {
                return null;
            }

            $apiKey = CryptoHelper::decrypt($map['ai_moderation_api_key_encrypted']);
            if (!$apiKey) {
                return null;
            }

            if ($provider === 'openai') {
                return self::callOpenAiModeration($text, $apiKey);
            }
            if ($provider === 'gemini') {
                return self::callGeminiModeration($text, $apiKey);
            }
        } catch (\Throwable $e) {
            if (function_exists('log_message')) {
                log_message('warning', 'AI moderation skipped: ' . $e->getMessage());
            }
        }

        return null;
    }

    private static function callOpenAiModeration(string $text, string $apiKey): ?array
    {
        $ch = curl_init('https://api.openai.com/v1/moderations');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_TIMEOUT        => 4,
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $apiKey,
            ],
            CURLOPT_POSTFIELDS => json_encode([
                'model' => 'omni-moderation-latest',
                'input' => $text,
            ]),
        ]);
        $resp = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($code >= 200 && $code < 300 && $resp) {
            $json = json_decode($resp, true);
            $flagged = (bool) ($json['results'][0]['flagged'] ?? false);
            if ($flagged) {
                return [
                    'status' => 'pending_review',
                    'reason' => 'Conteúdo sinalizado pela moderação de IA (OpenAI).',
                    'source' => 'ai_openai',
                ];
            }
        }
        return null;
    }

    private static function callGeminiModeration(string $text, string $apiKey): ?array
    {
        $url = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.0-flash:generateContent?key=' . urlencode($apiKey);
        $prompt = "Analise a avaliação de um cliente sobre um pet shop em português. Responda APENAS em JSON válido no formato {\"flagged\": true/false, \"reason\": \"motivo curto\"}. Marque flagged=true SOMENTE se houver palavrão, ofensa pessoal, ameaça, discurso de ódio, calúnia grave ou spam. Críticas educadas sobre o serviço devem ser flagged=false.\nTexto: " . $text;

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_TIMEOUT        => 4,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS     => json_encode([
                'contents' => [['parts' => [['text' => $prompt]]]],
                'generationConfig' => ['responseMimeType' => 'application/json', 'temperature' => 0],
            ]),
        ]);
        $resp = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($code >= 200 && $code < 300 && $resp) {
            $json = json_decode($resp, true);
            $rawText = (string) ($json['candidates'][0]['content']['parts'][0]['text'] ?? '');
            $parsed = json_decode($rawText, true);
            if (is_array($parsed) && !empty($parsed['flagged'])) {
                return [
                    'status' => 'pending_review',
                    'reason' => 'IA Gemini: ' . substr((string) ($parsed['reason'] ?? 'Conteúdo inadequado detectado'), 0, 180),
                    'source' => 'ai_gemini',
                ];
            }
        }
        return null;
    }
}
