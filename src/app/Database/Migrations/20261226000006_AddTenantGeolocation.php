<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddTenantGeolocation extends Migration
{
    public function up()
    {
        $cols = [];
        if (!$this->db->fieldExists('city', 'tenants')) {
            $cols['city'] = ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true];
        }
        if (!$this->db->fieldExists('state', 'tenants')) {
            $cols['state'] = ['type' => 'VARCHAR', 'constraint' => 2, 'null' => true];
        }
        if (!$this->db->fieldExists('latitude', 'tenants')) {
            $cols['latitude'] = ['type' => 'DECIMAL', 'constraint' => '10,7', 'null' => true];
        }
        if (!$this->db->fieldExists('longitude', 'tenants')) {
            $cols['longitude'] = ['type' => 'DECIMAL', 'constraint' => '10,7', 'null' => true];
        }
        if (count($cols) > 0) {
            $this->forge->addColumn('tenants', $cols);
        }

        // Composite index for fast geo/bounding-box queries at scale
        $indexes = $this->db->getIndexData('tenants');
        if (!isset($indexes['idx_tenants_geo'])) {
            $this->db->query('CREATE INDEX idx_tenants_geo ON tenants (status, latitude, longitude)');
        }

        // Backfill real Brazilian coordinates for existing seeded establishments
        $defaults = [
            1 => ['city' => 'São Paulo', 'state' => 'SP', 'latitude' => -23.5614140, 'longitude' => -46.6558819],
            2 => ['city' => 'Santos',    'state' => 'SP', 'latitude' => -23.9678820, 'longitude' => -46.3322490],
            3 => ['city' => 'Curitiba',  'state' => 'PR', 'latitude' => -25.4289541, 'longitude' => -49.2671370],
        ];

        $tenants = $this->db->table('tenants')->get()->getResult();
        foreach ($tenants as $t) {
            if ($t->latitude === null || $t->longitude === null) {
                $d = $defaults[(int) $t->id] ?? ['city' => 'São Paulo', 'state' => 'SP', 'latitude' => -23.5505199, 'longitude' => -46.6333094];
                $this->db->table('tenants')->where('id', $t->id)->update($d);
            }
        }
    }

    public function down()
    {
        $cols = ['city', 'state', 'latitude', 'longitude'];
        foreach ($cols as $c) {
            if ($this->db->fieldExists($c, 'tenants')) {
                $this->forge->dropColumn('tenants', $c);
            }
        }
    }
}
