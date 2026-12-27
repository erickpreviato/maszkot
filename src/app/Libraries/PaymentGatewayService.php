<?php

namespace App\Libraries;

/**
 * Unified Payment Gateway Service:
 * 1. Platform SaaS Billing (Super Admin -> Establishments) via Asaas (Sandbox/Production).
 * 2. Tenant Billing (Establishments -> Tutors) via BYOK multi-gateway:
 *    Asaas, Mercado Pago, Stripe, InfinitePay (Pix Grátis), and Pix Manual.
 */
class PaymentGatewayService
{
    public const TENANT_PROVIDERS = [
        'asaas' => [
            'name'        => 'Asaas',
            'badge'       => 'Pix, Boleto e Cartão',
            'icon'        => 'fa-building-columns',
            'color'       => '#0ea5e9',
            'desc'        => 'Cobranças recorrentes, boleto, cartão e Pix automático com baixa via webhook.',
            'needs_key'   => true,
            'key_label'   => 'API Key do Asaas ($aact_...)',
            'extra_field' => null,
        ],
        'mercadopago' => [
            'name'        => 'Mercado Pago',
            'badge'       => 'Pix e Cartão',
            'icon'        => 'fa-handshake',
            'color'       => '#009ee3',
            'desc'        => 'Checkout Pro do Mercado Pago com Pix instantâneo e parcelamento no cartão.',
            'needs_key'   => true,
            'key_label'   => 'Access Token (APP_USR-...)',
            'extra_field' => null,
        ],
        'stripe' => [
            'name'        => 'Stripe',
            'badge'       => 'Cartão Internacional/BR',
            'icon'        => 'fa-credit-card',
            'color'       => '#635bff',
            'desc'        => 'Checkout hospedado de alta conversão para cartões de crédito e débito.',
            'needs_key'   => true,
            'key_label'   => 'Secret Key (sk_test_... / sk_live_...)',
            'extra_field' => null,
        ],
        'infinitepay' => [
            'name'        => 'InfinitePay',
            'badge'       => 'Pix Grátis (Taxa Zero)',
            'icon'        => 'fa-bolt',
            'color'       => '#10b981',
            'desc'        => 'Gera link de pagamento InfinitePay com Pix taxa zero e cartão com taxas baixas.',
            'needs_key'   => false,
            'key_label'   => 'API Key (Opcional)',
            'extra_field' => ['key' => 'handle', 'label' => 'InfiniteTag / Handle (ex: amicaopet)', 'placeholder' => 'sua-infinitetag'],
        ],
        'pix_manual' => [
            'name'        => 'Pix Manual (Chave Direta)',
            'badge'       => 'Sem intermediário',
            'icon'        => 'fa-qrcode',
            'color'       => '#0f766e',
            'desc'        => 'Exibe sua chave Pix (CNPJ, E-mail, Celular ou Aleatória) direto na fatura do tutor.',
            'needs_key'   => false,
            'key_label'   => '',
            'extra_field' => ['key' => 'pix_key', 'label' => 'Chave Pix do Estabelecimento', 'placeholder' => 'CNPJ, e-mail, celular ou chave aleatória'],
        ],
    ];

