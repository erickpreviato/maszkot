<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class Phase2OnboardingTrialAndWhitelabel extends Migration
{
    public function up()
    {
        // 1. Add Whitelabel, Slug, Segment, Storefront & Trial columns to tenants
        $tenantCols = [
            'slug' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
                'unique'     => true,
            ],
            'segment' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'null'       => true,
            ],
            'logo' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'primary_color' => [
                'type'       => 'VARCHAR',
                'constraint' => 7,
                'default'    => '#4f46e5',
            ],
            'secondary_color' => [
                'type'       => 'VARCHAR',
                'constraint' => 7,
                'default'    => '#7c3aed',
            ],
            'phone' => [
                'type'       => 'VARCHAR',
                'constraint' => 30,
                'null'       => true,
            ],
            'address' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'bio' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'opening_hours' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'trial_ends_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'subscription_status' => [
                'type'       => 'ENUM',
                'constraint' => ['trial', 'active', 'expired', 'suspended'],
                'default'    => 'trial',
            ],
        ];

        $toAdd = [];
        foreach ($tenantCols as $col => $def) {
            if (!$this->db->fieldExists($col, 'tenants')) {
                $toAdd[$col] = $def;
            }
        }
        if (count($toAdd) > 0) {
            $this->forge->addColumn('tenants', $toAdd);
        }

        // 2. Add must_set_password flag to users (for OTP-first onboarding)
        if (!$this->db->fieldExists('must_set_password', 'users')) {
            $this->forge->addColumn('users', [
                'must_set_password' => [
                    'type'       => 'TINYINT',
                    'constraint' => 1,
                    'default'    => 0,
                ],
            ]);
        }

        // 3. Create user_tenants pivot (allows one owner to manage multiple establishments/units)
        if (!$this->db->tableExists('user_tenants')) {
            $this->forge->addField([
                'id' => [
                    'type'           => 'INT',
                    'constraint'     => 11,
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'user_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                ],
                'tenant_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                ],
                'role' => [
                    'type'       => 'ENUM',
                    'constraint' => ['admin', 'employee'],
                    'default'    => 'admin',
                ],
                'employee_role' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 100,
                    'null'       => true,
                ],
                'created_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
            ]);
            $this->forge->addPrimaryKey('id');
            $this->forge->addUniqueKey(['user_id', 'tenant_id']);
            $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'CASCADE');
            $this->forge->addForeignKey('tenant_id', 'tenants', 'id', 'CASCADE', 'CASCADE');
            $this->forge->createTable('user_tenants');
        }

        // 4. Create auth_otps table for passwordless email verification codes
        if (!$this->db->tableExists('auth_otps')) {
            $this->forge->addField([
                'id' => [
                    'type'           => 'INT',
                    'constraint'     => 11,
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'email' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                ],
                'name' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                    'null'       => true,
                ],
                'code_hash' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                ],
                'purpose' => [
                    'type'       => 'ENUM',
                    'constraint' => ['business_signup', 'password_reset', 'client_login'],
                    'default'    => 'business_signup',
                ],
                'attempts' => [
                    'type'       => 'TINYINT',
                    'constraint' => 3,
                    'unsigned'   => true,
                    'default'    => 0,
                ],
                'expires_at' => [
                    'type' => 'DATETIME',
                ],
                'used_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
                'created_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
            ]);
            $this->forge->addPrimaryKey('id');
            $this->forge->addKey(['email', 'purpose']);
            $this->forge->createTable('auth_otps');
        }

        // 5. Backfill slugs, colors & subscription_status for existing tenants
        $tenants = $this->db->table('tenants')->get()->getResult();
        $usedSlugs = [];
        foreach ($tenants as $t) {
            $base = strtolower(trim((string) preg_replace('/[^a-zA-Z0-9]+/', '-', $this->removeAccents((string) $t->company_name)), '-'));
            if ($base === '') {
                $base = 'loja-' . $t->id;
            }
            $slug = $base;
            $i = 2;
            while (in_array($slug, $usedSlugs, true)) {
                $slug = $base . '-' . $i;
                $i++;
            }
            $usedSlugs[] = $slug;

            $subStatus = $t->status === 'suspended' ? 'suspended' : 'active';
            $update = [
                'subscription_status' => $subStatus,
                'primary_color'       => $t->id == 1 ? '#4f46e5' : ($t->id == 2 ? '#0d9488' : '#e11d48'),
                'secondary_color'     => $t->id == 1 ? '#7c3aed' : ($t->id == 2 ? '#0284c7' : '#f97316'),
                'opening_hours'       => 'Seg a Sáb: 08:00 às 19:00',
                'phone'               => '1199999000' . $t->id,
                'bio'                 => 'Cuidamos do seu melhor amigo com carinho, transparência e segurança.',
            ];
            if (empty($t->slug)) {
                $update['slug'] = $slug;
            }
            $this->db->table('tenants')->where('id', $t->id)->update($update);
        }

        // 6. Backfill user_tenants for existing business users
        $bizUsers = $this->db->table('users')
            ->whereIn('role', ['admin', 'employee'])
            ->where('tenant_id IS NOT NULL', null, false)
            ->get()
            ->getResult();

        foreach ($bizUsers as $u) {
            $exists = $this->db->table('user_tenants')
                ->where('user_id', $u->id)
                ->where('tenant_id', $u->tenant_id)
                ->countAllResults();
            if ($exists === 0) {
                $this->db->table('user_tenants')->insert([
                    'user_id'       => $u->id,
                    'tenant_id'     => $u->tenant_id,
                    'role'          => $u->role,
                    'employee_role' => $u->employee_role,
                    'created_at'    => $u->created_at ?? date('Y-m-d H:i:s'),
                ]);
            }
        }
    }

    private function removeAccents(string $str): string
    {
        $map = [
            'á'=>'a','à'=>'a','ã'=>'a','â'=>'a','ä'=>'a','Á'=>'a','À'=>'a','Ã'=>'a','Â'=>'a','Ä'=>'a',
            'é'=>'e','è'=>'e','ê'=>'e','ë'=>'e','É'=>'e','È'=>'e','Ê'=>'e','Ë'=>'e',
            'í'=>'i','ì'=>'i','î'=>'i','ï'=>'i','Í'=>'i','Ì'=>'i','Î'=>'i','Ï'=>'i',
            'ó'=>'o','ò'=>'o','õ'=>'o','ô'=>'o','ö'=>'o','Ó'=>'o','Ò'=>'o','Õ'=>'o','Ô'=>'o','Ö'=>'o',
            'ú'=>'u','ù'=>'u','û'=>'u','ü'=>'u','Ú'=>'u','Ù'=>'u','Û'=>'u','Ü'=>'u',
            'ç'=>'c','Ç'=>'c','ñ'=>'n','Ñ'=>'n',
        ];
        return strtr($str, $map);
    }

    public function down()
    {
        $this->forge->dropTable('auth_otps', true);
        $this->forge->dropTable('user_tenants', true);

        if ($this->db->fieldExists('must_set_password', 'users')) {
            $this->forge->dropColumn('users', 'must_set_password');
        }

        $cols = ['slug', 'segment', 'logo', 'primary_color', 'secondary_color', 'phone', 'address', 'bio', 'opening_hours', 'trial_ends_at', 'subscription_status'];
        foreach ($cols as $col) {
            if ($this->db->fieldExists($col, 'tenants')) {
                $this->forge->dropColumn('tenants', $col);
            }
        }
    }
}
