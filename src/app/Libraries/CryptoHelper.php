<?php

namespace App\Libraries;

/**
 * Encrypts sensitive API keys (Asaas, Stripe, Mercado Pago, InfinitePay, Evolution)
 * before storing in MySQL using AES-256-CBC, and masks secrets for safe UI display.
 */
class CryptoHelper
{
    private static function secretKey(): string
    {
        $envKey = (string) (env('encryption.key') ?: env('app.baseURL') ?: 'maszkot-default-local-key');
        return hash('sha256', 'maszkot::v1::' . $envKey, true);
    }

    public static function encrypt(?string $plain): ?string
    {
        $plain = trim((string) $plain);
        if ($plain === '') {
            return null;
        }
        $iv = random_bytes(16);
        $cipher = openssl_encrypt($plain, 'AES-256-CBC', self::secretKey(), OPENSSL_RAW_DATA, $iv);
        return base64_encode($iv . $cipher);
    }

    public static function decrypt(?string $encoded): ?string
    {
        if (empty($encoded)) {
            return null;
        }
        $raw = base64_decode($encoded, true);
        if ($raw === false || strlen($raw) <= 16) {
            return null;
        }
        $iv = substr($raw, 0, 16);
        $cipher = substr($raw, 16);
        $plain = openssl_decrypt($cipher, 'AES-256-CBC', self::secretKey(), OPENSSL_RAW_DATA, $iv);
        return $plain === false ? null : $plain;
    }

    public static function mask(?string $plain): string
    {
        $plain = trim((string) $plain);
        if ($plain === '') {
            return '';
        }
        $len = strlen($plain);
        if ($len <= 6) {
            return str_repeat('•', $len);
        }
        return substr($plain, 0, 4) . str_repeat('•', min(12, $len - 8)) . substr($plain, -4);
    }
}
