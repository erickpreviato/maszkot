<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class Phase1SecurityAndArchitecture extends Migration
{
    public function up()
    {
        // 1. Soft Deletes (deleted_at) on core tables to preserve financial/audit history
        $softDeleteTables = ['tenants', 'users', 'clients', 'pets', 'services', 'tenant_roles'];
        foreach ($softDeleteTables as $table) {
            if ($this->db->tableExists($table) && !$this->db->fieldExists('deleted_at', $table)) {
                $this->forge->addColumn($table, [
                    'deleted_at' => [
                        'type' => 'DATETIME',
                        'null' => true,
                    ],
                ]);
            }
        }

        // 2. Make pets.tenant_id nullable (Pet belongs to Client/Tutor; linked to Tenants via pet_tenants)
        if ($this->db->tableExists('pets') && $this->db->fieldExists('tenant_id', 'pets')) {
            $this->forge->modifyColumn('pets', [
                'tenant_id' => [
                    'name'       => 'tenant_id',
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                ],
            ]);
        }

        // 3. Create pet_tenants (N:N mapping for Unified Pet Passport + private internal notes per store)
        if (!$this->db->tableExists('pet_tenants')) {
            $this->forge->addField([
                'id' => [
                    'type'           => 'INT',
                    'constraint'     => 11,
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'pet_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                ],
                'tenant_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                ],
                'internal_notes' => [
                    'type' => 'TEXT',
                    'null' => true,
                ],
                'created_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
            ]);
            $this->forge->addPrimaryKey('id');
            $this->forge->addUniqueKey(['pet_id', 'tenant_id']);
            $this->forge->addForeignKey('pet_id', 'pets', 'id', 'CASCADE', 'CASCADE');
            $this->forge->addForeignKey('tenant_id', 'tenants', 'id', 'CASCADE', 'CASCADE');
            $this->forge->createTable('pet_tenants');
        }

        // 4. Backfill pet_tenants from existing pets.tenant_id and deduplicate identical tutor pets across tenants
        $existingPets = $this->db->table('pets')
            ->where('deleted_at', null)
            ->orderBy('id', 'ASC')
            ->get()
            ->getResult();

        $canonicalByClientName = [];
        foreach ($existingPets as $pet) {
            $key = $pet->client_id . '::' . mb_strtolower(trim((string) $pet->name));

            if (!isset($canonicalByClientName[$key])) {
                $canonicalByClientName[$key] = $pet->id;
                if (!empty($pet->tenant_id)) {
                    $this->linkPetToTenant((int) $pet->id, (int) $pet->tenant_id);
                }
            } else {
                // Duplicate pet created by legacy per-tenant seeding: merge relations into canonical pet
                $canonicalId = $canonicalByClientName[$key];
                if (!empty($pet->tenant_id)) {
                    $this->linkPetToTenant((int) $canonicalId, (int) $pet->tenant_id);
                }

                $this->db->table('checkins')->where('pet_id', $pet->id)->update(['pet_id' => $canonicalId]);
                $this->db->table('bill_items')->where('pet_id', $pet->id)->update(['pet_id' => $canonicalId]);
                $this->db->table('vaccines')->where('pet_id', $pet->id)->update(['pet_id' => $canonicalId]);

                // Soft-delete duplicate pet record
                $this->db->table('pets')->where('id', $pet->id)->update([
                    'deleted_at' => date('Y-m-d H:i:s'),
                ]);
            }
        }

        // 5. Create role_permissions table for real per-tenant RBAC
        if (!$this->db->tableExists('role_permissions')) {
            $this->forge->addField([
                'id' => [
                    'type'           => 'INT',
                    'constraint'     => 11,
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'tenant_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                ],
                'role_key' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 100,
                ],
                'permission' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 80,
                ],
                'created_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
            ]);
            $this->forge->addPrimaryKey('id');
            $this->forge->addUniqueKey(['tenant_id', 'role_key', 'permission']);
            $this->forge->addForeignKey('tenant_id', 'tenants', 'id', 'CASCADE', 'CASCADE');
            $this->forge->createTable('role_permissions');
        }
    }

    private function linkPetToTenant(int $petId, int $tenantId): void
    {
        $exists = $this->db->table('pet_tenants')
            ->where('pet_id', $petId)
            ->where('tenant_id', $tenantId)
            ->countAllResults();

        if ($exists === 0) {
            $this->db->table('pet_tenants')->insert([
                'pet_id'     => $petId,
                'tenant_id'  => $tenantId,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        }
    }

    public function down()
    {
        $this->forge->dropTable('role_permissions', true);
        $this->forge->dropTable('pet_tenants', true);

        $softDeleteTables = ['tenants', 'users', 'clients', 'pets', 'services', 'tenant_roles'];
        foreach ($softDeleteTables as $table) {
            if ($this->db->tableExists($table) && $this->db->fieldExists('deleted_at', $table)) {
                $this->forge->dropColumn($table, 'deleted_at');
            }
        }
    }
}
