<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class Phase5NetworkEffectsAndPos extends Migration
{
    public function up()
    {
        // 1. Add source to appointments (business vs tutor_online)
        if (!$this->db->fieldExists('source', 'appointments')) {
            $this->forge->addColumn('appointments', [
                'source' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 30,
                    'default'    => 'business',
                    'after'      => 'status',
                ],
            ]);
        }

        // 2. Reviews (verified tutor reviews shown on /mapa and /{slug})
        if (!$this->db->tableExists('reviews')) {
            $this->forge->addField([
                'id'             => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'tenant_id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'client_id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'appointment_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'bill_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'rating'         => ['type' => 'TINYINT', 'constraint' => 1, 'unsigned' => true],
                'comment'        => ['type' => 'TEXT', 'null' => true],
                'is_verified'    => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'reply'          => ['type' => 'TEXT', 'null' => true],
                'replied_at'     => ['type' => 'DATETIME', 'null' => true],
                'created_at'     => ['type' => 'DATETIME', 'null' => true],
                'updated_at'     => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey(['tenant_id', 'created_at']);
            $this->forge->addKey(['client_id', 'tenant_id']);
            $this->forge->createTable('reviews', true);
        }

        // 3. Return Reminders (automated recurrence & vaccine reminder tracking)
        if (!$this->db->tableExists('return_reminders')) {
            $this->forge->addField([
                'id'              => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'tenant_id'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'client_id'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'pet_id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'service_id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'reminder_type'   => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => 'service_recurrence'],
                'reference_label' => ['type' => 'VARCHAR', 'constraint' => 255],
                'due_date'        => ['type' => 'DATE'],
                'status'          => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'sent'],
                'sent_at'         => ['type' => 'DATETIME', 'null' => true],
                'created_at'      => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey(['tenant_id', 'due_date']);
            $this->forge->addKey(['tenant_id', 'pet_id', 'reminder_type']);
            $this->forge->createTable('return_reminders', true);
        }

        // 4. Products (Physical Inventory for Pet Shops)
        if (!$this->db->tableExists('products')) {
            $this->forge->addField([
                'id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'tenant_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'name'        => ['type' => 'VARCHAR', 'constraint' => 180],
                'sku'         => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
                'category'    => ['type' => 'VARCHAR', 'constraint' => 60, 'default' => 'Ração'],
                'sale_price'  => ['type' => 'DECIMAL', 'constraint' => '10,2', 'default' => 0.00],
                'cost_price'  => ['type' => 'DECIMAL', 'constraint' => '10,2', 'default' => 0.00],
                'stock_qty'   => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
                'min_stock'   => ['type' => 'INT', 'constraint' => 11, 'default' => 5],
                'unit'        => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'un'],
                'active'      => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'deleted_at'  => ['type' => 'DATETIME', 'null' => true],
                'created_at'  => ['type' => 'DATETIME', 'null' => true],
                'updated_at'  => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey(['tenant_id', 'active']);
            $this->forge->createTable('products', true);
        }

        // 5. Stock Movements (Inventory Audit Trail)
        if (!$this->db->tableExists('stock_movements')) {
            $this->forge->addField([
                'id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'tenant_id'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'product_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'type'       => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'in'], // in, out, adjustment
                'quantity'   => ['type' => 'INT', 'constraint' => 11],
                'unit_price' => ['type' => 'DECIMAL', 'constraint' => '10,2', 'default' => 0.00],
                'reason'     => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'bill_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'user_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey(['tenant_id', 'product_id', 'created_at']);
            $this->forge->createTable('stock_movements', true);
        }

        // 6. Extend bills & bill_items to support POS retail sales & physical products
        if (!$this->db->fieldExists('customer_name', 'bills')) {
            $this->forge->addColumn('bills', [
                'customer_name' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 180,
                    'null'       => true,
                    'after'      => 'client_id',
                ],
            ]);
        }
        // Make bills.client_id nullable for walk-in POS sales
        $this->db->query('ALTER TABLE bills MODIFY client_id INT(11) UNSIGNED NULL');

        if (!$this->db->fieldExists('item_type', 'bill_items')) {
            $this->forge->addColumn('bill_items', [
                'item_type' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 20,
                    'default'    => 'service',
                    'after'      => 'bill_id',
                ],
                'product_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                    'after'      => 'service_id',
                ],
                'quantity' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'default'    => 1,
                    'after'      => 'price',
                ],
                'description' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                    'null'       => true,
                    'after'      => 'quantity',
                ],
            ]);
        }
        // Make bill_items.service_id & pet_id nullable for product items
        $this->db->query('ALTER TABLE bill_items MODIFY service_id INT(11) UNSIGNED NULL');
        $this->db->query('ALTER TABLE bill_items MODIFY pet_id INT(11) UNSIGNED NULL');

        // 7. PWA Push Subscriptions for Tutor Portal
        if (!$this->db->tableExists('push_subscriptions')) {
            $this->forge->addField([
                'id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'client_id'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'endpoint'   => ['type' => 'TEXT'],
                'p256dh'     => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'auth_key'   => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'user_agent' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'created_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('client_id');
            $this->forge->createTable('push_subscriptions', true);
        }

        // 8. Seed starter products & verified reviews if empty
        $now = date('Y-m-d H:i:s');
        $t1 = $this->db->table('tenants')->where('id', 1)->get()->getRow();
        if ($t1 && $this->db->table('products')->where('tenant_id', 1)->countAllResults() === 0) {
            $this->db->table('products')->insertBatch([
                [
                    'tenant_id'  => 1,
                    'name'       => 'Ração Super Premium Cães Adultos 15kg',
                    'sku'        => 'RAC-15KG',
                    'category'   => 'Ração',
                    'sale_price' => 219.90,
                    'cost_price' => 145.00,
                    'stock_qty'  => 18,
                    'min_stock'  => 5,
                    'unit'       => 'sc',
                    'active'     => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'tenant_id'  => 1,
                    'name'       => 'Petisco Natural Dental Stick (Pacote)',
                    'sku'        => 'PET-DENT',
                    'category'   => 'Petiscos',
                    'sale_price' => 28.50,
                    'cost_price' => 14.00,
                    'stock_qty'  => 32,
                    'min_stock'  => 8,
                    'unit'       => 'pct',
                    'active'     => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'tenant_id'  => 1,
                    'name'       => 'Antipulgas & Carrapatos Mastigável (10–20kg)',
                    'sku'        => 'MED-ANTP',
                    'category'   => 'Medicamentos',
                    'sale_price' => 139.00,
                    'cost_price' => 92.00,
                    'stock_qty'  => 4,
                    'min_stock'  => 5,
                    'unit'       => 'cx',
                    'active'     => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'tenant_id'  => 1,
                    'name'       => 'Shampoo Hipoalergênico Neutro 500ml',
                    'sku'        => 'HIG-SHMP',
                    'category'   => 'Higiene',
                    'sale_price' => 54.90,
                    'cost_price' => 29.00,
                    'stock_qty'  => 14,
                    'min_stock'  => 4,
                    'unit'       => 'fr',
                    'active'     => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            ]);
        }

        $client1 = $this->db->table('clients')->where('deleted_at', null)->orderBy('id', 'ASC')->get()->getRow();
        if ($t1 && $client1 && $this->db->table('reviews')->countAllResults() === 0) {
            $this->db->table('reviews')->insert([
                'tenant_id'   => 1,
                'client_id'   => $client1->id,
                'rating'      => 5,
                'comment'     => 'Atendimento impecável! Meu pet voltou cheiroso, calmo e ainda acompanhei tudo pelo Passaporte Digital.',
                'is_verified' => 1,
                'reply'       => 'Muito obrigado pelo carinho! Será sempre um prazer cuidar do seu pet por aqui.',
                'replied_at'  => $now,
                'created_at'  => date('Y-m-d H:i:s', strtotime('-4 days')),
                'updated_at'  => $now,
            ]);
            $t2 = $this->db->table('tenants')->where('id', 2)->get()->getRow();
            if ($t2) {
                $this->db->table('reviews')->insert([
                    'tenant_id'   => 2,
                    'client_id'   => $client1->id,
                    'rating'      => 5,
                    'comment'     => 'Estrutura incrível para hospedagem e creche, área verde espaçosa e equipe super atenciosa!',
                    'is_verified' => 1,
                    'created_at'  => date('Y-m-d H:i:s', strtotime('-2 days')),
                    'updated_at'  => $now,
                ]);
            }
        }
    }

    public function down()
    {
        $this->forge->dropTable('push_subscriptions', true);
        $this->forge->dropTable('stock_movements', true);
        $this->forge->dropTable('products', true);
        $this->forge->dropTable('return_reminders', true);
        $this->forge->dropTable('reviews', true);
    }
}