    /**
     * Generates a SaaS subscription invoice for an establishment via Super Admin's Asaas account.
     */
    public static function createSaasAsaasInvoice(object $tenant, ?object $plan, float $amount, string $dueDate, string $description): array
    {
        $db = \Config\Database::connect();
        $envRow = $db->table('saas_settings')->where('setting_key', 'asaas_environment')->get()->getRow();
        $keyRow = $db->table('saas_settings')->where('setting_key', 'asaas_api_key_encrypted')->get()->getRow();

        $env = $envRow ? (string) $envRow->setting_value : 'sandbox';
        $apiKey = $keyRow ? CryptoHelper::decrypt($keyRow->setting_value) : null;

        $gatewayInvoiceId = null;
        $paymentUrl = null;
        $note = 'Fatura gerada localmente (configure a API Key do Asaas em Configurações SaaS para emissão automática).';

        if (!empty($apiKey)) {
            $baseUrl = $env === 'production' ? 'https://api.asaas.com/v3' : 'https://sandbox.asaas.com/api/v3';

            // 1. Ensure customer exists in Asaas
            $customerId = $tenant->asaas_customer_id ?? null;
            if (empty($customerId)) {
                $owner = $db->table('users')
                    ->where('tenant_id', $tenant->id)
                    ->where('role', 'admin')
                    ->where('deleted_at', null)
                    ->get()
                    ->getRow();

                $custResp = self::httpJson("{$baseUrl}/customers", [
                    'name'        => $tenant->company_name,
                    'cpfCnpj'     => preg_replace('/\D+/', '', (string) $tenant->cnpj_cpf),
                    'email'       => $owner->email ?? null,
                    'mobilePhone' => preg_replace('/\D+/', '', (string) ($tenant->phone ?? '')),
                ], ['access_token: ' . $apiKey]);

                if ($custResp['ok'] && !empty($custResp['data']['id'])) {
                    $customerId = (string) $custResp['data']['id'];
                    $db->table('tenants')->where('id', $tenant->id)->update(['asaas_customer_id' => $customerId]);
                } else {
                    return ['ok' => false, 'error' => 'Asaas (Cliente): ' . ($custResp['error'] ?: 'Falha ao cadastrar cliente no Asaas.')];
                }
            }

            // 2. Create payment in Asaas (UNDEFINED allows Pix, Boleto or Credit Card)
            $payResp = self::httpJson("{$baseUrl}/payments", [
                'customer'          => $customerId,
                'billingType'       => 'UNDEFINED',
                'value'             => round($amount, 2),
                'dueDate'           => $dueDate,
                'description'       => $description,
                'externalReference' => 'saas_tenant_' . $tenant->id . '_' . time(),
            ], ['access_token: ' . $apiKey]);

            if ($payResp['ok'] && !empty($payResp['data']['id'])) {
                $gatewayInvoiceId = (string) $payResp['data']['id'];
                $paymentUrl = (string) ($payResp['data']['invoiceUrl'] ?? '');
                $note = 'Cobrança emitida com sucesso no Asaas (' . strtoupper($env) . ')!';
            } else {
                return ['ok' => false, 'error' => 'Asaas (Cobrança): ' . ($payResp['error'] ?: 'Falha ao gerar cobrança.')];
            }
        }

        $now = date('Y-m-d H:i:s');
        $db->table('saas_invoices')->insert([
            'tenant_id'          => $tenant->id,
            'plan_id'            => $plan ? $plan->id : $tenant->plan_id,
            'description'        => $description,
            'amount'             => round($amount, 2),
            'due_date'           => $dueDate,
            'status'             => 'pending',
            'gateway'            => 'asaas',
            'gateway_invoice_id' => $gatewayInvoiceId,
            'payment_url'        => $paymentUrl,
            'created_at'         => $now,
            'updated_at'         => $now,
        ]);

        return [
            'ok'          => true,
            'invoice_id'  => (int) $db->insertID(),
            'payment_url' => $paymentUrl,
            'message'     => $note,
        ];
    }

