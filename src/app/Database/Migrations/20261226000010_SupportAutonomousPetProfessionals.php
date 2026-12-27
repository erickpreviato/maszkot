<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class SupportAutonomousPetProfessionals extends Migration
{
    public function up()
    {
        // 1. Extend tenants to support independent / autonomous pet professionals (CPF / MEI)
        if (!$this->db->fieldExists('business_type', 'tenants')) {
            $this->forge->addColumn('tenants', [
                'business_type' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 25,
                    'default'    => 'establishment', // establishment | autonomous
                    'after'      => 'segment',
                ],
                'service_mode' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 25,
                    'default'    => 'local', // local | home_visit | both
                    'after'      => 'business_type',
                ],
                'service_radius_km' => [
                    'type'       => 'INT',
                    'constraint' => 5,
                    'unsigned'   => true,
                    'default'    => 10,
                    'after'      => 'service_mode',
                ],
                'hide_exact_address' => [
                    'type'       => 'TINYINT',
                    'constraint' => 1,
                    'default'    => 0,
                    'after'      => 'service_radius_km',
                ],
            ]);
            $this->db->query('CREATE INDEX idx_tenants_type_mode ON tenants (status, business_type, service_mode)');
        }

        // 2. Extend appointments to hold client's home address for home_visit bookings
        if (!$this->db->fieldExists('service_address', 'appointments')) {
            $this->forge->addColumn('appointments', [
                'service_address' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                    'null'       => true,
                    'after'      => 'notes',
                ],
            ]);
        }

        // 3. Seed one active Autonomous Professional showcase (Pet Sitter & Dog Walker) for /mapa
        $existsAuto = $this->db->table('tenants')->where('slug', 'ana-pet-sitter-sp')->countAllResults();
        if ($existsAuto === 0) {
            $now = date('Y-m-d H:i:s');
            $starterPlan = $this->db->table('plans')->orderBy('price', 'ASC')->get()->getRow();
            $this->db->table('tenants')->insert([
                'company_name'        => 'Ana Clara — Pet Sitter & Dog Walker',
                'slug'                => 'ana-pet-sitter-sp',
                'segment'             => 'pet_sitter',
                'business_type'       => 'autonomous',
                'service_mode'        => 'home_visit',
                'service_radius_km'   => 12,
                'hide_exact_address'  => 1,
                'cnpj_cpf'            => '321.654.987-00',
                'phone'               => '11988887766',
                'address'             => 'Região de Pinheiros e Jardins',
                'city'                => 'São Paulo',
                'state'               => 'SP',
                'latitude'            => -23.5667000,
                'longitude'           => -46.6915000,
                'opening_hours'       => 'Todos os dias: 07:00 às 21:00',
                'bio'                 => 'Pet Sitter certificada em primeiros socorros pet e Dog Walker com passeios individuais e relatórios com fotos em tempo real.',
                'primary_color'       => '#db2777',
                'secondary_color'     => '#9333ea',
                'status'              => 'active',
                'subscription_status' => 'active',
                'plan_id'             => $starterPlan ? $starterPlan->id : null,
                'created_at'          => $now,
                'updated_at'          => $now,
            ]);
            $autoId = (int) $this->db->insertID();

            if ($autoId > 0) {
                $this->db->table('services')->insertBatch([
                    [
                        'tenant_id'  => $autoId,
                        'name'       => 'Visita Pet Sitter na Casa do Tutor (1h)',
                        'price'      => 70.00,
                        'duration'   => 60,
                        'type'       => 'unit',
                        'recurrence' => 'single',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ],
                    [
                        'tenant_id'  => $autoId,
                        'name'       => 'Passeio Individual Dog Walker (45 min)',
                        'price'      => 45.00,
                        'duration'   => 45,
                        'type'       => 'unit',
                        'recurrence' => 'weekly',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ],
                    [
                        'tenant_id'  => $autoId,
                        'name'       => 'Pacote Mensal (12 Passeios)',
                        'price'      => 480.00,
                        'duration'   => 45,
                        'type'       => 'unit',
                        'recurrence' => 'monthly',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ],
                ]);
            }
        }
    }

    public function down()
    {
        $this->db->table('tenants')->where('slug', 'ana-pet-sitter-sp')->delete();
    }
}
