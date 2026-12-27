<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddUserDashboardLayouts extends Migration
{
    public function up()
    {
        if (!$this->db->tableExists('user_dashboard_layouts')) {
            $this->forge->addField([
                'id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'user_id'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'tenant_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'layout_json' => ['type' => 'LONGTEXT'],
                'created_at'  => ['type' => 'DATETIME', 'null' => true],
                'updated_at'  => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey(['user_id', 'tenant_id'], 'uk_dash_layout_user_tenant');
            $this->forge->createTable('user_dashboard_layouts', true);
        }
    }

    public function down()
    {
        $this->forge->dropTable('user_dashboard_layouts', true);
    }
}