    /**
     * Generates an online checkout link for a Tutor's Bill using the tenant's chosen BYOK gateway.
     */
    public static function createTenantBillCheckout(int $tenantId, object $bill, object $client, string $provider): array
    {
        $db = \Config\Database::connect();
        $gw = $db->table('tenant_payment_gateways')
            ->where('tenant_id', $tenantId)
            ->where('provider', $provider)
            ->where('is_active', 1)
            ->get()
            ->getRow();

        if (!$gw) {
            return ['ok' => false, 'error' => 'Gateway selecionado não está ativo. Configure-o em Pagamentos.'];
        }

        $apiKey = CryptoHelper::decrypt($gw->api_key_encrypted);
        $extra = json_decode((string) $gw->extra_config_json, true) ?: [];
        $amount = round((float) $bill->total_amount, 2);
        $desc = 'Fatura #' . $bill->id . ' - ' . (AuthSession::business('company_name') ?: 'Estabelecimento Pet');

        $paymentId = null;
        $paymentUrl = null;

        switch ($provider) {
            case 'pix_manual':
                $pixKey = trim((string) ($extra['pix_key'] ?? ''));
                if ($pixKey === '') {
                    return ['ok' => false, 'error' => 'Configure sua Chave Pix antes de gerar cobrança.'];
                }
                $paymentId = 'pix_' . $bill->id;
                $paymentUrl = 'pix://' . $pixKey;
                break;

            case 'infinitepay':
                $handle = ltrim(trim((string) ($extra['handle'] ?? '')), '@');
                if ($handle === '') {
                    return ['ok' => false, 'error' => 'Configure sua InfiniteTag (handle) antes de gerar link InfinitePay.'];
                }
                $cents = (int) round($amount * 100);
                $itemsJson = json_encode([['name' => $desc, 'price' => $cents, 'quantity' => 1]]);
                $orderNsu = 'maszkot-' . $tenantId . '-' . $bill->id;
                $paymentId = $orderNsu;
                $paymentUrl = 'https://checkout.infinitepay.io/' . rawurlencode($handle)
                    . '?items=' . rawurlencode($itemsJson)
                    . '&order_nsu=' . rawurlencode($orderNsu);
                break;

            case 'asaas':
                if (empty($apiKey)) {
                    return ['ok' => false, 'error' => 'Informe sua API Key do Asaas em Configurações de Pagamento.'];
                }
                $baseUrl = $gw->environment === 'production' ? 'https://api.asaas.com/v3' : 'https://sandbox.asaas.com/api/v3';
                $cust = self::httpJson("{$baseUrl}/customers", [
                    'name'        => $client->name,
                    'cpfCnpj'     => preg_replace('/\D+/', '', (string) ($client->cpf ?? '')),
                    'email'       => $client->email,
                    'mobilePhone' => preg_replace('/\D+/', '', (string) ($client->phone ?? '')),
                ], ['access_token: ' . $apiKey]);

                if (!$cust['ok'] || empty($cust['data']['id'])) {
                    return ['ok' => false, 'error' => 'Asaas: ' . ($cust['error'] ?: 'Não foi possível criar cliente.')];
                }

                $pay = self::httpJson("{$baseUrl}/payments", [
                    'customer'          => $cust['data']['id'],
                    'billingType'       => 'UNDEFINED',
                    'value'             => $amount,
                    'dueDate'           => date('Y-m-d', strtotime('+5 days')),
                    'description'       => $desc,
                    'externalReference' => 'bill_' . $bill->id,
                ], ['access_token: ' . $apiKey]);

                if (!$pay['ok'] || empty($pay['data']['invoiceUrl'])) {
                    return ['ok' => false, 'error' => 'Asaas: ' . ($pay['error'] ?: 'Erro ao criar link de pagamento.')];
                }
                $paymentId = (string) $pay['data']['id'];
                $paymentUrl = (string) $pay['data']['invoiceUrl'];
                break;

            case 'mercadopago':
                if (empty($apiKey)) {
                    return ['ok' => false, 'error' => 'Informe seu Access Token do Mercado Pago.'];
                }
                $pref = self::httpJson('https://api.mercadopago.com/checkout/preferences', [
                    'items' => [[
                        'title'       => $desc,
                        'quantity'    => 1,
                        'currency_id' => 'BRL',
                        'unit_price'  => $amount,
                    ]],
                    'payer'              => ['email' => $client->email, 'name' => $client->name],
                    'external_reference' => 'bill_' . $bill->id,
                ], ['Authorization: Bearer ' . $apiKey]);

                if (!$pref['ok']) {
                    return ['ok' => false, 'error' => 'Mercado Pago: ' . ($pref['error'] ?: 'Erro ao criar preferência.')];
                }
                $paymentId = (string) ($pref['data']['id'] ?? '');
                $paymentUrl = (string) ($gw->environment === 'production'
                    ? ($pref['data']['init_point'] ?? '')
                    : ($pref['data']['sandbox_init_point'] ?? $pref['data']['init_point'] ?? ''));
                break;

            case 'stripe':
                if (empty($apiKey)) {
                    return ['ok' => false, 'error' => 'Informe sua Secret Key do Stripe.'];
                }
                $stripeResp = self::httpForm('https://api.stripe.com/v1/checkout/sessions', [
                    'mode'                                        => 'payment',
                    'success_url'                                 => rtrim(base_url(), '/') . '/meu-pet/dashboard?paid=1',
                    'cancel_url'                                  => rtrim(base_url(), '/') . '/meu-pet/dashboard?cancelled=1',
                    'customer_email'                              => $client->email,
                    'line_items[0][quantity]'                     => 1,
                    'line_items[0][price_data][currency]'         => 'brl',
                    'line_items[0][price_data][unit_amount]'      => (int) round($amount * 100),
                    'line_items[0][price_data][product_data][name]' => $desc,
                    'metadata[bill_id]'                           => $bill->id,
                ], ['Authorization: Bearer ' . $apiKey]);

                if (!$stripeResp['ok'] || empty($stripeResp['data']['url'])) {
                    return ['ok' => false, 'error' => 'Stripe: ' . ($stripeResp['error'] ?: 'Erro ao criar sessão de checkout.')];
                }
                $paymentId = (string) $stripeResp['data']['id'];
                $paymentUrl = (string) $stripeResp['data']['url'];
                break;

            default:
                return ['ok' => false, 'error' => 'Provedor de pagamento desconhecido.'];
        }

        $db->table('bills')
            ->where('id', $bill->id)
            ->where('tenant_id', $tenantId)
            ->update([
                'gateway_provider'   => $provider,
                'gateway_payment_id' => $paymentId,
                'payment_url'        => $paymentUrl,
                'updated_at'         => date('Y-m-d H:i:s'),
            ]);

        return [
            'ok'          => true,
            'payment_url' => $paymentUrl,
            'provider'    => $provider,
        ];
    }

