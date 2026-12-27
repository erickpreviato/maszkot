<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class Phase3And4OperationsAndScale extends Migration
{
    public function up()
    {
        // 1. Enhance tenants with hotel capacity & Asaas SaaS customer/subscription IDs
        $tenantAdd = [];
        if (!$this->db->fieldExists('hotel_capacity', 'tenants')) {
            $tenantAdd['hotel_capacity'] = ['type' => 'INT', 'constraint' => 11, 'default' => 15];
        }
        if (!$this->db->fieldExists('asaas_customer_id', 'tenants')) {
            $tenantAdd['asaas_customer_id'] = ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true];
        }
        if (!$this->db->fieldExists('asaas_subscription_id', 'tenants')) {
            $tenantAdd['asaas_subscription_id'] = ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true];
        }
        if (count($tenantAdd) > 0) {
            $this->forge->addColumn('tenants', $tenantAdd);
        }

        // 2. Add commission_pct to user_tenants and users
        if (!$this->db->fieldExists('commission_pct', 'user_tenants')) {
            $this->forge->addColumn('user_tenants', [
                'commission_pct' => ['type' => 'DECIMAL', 'constraint' => '5,2', 'default' => 0.00],
            ]);
        }
        if (!$this->db->fieldExists('commission_pct', 'users')) {
            $this->forge->addColumn('users', [
                'commission_pct' => ['type' => 'DECIMAL', 'constraint' => '5,2', 'default' => 0.00],
            ]);
        }

        // 3. Appointments & Hotel/Daycare Reservations
        if (!$this->db->tableExists('appointments')) {
            $this->forge->addField([
                'id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'tenant_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'client_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'pet_id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'service_id'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'employee_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'type'        => ['type' => 'ENUM', 'constraint' => ['service', 'hotel', 'daycare'], 'default' => 'service'],
                'start_at'    => ['type' => 'DATETIME'],
                'end_at'      => ['type' => 'DATETIME'],
                'status'      => ['type' => 'ENUM', 'constraint' => ['scheduled', 'in_progress', 'ready', 'completed', 'cancelled'], 'default' => 'scheduled'],
                'notes'       => ['type' => 'TEXT', 'null' => true],
                'created_at'  => ['type' => 'DATETIME', 'null' => true],
                'updated_at'  => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addPrimaryKey('id');
            $this->forge->addKey(['tenant_id', 'start_at']);
            $this->forge->addForeignKey('tenant_id', 'tenants', 'id', 'CASCADE', 'CASCADE');
            $this->forge->addForeignKey('client_id', 'clients', 'id', 'CASCADE', 'CASCADE');
            $this->forge->addForeignKey('pet_id', 'pets', 'id', 'CASCADE', 'CASCADE');
            $this->forge->addForeignKey('service_id', 'services', 'id', 'CASCADE', 'CASCADE');
            $this->forge->addForeignKey('employee_id', 'users', 'id', 'SET NULL', 'CASCADE');
            $this->forge->createTable('appointments');
        }

        // 4. Client Packages (session balances: e.g., 4 baths/month or 8 daycare days)
        if (!$this->db->tableExists('client_packages')) {
            $this->forge->addField([
                'id'             => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'tenant_id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'client_id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'pet_id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'service_id'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'name'           => ['type' => 'VARCHAR', 'constraint' => 150],
                'total_sessions' => ['type' => 'INT', 'constraint' => 11],
                'used_sessions'  => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
                'price_paid'     => ['type' => 'DECIMAL', 'constraint' => '10,2', 'default' => 0.00],
                'expires_at'     => ['type' => 'DATE', 'null' => true],
                'status'         => ['type' => 'ENUM', 'constraint' => ['active', 'completed', 'expired', 'cancelled'], 'default' => 'active'],
                'created_at'     => ['type' => 'DATETIME', 'null' => true],
                'updated_at'     => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addPrimaryKey('id');
            $this->forge->addKey(['tenant_id', 'client_id']);
            $this->forge->addForeignKey('tenant_id', 'tenants', 'id', 'CASCADE', 'CASCADE');
            $this->forge->addForeignKey('client_id', 'clients', 'id', 'CASCADE', 'CASCADE');
            $this->forge->addForeignKey('pet_id', 'pets', 'id', 'CASCADE', 'CASCADE');
            $this->forge->addForeignKey('service_id', 'services', 'id', 'CASCADE', 'CASCADE');
            $this->forge->createTable('client_packages');
        }

        // 5. Enhance bills & bill_items for Payment Methods, Online Checkout Links & Commissions
        $billAdd = [];
        if (!$this->db->fieldExists('payment_method', 'bills')) {
            $billAdd['payment_method'] = ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true];
        }
        if (!$this->db->fieldExists('gateway_provider', 'bills')) {
            $billAdd['gateway_provider'] = ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true];
        }
        if (!$this->db->fieldExists('gateway_payment_id', 'bills')) {
            $billAdd['gateway_payment_id'] = ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true];
        }
        if (!$this->db->fieldExists('payment_url', 'bills')) {
            $billAdd['payment_url'] = ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true];
        }
        if (!$this->db->fieldExists('paid_at', 'bills')) {
            $billAdd['paid_at'] = ['type' => 'DATETIME', 'null' => true];
        }
        if (count($billAdd) > 0) {
            $this->forge->addColumn('bills', $billAdd);
        }

        $itemAdd = [];
        if (!$this->db->fieldExists('commission_pct', 'bill_items')) {
            $itemAdd['commission_pct'] = ['type' => 'DECIMAL', 'constraint' => '5,2', 'default' => 0.00];
        }
        if (!$this->db->fieldExists('commission_amount', 'bill_items')) {
            $itemAdd['commission_amount'] = ['type' => 'DECIMAL', 'constraint' => '10,2', 'default' => 0.00];
        }
        if (!$this->db->fieldExists('package_id', 'bill_items')) {
            $itemAdd['package_id'] = ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true];
        }
        if (count($itemAdd) > 0) {
            $this->forge->addColumn('bill_items', $itemAdd);
        }

        // 6. Cash Movements (Real Cashier / Fluxo de Caixa)
        if (!$this->db->tableExists('cash_movements')) {
            $this->forge->addField([
                'id'             => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'tenant_id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'user_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'bill_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'type'           => ['type' => 'ENUM', 'constraint' => ['in', 'out'], 'default' => 'in'],
                'category'       => ['type' => 'VARCHAR', 'constraint' => 60, 'default' => 'Venda / Serviço'],
                'payment_method' => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'pix'],
                'description'    => ['type' => 'VARCHAR', 'constraint' => 255],
                'amount'         => ['type' => 'DECIMAL', 'constraint' => '10,2'],
                'occurred_at'    => ['type' => 'DATETIME'],
                'created_at'     => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addPrimaryKey('id');
            $this->forge->addKey(['tenant_id', 'occurred_at']);
            $this->forge->addForeignKey('tenant_id', 'tenants', 'id', 'CASCADE', 'CASCADE');
            $this->forge->addForeignKey('user_id', 'users', 'id', 'SET NULL', 'CASCADE');
            $this->forge->addForeignKey('bill_id', 'bills', 'id', 'SET NULL', 'CASCADE');
            $this->forge->createTable('cash_movements');
        }

        // 7. Tenant Payment Gateways (BYOK: Asaas, Mercado Pago, Stripe, InfinitePay, Pix Manual)
        if (!$this->db->tableExists('tenant_payment_gateways')) {
            $this->forge->addField([
                'id'                => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'tenant_id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'provider'          => ['type' => 'VARCHAR', 'constraint' => 40],
                'is_active'         => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'environment'       => ['type' => 'ENUM', 'constraint' => ['sandbox', 'production'], 'default' => 'sandbox'],
                'api_key_encrypted' => ['type' => 'TEXT', 'null' => true],
                'extra_config_json' => ['type' => 'TEXT', 'null' => true],
                'created_at'        => ['type' => 'DATETIME', 'null' => true],
                'updated_at'        => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addPrimaryKey('id');
            $this->forge->addUniqueKey(['tenant_id', 'provider']);
            $this->forge->addForeignKey('tenant_id', 'tenants', 'id', 'CASCADE', 'CASCADE');
            $this->forge->createTable('tenant_payment_gateways');
        }

        // 8. Real Notification Logs (Email active + Evolution WhatsApp ready) & Tenant Notification Settings
        if (!$this->db->tableExists('notification_logs')) {
            $this->forge->addField([
                'id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'tenant_id'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'client_id'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'channel'       => ['type' => 'ENUM', 'constraint' => ['email', 'whatsapp'], 'default' => 'email'],
                'recipient'     => ['type' => 'VARCHAR', 'constraint' => 255],
                'subject'       => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'message'       => ['type' => 'TEXT'],
                'status'        => ['type' => 'ENUM', 'constraint' => ['pending', 'sent', 'failed', 'simulated'], 'default' => 'pending'],
                'error_message' => ['type' => 'TEXT', 'null' => true],
                'sent_at'       => ['type' => 'DATETIME', 'null' => true],
                'created_at'    => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addPrimaryKey('id');
            $this->forge->addKey(['tenant_id', 'created_at']);
            $this->forge->addForeignKey('tenant_id', 'tenants', 'id', 'CASCADE', 'CASCADE');
            $this->forge->createTable('notification_logs');
        }

        if (!$this->db->tableExists('tenant_notification_settings')) {
            $this->forge->addField([
                'id'                          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'tenant_id'                   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'unique' => true],
                'email_enabled'               => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'whatsapp_enabled'            => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'evolution_url'               => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'evolution_instance'          => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
                'evolution_api_key_encrypted' => ['type' => 'TEXT', 'null' => true],
                'created_at'                  => ['type' => 'DATETIME', 'null' => true],
                'updated_at'                  => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addPrimaryKey('id');
            $this->forge->addForeignKey('tenant_id', 'tenants', 'id', 'CASCADE', 'CASCADE');
            $this->forge->createTable('tenant_notification_settings');
        }

        // 9. Super Admin SaaS Billing (Asaas Settings, SaaS Invoices, Global Audit Logs)
        if (!$this->db->tableExists('saas_settings')) {
            $this->forge->addField([
                'setting_key'   => ['type' => 'VARCHAR', 'constraint' => 80],
                'setting_value' => ['type' => 'TEXT', 'null' => true],
                'updated_at'    => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addPrimaryKey('setting_key');
            $this->forge->createTable('saas_settings');
        }

        if (!$this->db->tableExists('saas_invoices')) {
            $this->forge->addField([
                'id'                 => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'tenant_id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'plan_id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'description'        => ['type' => 'VARCHAR', 'constraint' => 255],
                'amount'             => ['type' => 'DECIMAL', 'constraint' => '10,2'],
                'due_date'           => ['type' => 'DATE'],
                'status'             => ['type' => 'ENUM', 'constraint' => ['pending', 'paid', 'overdue', 'cancelled'], 'default' => 'pending'],
                'gateway'            => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => 'asaas'],
                'gateway_invoice_id' => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
                'payment_url'        => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true],
                'paid_at'            => ['type' => 'DATETIME', 'null' => true],
                'created_at'         => ['type' => 'DATETIME', 'null' => true],
                'updated_at'         => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addPrimaryKey('id');
            $this->forge->addKey(['tenant_id', 'status']);
            $this->forge->addForeignKey('tenant_id', 'tenants', 'id', 'CASCADE', 'CASCADE');
            $this->forge->addForeignKey('plan_id', 'plans', 'id', 'SET NULL', 'CASCADE');
            $this->forge->createTable('saas_invoices');
        }

        if (!$this->db->tableExists('audit_logs')) {
            $this->forge->addField([
                'id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'actor_type' => ['type' => 'VARCHAR', 'constraint' => 30],
                'actor_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'tenant_id'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'action'     => ['type' => 'VARCHAR', 'constraint' => 100],
                'details'    => ['type' => 'TEXT', 'null' => true],
                'ip_address' => ['type' => 'VARCHAR', 'constraint' => 45, 'null' => true],
                'created_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addPrimaryKey('id');
            $this->forge->addKey(['actor_type', 'created_at']);
            $this->forge->createTable('audit_logs');
        }

        // 10. Mobile API Bearer Tokens (App-Ready iOS/Android)
        if (!$this->db->tableExists('api_tokens')) {
            $this->forge->addField([
                'id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'client_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'device_name'  => ['type' => 'VARCHAR', 'constraint' => 100, 'default' => 'Mobile App'],
                'token_hash'   => ['type' => 'VARCHAR', 'constraint' => 64, 'unique' => true],
                'last_used_at' => ['type' => 'DATETIME', 'null' => true],
                'expires_at'   => ['type' => 'DATETIME'],
                'revoked_at'   => ['type' => 'DATETIME', 'null' => true],
                'created_at'   => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addPrimaryKey('id');
            $this->forge->addForeignKey('client_id', 'clients', 'id', 'CASCADE', 'CASCADE');
            $this->forge->createTable('api_tokens');
        }

        // Backfill default Asaas SaaS settings & initial paid invoice records for existing active tenants
        $defaultSettings = [
            ['setting_key' => 'asaas_environment', 'setting_value' => 'sandbox', 'updated_at' => date('Y-m-d H:i:s')],
            ['setting_key' => 'asaas_webhook_token', 'setting_value' => bin2hex(random_bytes(16)), 'updated_at' => date('Y-m-d H:i:s')],
        ];
        foreach ($defaultSettings as $st) {
            if ($this->db->table('saas_settings')->where('setting_key', $st['setting_key'])->countAllResults() === 0) {
                $this->db->table('saas_settings')->insert($st);
            }
        }
    }

    public function down()
    {
        $this->forge->dropTable('api_tokens', true);
        $this->forge->dropTable('audit_logs', true);
        $this->forge->dropTable('saas_invoices', true);
        $this->forge->dropTable('saas_settings', true);
        $this->forge->dropTable('tenant_notification_settings', true);
        $this->forge->dropTable('notification_logs', true);
        $this->forge->dropTable('tenant_payment_gateways', true);
        $this->forge->dropTable('cash_movements', true);
        $this->forge->dropTable('client_packages', true);
        $this->forge->dropTable('appointments', true);
    }
}
