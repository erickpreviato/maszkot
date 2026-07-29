<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run()
    {
        $db = \Config\Database::connect();
        $passwordHash = password_hash('123456', PASSWORD_BCRYPT);

        // 1. SEED PLANS
        $plans = [
            [
                'name'        => 'Plano Básico',
                'price'       => 99.00,
                'limit_pets'  => 20,
                'limit_users' => 3,
                'created_at'  => date('Y-m-d H:i:s'),
                'updated_at'  => date('Y-m-d H:i:s')
            ],
            [
                'name'        => 'Plano Intermediário',
                'price'       => 199.00,
                'limit_pets'  => 100,
                'limit_users' => 10,
                'created_at'  => date('Y-m-d H:i:s'),
                'updated_at'  => date('Y-m-d H:i:s')
            ],
            [
                'name'        => 'Plano Pro',
                'price'       => 399.00,
                'limit_pets'  => 0, // unlimited
                'limit_users' => 0, // unlimited
                'created_at'  => date('Y-m-d H:i:s'),
                'updated_at'  => date('Y-m-d H:i:s')
            ]
        ];
        $db->table('plans')->insertBatch($plans);

        // 2. SEED TENANTS
        $tenants = [
            [
                'company_name' => 'Maszkot Petshop Centro',
                'cnpj_cpf'     => '12.345.678/0001-99',
                'status'       => 'active',
                'plan_id'      => 2, // Intermediário
                'created_at'   => date('Y-m-d H:i:s', strtotime('-3 months')),
                'updated_at'   => date('Y-m-d H:i:s', strtotime('-3 months'))
            ],
            [
                'company_name' => 'Hotel & Creche Maszkot Beach',
                'cnpj_cpf'     => '98.765.432/0001-00',
                'status'       => 'active',
                'plan_id'      => 3, // Pro
                'created_at'   => date('Y-m-d H:i:s', strtotime('-2 months')),
                'updated_at'   => date('Y-m-d H:i:s', strtotime('-2 months'))
            ],
            [
                'company_name' => 'Clínica Veterinária Maszkot Hills',
                'cnpj_cpf'     => '45.678.901/0001-22',
                'status'       => 'suspended', // Suspensa por faturamento
                'plan_id'      => 1, // Básico
                'created_at'   => date('Y-m-d H:i:s', strtotime('-5 months')),
                'updated_at'   => date('Y-m-d H:i:s', strtotime('-5 months'))
            ]
        ];
        $db->table('tenants')->insertBatch($tenants);

        // 3. SEED USERS
        $users = [
            // Super Admin (SaaS Portal)
            [
                'tenant_id'     => null,
                'name'          => 'Admin Maszkot',
                'email'         => 'admin@maszkot.com.br',
                'password'      => $passwordHash,
                'role'          => 'superadmin',
                'employee_role' => null,
                'status'        => 'active',
                'created_at'    => date('Y-m-d H:i:s', strtotime('-6 months')),
                'updated_at'    => date('Y-m-d H:i:s', strtotime('-6 months'))
            ],
            // Tenant 1 (Maszkot Petshop Centro)
            [
                'tenant_id'     => 1,
                'name'          => 'Carlos Dono Centro',
                'email'         => 'dono@petmaszkot.com.br',
                'password'      => $passwordHash,
                'role'          => 'admin',
                'employee_role' => null,
                'status'        => 'active',
                'created_at'    => date('Y-m-d H:i:s', strtotime('-3 months')),
                'updated_at'    => date('Y-m-d H:i:s', strtotime('-3 months'))
            ],
            [
                'tenant_id'     => 1,
                'name'          => 'Ana Tosadora',
                'email'         => 'ana@petmaszkot.com.br',
                'password'      => $passwordHash,
                'role'          => 'employee',
                'employee_role' => 'groomer',
                'status'        => 'active',
                'created_at'    => date('Y-m-d H:i:s', strtotime('-2 months')),
                'updated_at'    => date('Y-m-d H:i:s', strtotime('-2 months'))
            ],
            [
                'tenant_id'     => 1,
                'name'          => 'Dr. Marcos Veterinário',
                'email'         => 'marcos@petmaszkot.com.br',
                'password'      => $passwordHash,
                'role'          => 'employee',
                'employee_role' => 'veterinarian',
                'status'        => 'active',
                'created_at'    => date('Y-m-d H:i:s', strtotime('-2 months')),
                'updated_at'    => date('Y-m-d H:i:s', strtotime('-2 months'))
            ],
            // Tenant 2 (Hotel & Creche Maszkot Beach)
            [
                'tenant_id'     => 2,
                'name'          => 'Beatriz Hoteleira',
                'email'         => 'dono@hotelmaszkot.com.br',
                'password'      => $passwordHash,
                'role'          => 'admin',
                'employee_role' => null,
                'status'        => 'active',
                'created_at'    => date('Y-m-d H:i:s', strtotime('-2 months')),
                'updated_at'    => date('Y-m-d H:i:s', strtotime('-2 months'))
            ],
            [
                'tenant_id'     => 2,
                'name'          => 'Lucas Recepcionista',
                'email'         => 'lucas@hotelmaszkot.com.br',
                'password'      => $passwordHash,
                'role'          => 'employee',
                'employee_role' => 'receptionist',
                'status'        => 'active',
                'created_at'    => date('Y-m-d H:i:s', strtotime('-1 months')),
                'updated_at'    => date('Y-m-d H:i:s', strtotime('-1 months'))
            ]
        ];
        $db->table('users')->insertBatch($users);

        // 4. SEED CLIENTS (Tutors)
        $clients = [
            [
                'name'       => 'Erick Tutor',
                'email'      => 'tutor@exemplo.com',
                'password'   => $passwordHash,
                'cpf'        => '123.456.789-00',
                'phone'      => '11987654321',
                'created_at' => date('Y-m-d H:i:s', strtotime('-3 months')),
                'updated_at' => date('Y-m-d H:i:s', strtotime('-3 months'))
            ],
            [
                'name'       => 'Mariana Silva',
                'email'      => 'mariana@exemplo.com',
                'password'   => $passwordHash,
                'cpf'        => '987.654.321-11',
                'phone'      => '21999998888',
                'created_at' => date('Y-m-d H:i:s', strtotime('-2 months')),
                'updated_at' => date('Y-m-d H:i:s', strtotime('-2 months'))
            ]
        ];
        $db->table('clients')->insertBatch($clients);

        // 5. SEED CLIENT_TENANTS
        $clientTenants = [
            // Erick has pet relations in both Tenant 1 and Tenant 2!
            [
                'client_id'  => 1,
                'tenant_id'  => 1,
                'created_at' => date('Y-m-d H:i:s', strtotime('-3 months'))
            ],
            [
                'client_id'  => 1,
                'tenant_id'  => 2,
                'created_at' => date('Y-m-d H:i:s', strtotime('-2 months'))
            ],
            // Mariana is only associated with Tenant 1
            [
                'client_id'  => 2,
                'tenant_id'  => 1,
                'created_at' => date('Y-m-d H:i:s', strtotime('-2 months'))
            ]
        ];
        $db->table('client_tenants')->insertBatch($clientTenants);

        // 6. SEED PETS
        $pets = [
            [
                'tenant_id'            => 1,
                'client_id'            => 1, // Erick
                'name'                 => 'Luke',
                'breed'                => 'Golden Retriever',
                'size'                 => 'large',
                'temperament'          => 'Super dócil, ativo e muito carinhoso',
                'medical_restrictions' => 'Nenhuma',
                'allergies'            => 'Alergia a shampoos com fragrância forte de coco',
                'photo'                => null,
                'created_at'           => date('Y-m-d H:i:s', strtotime('-3 months')),
                'updated_at'           => date('Y-m-d H:i:s', strtotime('-3 months'))
            ],
            [
                'tenant_id'            => 1,
                'client_id'            => 1, // Erick
                'name'                 => 'Mel',
                'breed'                => 'Shih Tzu',
                'size'                 => 'small',
                'temperament'          => 'Extremamente calma, dorminhoca e tímida',
                'medical_restrictions' => 'Problema de coluna leve. Evitar pegar no colo de forma abrupta',
                'allergies'            => 'Sensibilidade na pele, usar sabão neutro hipoalergênico',
                'photo'                => null,
                'created_at'           => date('Y-m-d H:i:s', strtotime('-3 months')),
                'updated_at'           => date('Y-m-d H:i:s', strtotime('-3 months'))
            ],
            [
                'tenant_id'            => 1,
                'client_id'            => 2, // Mariana
                'name'                 => 'Thor',
                'breed'                => 'Pastor Alemão',
                'size'                 => 'large',
                'temperament'          => 'Brincalhão, protetor e late para cães desconhecidos',
                'medical_restrictions' => 'Nenhuma',
                'allergies'            => 'Nenhuma',
                'photo'                => null,
                'created_at'           => date('Y-m-d H:i:s', strtotime('-2 months')),
                'updated_at'           => date('Y-m-d H:i:s', strtotime('-2 months'))
            ]
        ];
        $db->table('pets')->insertBatch($pets);

        // Also add Pet 1 (Luke) to Tenant 2, since clients can interact with multiple tenants
        // Luke exists in database but the N:N pet profile is represented inside the Tenant.
        // Let's create Luke's record for Tenant 2 as well (multi-tenant pet representation)
        $petTenant2 = [
            'tenant_id'            => 2,
            'client_id'            => 1, // Erick
            'name'                 => 'Luke',
            'breed'                => 'Golden Retriever',
            'size'                 => 'large',
            'temperament'          => 'Super dócil, ativo e muito carinhoso',
            'medical_restrictions' => 'Nenhuma',
            'allergies'            => 'Alergia a shampoos com fragrância forte de coco',
            'photo'                => null,
            'created_at'           => date('Y-m-d H:i:s', strtotime('-2 months')),
            'updated_at'           => date('Y-m-d H:i:s', strtotime('-2 months'))
        ];
        $db->table('pets')->insert($petTenant2);

        // 7. SEED SERVICES
        $services = [
            // Tenant 1 services
            [
                'tenant_id'  => 1,
                'name'       => 'Banho Simples (Porte Pequeno/Médio)',
                'price'      => 50.00,
                'duration'   => 45,
                'type'       => 'unit',
                'recurrence' => 'single',
                'created_at' => date('Y-m-d H:i:s', strtotime('-3 months')),
                'updated_at' => date('Y-m-d H:i:s', strtotime('-3 months'))
            ],
            [
                'tenant_id'  => 1,
                'name'       => 'Banho Simples (Porte Grande)',
                'price'      => 80.00,
                'duration'   => 60,
                'type'       => 'unit',
                'recurrence' => 'single',
                'created_at' => date('Y-m-d H:i:s', strtotime('-3 months')),
                'updated_at' => date('Y-m-d H:i:s', strtotime('-3 months'))
            ],
            [
                'tenant_id'  => 1,
                'name'       => 'Tosa Higiênica',
                'price'      => 60.00,
                'duration'   => 40,
                'type'       => 'unit',
                'recurrence' => 'single',
                'created_at' => date('Y-m-d H:i:s', strtotime('-3 months')),
                'updated_at' => date('Y-m-d H:i:s', strtotime('-3 months'))
            ],
            [
                'tenant_id'  => 1,
                'name'       => 'Banho & Tosa Máquina Completa',
                'price'      => 120.00,
                'duration'   => 90,
                'type'       => 'unit',
                'recurrence' => 'single',
                'created_at' => date('Y-m-d H:i:s', strtotime('-3 months')),
                'updated_at' => date('Y-m-d H:i:s', strtotime('-3 months'))
            ],
            [
                'tenant_id'  => 1,
                'name'       => 'Consulta Veterinária Geral',
                'price'      => 150.00,
                'duration'   => 30,
                'type'       => 'unit',
                'recurrence' => 'single',
                'created_at' => date('Y-m-d H:i:s', strtotime('-3 months')),
                'updated_at' => date('Y-m-d H:i:s', strtotime('-3 months'))
            ],
            // Tenant 2 services
            [
                'tenant_id'  => 2,
                'name'       => 'Diária de Hospedagem (Hotel)',
                'price'      => 130.00,
                'duration'   => 1440,
                'type'       => 'daily',
                'recurrence' => 'single',
                'created_at' => date('Y-m-d H:i:s', strtotime('-2 months')),
                'updated_at' => date('Y-m-d H:i:s', strtotime('-2 months'))
            ],
            [
                'tenant_id'  => 2,
                'name'       => 'Diária de Creche (Daycare)',
                'price'      => 60.00,
                'duration'   => 600,
                'type'       => 'daily',
                'recurrence' => 'single',
                'created_at' => date('Y-m-d H:i:s', strtotime('-2 months')),
                'updated_at' => date('Y-m-d H:i:s', strtotime('-2 months'))
            ],
            [
                'tenant_id'  => 2,
                'name'       => 'Pacote Mensal Creche (4x por semana)',
                'price'      => 800.00,
                'duration'   => 0,
                'type'       => 'unit',
                'recurrence' => 'monthly',
                'created_at' => date('Y-m-d H:i:s', strtotime('-2 months')),
                'updated_at' => date('Y-m-d H:i:s', strtotime('-2 months'))
            ]
        ];
        $db->table('services')->insertBatch($services);

        // 8. SEED CHECKINS
        $checkins = [
            // One check-in in Tenant 1 (Creche / Bath pending today)
            [
                'tenant_id'     => 1,
                'pet_id'        => 2, // Mel
                'checkin_time'  => date('Y-m-d 08:30:00'),
                'checkout_time' => null,
                'status'        => 'active'
            ],
            // One active check-in in Tenant 2 (Hotel)
            [
                'tenant_id'     => 2,
                'pet_id'        => 4, // Luke's duplicate ID in Tenant 2 (which should be 4 since insert order was 1, 2, 3 and then Luke in Tenant 2 is 4)
                'checkin_time'  => date('Y-m-d H:i:s', strtotime('-1 day 14:00:00')),
                'checkout_time' => null,
                'status'        => 'active'
            ]
        ];
        $db->table('checkins')->insertBatch($checkins);

        // 9. SEED BILLS (Financials)
        $bills = [
            // Bill 1 (Tenant 1, Erick, CLOSED & PAID - Avulso)
            [
                'tenant_id'    => 1,
                'client_id'    => 1,
                'status'       => 'paid',
                'cycle_start'  => null,
                'cycle_end'    => null,
                'total_amount' => 120.00,
                'created_at'   => date('Y-m-d H:i:s', strtotime('-10 days')),
                'updated_at'   => date('Y-m-d H:i:s', strtotime('-10 days'))
            ],
            // Bill 2 (Tenant 1, Erick, OPEN - Comanda Mensal acumulada)
            [
                'tenant_id'    => 1,
                'client_id'    => 1,
                'status'       => 'open',
                'cycle_start'  => date('Y-m-01'),
                'cycle_end'    => date('Y-m-t'),
                'total_amount' => 110.00,
                'created_at'   => date('Y-m-d H:i:s', strtotime('-8 days')),
                'updated_at'   => date('Y-m-d H:i:s', strtotime('-2 days'))
            ],
            // Bill 3 (Tenant 2, Erick, OPEN - Hotel accumulation)
            [
                'tenant_id'    => 2,
                'client_id'    => 1,
                'status'       => 'open',
                'cycle_start'  => date('Y-m-01'),
                'cycle_end'    => date('Y-m-t'),
                'total_amount' => 260.00,
                'created_at'   => date('Y-m-d H:i:s', strtotime('-5 days')),
                'updated_at'   => date('Y-m-d H:i:s', strtotime('-2 days'))
            ],
            // Bill 4 (Tenant 1, Mariana, OPEN - Overdue or pending)
            [
                'tenant_id'    => 1,
                'client_id'    => 2,
                'status'       => 'overdue',
                'cycle_start'  => date('Y-m-01', strtotime('-1 month')),
                'cycle_end'    => date('Y-m-t', strtotime('-1 month')),
                'total_amount' => 150.00,
                'created_at'   => date('Y-m-d H:i:s', strtotime('-40 days')),
                'updated_at'   => date('Y-m-d H:i:s', strtotime('-25 days'))
            ]
        ];
        $db->table('bills')->insertBatch($bills);

        // 10. SEED BILL ITEMS
        $billItems = [
            // For Bill 1 (Paid): Luke got a full machine groom
            [
                'bill_id'     => 1,
                'service_id'  => 4, // Banho & Tosa Máquina
                'pet_id'      => 1, // Luke
                'price'       => 120.00,
                'employee_id' => 3, // Ana Tosadora
                'consumed_at' => date('Y-m-d 14:00:00', strtotime('-10 days'))
            ],
            // For Bill 2 (Open, Monthly comanda): Mel had a simple bath + hygiene trim
            [
                'bill_id'     => 2,
                'service_id'  => 1, // Banho Simples Pequeno (50.00)
                'pet_id'      => 2, // Mel
                'price'       => 50.00,
                'employee_id' => 3, // Ana Tosadora
                'consumed_at' => date('Y-m-d 10:00:00', strtotime('-8 days'))
            ],
            [
                'bill_id'     => 2,
                'service_id'  => 3, // Tosa Higiênica (60.00)
                'pet_id'      => 2, // Mel
                'price'       => 60.00,
                'employee_id' => 3, // Ana Tosadora
                'consumed_at' => date('Y-m-d 11:30:00', strtotime('-2 days'))
            ],
            // For Bill 3 (Open, Tenant 2): Luke stayed 2 nights in Hotel
            [
                'bill_id'     => 3,
                'service_id'  => 6, // Diária de Hospedagem (130.00)
                'pet_id'      => 4, // Luke (ID 4 in Tenant 2)
                'price'       => 130.00,
                'employee_id' => 6, // Lucas Recepcionista
                'consumed_at' => date('Y-m-d 12:00:00', strtotime('-4 days'))
            ],
            [
                'bill_id'     => 3,
                'service_id'  => 6, // Diária de Hospedagem (130.00)
                'pet_id'      => 4, // Luke (ID 4 in Tenant 2)
                'price'       => 130.00,
                'employee_id' => 6, // Lucas Recepcionista
                'consumed_at' => date('Y-m-d 12:00:00', strtotime('-3 days'))
            ],
            // For Bill 4 (Overdue, Tenant 1): Thor had a vet checkup
            [
                'bill_id'     => 4,
                'service_id'  => 5, // Consulta Veterinária (150.00)
                'pet_id'      => 3, // Thor
                'price'       => 150.00,
                'employee_id' => 4, // Dr. Marcos Veterinário
                'consumed_at' => date('Y-m-d 09:30:00', strtotime('-30 days'))
            ]
        ];
        $db->table('bill_items')->insertBatch($billItems);

        // 11. SEED VACCINES
        $vaccines = [
            // Luke's Vaccines (Pet 1)
            [
                'pet_id'           => 1,
                'vaccine_name'     => 'Antirrábica Defensora',
                'application_date' => date('Y-m-d', strtotime('-11 months')),
                'expiration_date'  => date('Y-m-d', strtotime('+1 month')), // Expiring soon!
                'proof_file'       => null,
                'created_at'       => date('Y-m-d H:i:s'),
                'updated_at'       => date('Y-m-d H:i:s')
            ],
            [
                'pet_id'           => 1,
                'vaccine_name'     => 'V10 Múltipla Importada',
                'application_date' => date('Y-m-d', strtotime('-3 months')),
                'expiration_date'  => date('Y-m-d', strtotime('+9 months')), // Em dia!
                'proof_file'       => null,
                'created_at'       => date('Y-m-d H:i:s'),
                'updated_at'       => date('Y-m-d H:i:s')
            ],
            // Mel's Vaccines (Pet 2)
            [
                'pet_id'           => 2,
                'vaccine_name'     => 'Antirrábica Básica',
                'application_date' => date('Y-m-d', strtotime('-13 months')),
                'expiration_date'  => date('Y-m-d', strtotime('-1 month')), // Expired!
                'proof_file'       => null,
                'created_at'       => date('Y-m-d H:i:s'),
                'updated_at'       => date('Y-m-d H:i:s')
            ]
        ];
        $db->table('vaccines')->insertBatch($vaccines);
    }
}
