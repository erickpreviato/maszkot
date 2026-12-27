<?php

namespace App\Controllers;

use App\Libraries\AuditLogger;

/**
 * Payment Webhooks receiver (CSRF-exempt; validated via gateway access token).
 */
class Webhooks extends BaseController
{
    public function asaas()
    {
        $db = \Config\Database::connect();
        $tokenRow = $db->table('saas_settings')->where('setting_key', 'asaas_webhook_token')->get()->getRow();
        $expectedToken = $tokenRow ? (string) $tokenRow->setting_value : '';
        $receivedToken = (string) $this->request->getHeaderLine('asaas-access-token');

        if ($expectedToken === '' || !hash_equals($expectedToken, $receivedToken)) {
            AuditLogger::log('webhook', null, null, 'asaas_webhook_rejected', 'Token inválido recebido no webhook Asaas.');
            return $this->response->setStatusCode(401)->setJSON(['error' => 'Unauthorized webhook token']);
        }

        $payload = $this->request->getJSON(true);
        if (!is_array($payload) || empty($payload['event']) || empty($payload['payment']['id'])) {
            return $this->response->setStatusCode(400)->setJSON(['error' => 'Invalid payload']);
        }

        $event = (string) $payload['event'];
        $paymentId = (string) $payload['payment']['id'];
        $now = date('Y-m-d H:i:s');

        // 1. Check if this payment belongs to a Platform SaaS Invoice (Super Admin -> Tenant)
        $invoice = $db->table('saas_invoices')
            ->where('gateway', 'asaas')
            ->where('gateway_invoice_id', $paymentId)
            ->get()
            ->getRow();

        if ($invoice) {
            if (in_array($event, ['PAYMENT_RECEIVED', 'PAYMENT_CONFIRMED'], true)) {
                $db->transStart();
                $db->table('saas_invoices')->where('id', $invoice->id)->update([
                    'status'     => 'paid',
                    'paid_at'    => $now,
                    'updated_at' => $now,
                ]);
                $db->table('tenants')->where('id', $invoice->tenant_id)->update([
                    'status'              => 'active',
                    'subscription_status' => 'active',
                    'updated_at'          => $now,
                ]);
                $db->transComplete();
                AuditLogger::log('webhook', null, (int) $invoice->tenant_id, 'saas_invoice_paid_asaas', "Fatura SaaS #{$invoice->id} paga via webhook Asaas ({$event}).");
            } elseif ($event === 'PAYMENT_OVERDUE') {
                $db->table('saas_invoices')->where('id', $invoice->id)->update([
                    'status'     => 'overdue',
                    'updated_at' => $now,
                ]);
                AuditLogger::log('webhook', null, (int) $invoice->tenant_id, 'saas_invoice_overdue_asaas', "Fatura SaaS #{$invoice->id} marcada como vencida via Asaas.");
            }
            return $this->response->setJSON(['ok' => true, 'scope' => 'saas_invoice']);
        }

        // 2. Check if this payment belongs to a Tenant Bill (Establishment -> Tutor)
        $bill = $db->table('bills')
            ->where('gateway_provider', 'asaas')
            ->where('gateway_payment_id', $paymentId)
            ->get()
            ->getRow();

        if ($bill) {
            if (in_array($event, ['PAYMENT_RECEIVED', 'PAYMENT_CONFIRMED'], true) && $bill->status !== 'paid') {
                $db->transStart();
                $db->table('bills')->where('id', $bill->id)->update([
                    'status'         => 'paid',
                    'payment_method' => 'gateway',
                    'paid_at'        => $now,
                    'updated_at'     => $now,
                ]);
                $db->table('cash_movements')->insert([
                    'tenant_id'      => $bill->tenant_id,
                    'user_id'        => null,
                    'bill_id'        => $bill->id,
                    'type'           => 'in',
                    'category'       => 'Recebimento Online (Asaas)',
                    'payment_method' => 'gateway',
                    'description'    => 'Baixa automática Fatura #' . $bill->id . ' via Asaas',
                    'amount'         => $bill->total_amount,
                    'occurred_at'    => $now,
                    'created_at'     => $now,
                ]);
                $db->transComplete();
                AuditLogger::log('webhook', null, (int) $bill->tenant_id, 'tenant_bill_paid_asaas', "Comanda #{$bill->id} quitada automaticamente via Asaas.");
            }
            return $this->response->setJSON(['ok' => true, 'scope' => 'tenant_bill']);
        }

        return $this->response->setJSON(['ok' => true, 'scope' => 'ignored']);
    }
}
