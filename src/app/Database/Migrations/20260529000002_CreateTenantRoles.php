<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateTenantRoles extends Migration
{
    public function up()
    {
        // 1. Create tenant_roles table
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
            'name' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
            ],
            'description' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addForeignKey('tenant_id', 'tenants', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('tenant_roles');

        // 2. Modify users.employee_role column to be VARCHAR(100) NULL instead of strict ENUM
        $this->forge->modifyColumn('users', [
            'employee_role' => [
                'name'       => 'employee_role',
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
            ]
        ]);
    }

    public function down()
    {
        $this->forge->dropTable('tenant_roles', true);

        // Revert users.employee_role to ENUM (if wanted, but in practice, VARCHAR is fine. Let's write the revert anyway)
        $this->forge->modifyColumn('users', [
            'employee_role' => [
                'name'       => 'employee_role',
                'type'       => 'ENUM',
                'constraint' => ['veterinarian', 'groomer', 'trainer', 'receptionist'],
                'null'       => true,
            ]
        ]);
    }
}
