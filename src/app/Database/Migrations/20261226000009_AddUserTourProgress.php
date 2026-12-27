<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddUserTourProgress extends Migration
{
    public function up()
    {
        if (!$this->db->tableExists('user_tour_progress')) {
            $this->forge->addField([
                'id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'actor_type' => ['type' => 'VARCHAR', 'constraint' => 20], // 'business' | 'client'
                'actor_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'module_key' => ['type' => 'VARCHAR', 'constraint' => 60], // e.g. 'dashboard', 'pos', 'appointments', or '*'
                'dismissed'  => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'created_at' => ['type' => 'DATETIME', 'null' => true],
                'updated_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey(['actor_type', 'actor_id', 'module_key'], 'uk_tour_actor_module');
            $this->forge->createTable('user_tour_progress', true);
        }
    }

    public function down()
    {
        $this->forge->dropTable('user_tour_progress', true);
    }
}