    private static function httpJson(string $url, array $payload, array $headers): array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_TIMEOUT        => 12,
            CURLOPT_HTTPHEADER     => array_merge(['Content-Type: application/json', 'User-Agent: MaszkotSaaS/1.0'], $headers),
            CURLOPT_POSTFIELDS     => json_encode($payload),
        ]);
        $raw = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);

        $data = json_decode((string) $raw, true) ?: [];
        if ($code >= 200 && $code < 300) {
            return ['ok' => true, 'data' => $data];
        }
        $apiErr = $data['errors'][0]['description'] ?? $data['message'] ?? $data['error']['message'] ?? $err ?: "HTTP {$code}";
        return ['ok' => false, 'error' => $apiErr, 'data' => $data];
    }

    private static function httpForm(string $url, array $payload, array $headers): array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_TIMEOUT        => 12,
            CURLOPT_HTTPHEADER     => array_merge(['Content-Type: application/x-www-form-urlencoded'], $headers),
            CURLOPT_POSTFIELDS     => http_build_query($payload),
        ]);
        $raw = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);

        $data = json_decode((string) $raw, true) ?: [];
        if ($code >= 200 && $code < 300) {
            return ['ok' => true, 'data' => $data];
        }
        $apiErr = $data['error']['message'] ?? $err ?: "HTTP {$code}";
        return ['ok' => false, 'error' => $apiErr, 'data' => $data];
    }
}
