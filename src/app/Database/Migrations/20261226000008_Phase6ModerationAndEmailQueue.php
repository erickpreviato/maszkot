<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class Phase6ModerationAndEmailQueue extends Migration
{
    public function up()
    {
        // 1. Add moderation & abuse-reporting fields to reviews
        if (!$this->db->fieldExists('moderation_status', 'reviews')) {
            $this->forge->addColumn('reviews', [
                'moderation_status' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 25,
                    'default'    => 'approved', // approved, pending_review, rejected
                    'after'      => 'is_verified',
                ],
                'moderation_reason' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                    'null'       => true,
                    'after'      => 'moderation_status',
                ],
                'moderation_source' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 30,
                    'default'    => 'auto_clean', // auto_clean, local_filter, ai_openai, ai_gemini, tenant_report, superadmin
                    'after'      => 'moderation_reason',
                ],
                'reported_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                    'after' => 'moderation_source',
                ],
                'report_reason' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                    'null'       => true,
                    'after'      => 'reported_at',
                ],
            ]);
            $this->db->query('CREATE INDEX idx_reviews_mod_status ON reviews (tenant_id, moderation_status, created_at)');
        }

        // 2. Central Email Queue (Outbox for ALL platform & tenant emails)
        if (!$this->db->tableExists('email_queue')) {
            $this->forge->addField([
                'id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'tenant_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'client_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'priority'     => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'normal'], // critical (instant) | normal (cron queue)
                'category'     => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => 'general'], // otp, password_reset, appointment, pet_ready, invoice, reminder, review_invite, saas_billing
                'to_email'     => ['type' => 'VARCHAR', 'constraint' => 255],
                'to_name'      => ['type' => 'VARCHAR', 'constraint' => 180, 'null' => true],
                'from_name'    => ['type' => 'VARCHAR', 'constraint' => 180, 'default' => 'Maszkot'],
                'reply_to'     => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'subject'      => ['type' => 'VARCHAR', 'constraint' => 255],
                'body_html'    => ['type' => 'LONGTEXT'],
                'body_text'    => ['type' => 'TEXT', 'null' => true],
                'status'       => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'pending'], // pending, processing, sent, failed
                'attempts'     => ['type' => 'TINYINT', 'constraint' => 3, 'unsigned' => true, 'default' => 0],
                'max_attempts' => ['type' => 'TINYINT', 'constraint' => 3, 'unsigned' => true, 'default' => 3],
                'last_error'   => ['type' => 'TEXT', 'null' => true],
                'scheduled_at' => ['type' => 'DATETIME', 'null' => true],
                'sent_at'      => ['type' => 'DATETIME', 'null' => true],
                'created_at'   => ['type' => 'DATETIME', 'null' => true],
                'updated_at'   => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey(['status', 'scheduled_at']);
            $this->forge->addKey(['tenant_id', 'created_at']);
            $this->forge->addKey(['category', 'created_at']);
            $this->forge->createTable('email_queue', true);
        }
    }

    public function down()
    {
        $this->forge->dropTable('email_queue', true);
    }
}
