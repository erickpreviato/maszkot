<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class Phase7VerifiedSocialGalleryAndPetDiary extends Migration
{
    public function up()
    {
        // 1. Add Social Media & Verified Partner Badge columns to tenants
        if (!$this->db->fieldExists('instagram', 'tenants')) {
            $this->forge->addColumn('tenants', [
                'instagram' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 120,
                    'null'       => true,
                    'after'      => 'phone',
                ],
                'tiktok' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 120,
                    'null'       => true,
                    'after'      => 'instagram',
                ],
                'facebook' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                    'null'       => true,
                    'after'      => 'tiktok',
                ],
                'website' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                    'null'       => true,
                    'after'      => 'facebook',
                ],
                'is_verified' => [
                    'type'       => 'TINYINT',
                    'constraint' => 1,
                    'default'    => 0,
                    'after'      => 'status',
                ],
                'verified_at' => [
                    'type'  => 'DATETIME',
                    'null'  => true,
                    'after' => 'is_verified',
                ],
                'verification_note' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 180,
                    'null'       => true,
                    'after'      => 'verified_at',
                ],
            ]);
            $this->db->query('CREATE INDEX idx_tenants_verified ON tenants (status, is_verified)');
        }

        // 2. Tenant Showcase / Portfolio Gallery (up to 6 photos shown on /{slug})
        if (!$this->db->tableExists('tenant_photos')) {
            $this->forge->addField([
                'id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'tenant_id'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'photo_path' => ['type' => 'VARCHAR', 'constraint' => 255],
                'caption'    => ['type' => 'VARCHAR', 'constraint' => 180, 'null' => true],
                'created_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey(['tenant_id', 'created_at']);
            $this->forge->createTable('tenant_photos', true);
        }

        // 3. Real-Time Pet Care Diary Updates with Photos (inspired by Petme)
        if (!$this->db->tableExists('pet_updates')) {
            $this->forge->addField([
                'id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'tenant_id'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'pet_id'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'client_id'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'user_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'checkin_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'mood'       => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'happy'], // happy, walking, playing, eating, resting, bath_done
                'message'    => ['type' => 'TEXT'],
                'photo_path' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'created_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey(['client_id', 'created_at']);
            $this->forge->addKey(['tenant_id', 'pet_id', 'created_at']);
            $this->forge->createTable('pet_updates', true);
        }

        // Seed verified badge + demo Instagram handles on initial active showcase partners
        $now = date('Y-m-d H:i:s');
        $this->db->table('tenants')->where('slug', 'maszkot-petshop-centro')->update([
            'instagram'         => '@maszkotpetshop',
            'is_verified'       => 1,
            'verified_at'       => $now,
            'verification_note' => 'CNPJ e documentação verificados pela equipe Maszkot',
        ]);
        $this->db->table('tenants')->where('slug', 'ana-pet-sitter-sp')->update([
            'instagram'         => '@anaclarapetsitter',
            'is_verified'       => 1,
            'verified_at'       => $now,
            'verification_note' => 'Identidade (CPF) e certificado de primeiros socorros pet verificados',
        ]);
    }

    public function down()
    {
        $this->forge->dropTable('pet_updates', true);
        $this->forge->dropTable('tenant_photos', true);
    }
}
