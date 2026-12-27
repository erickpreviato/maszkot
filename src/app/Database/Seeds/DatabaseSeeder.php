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
                'company_name'        => 'Maszkot Petshop Centro',
                'slug'                => 'maszkot-petshop-centro',
                'segment'             => 'petshop',
                'cnpj_cpf'            => '12.345.678/0001-99',
                'phone'               => '11999990001',
                'address'             => 'Av. Paulista, 1000 - Bela Vista, São Paulo/SP',
                'city'                => 'São Paulo',
                'state'               => 'SP',
                'latitude'            => -23.5649170,
                'longitude'           => -46.6520100,
                'opening_hours'       => 'Seg a Sáb: 08:00 às 19:00',
                'bio'                 => 'Banho, tosa e cuidado veterinário com todo carinho para o seu melhor amigo.',
                'primary_color'       => '#4f46e5',
                'secondary_color'     => '#7c3aed',
                'status'              => 'active',
                'subscription_status' => 'active',
                'plan_id'             => 2, // Intermediário
                'created_at'          => date('Y-m-d H:i:s', strtotime('-3 months')),
                'updated_at'          => date('Y-m-d H:i:s', strtotime('-3 months'))
            ],
            [
                'company_name'        => 'Hotel & Creche Maszkot Beach',
                'slug'                => 'hotel-creche-maszkot-beach',
                'segment'             => 'hotel_creche',
                'cnpj_cpf'            => '98.765.432/0001-00',
                'phone'               => '11999990002',
                'address'             => 'Av. Pres. Wilson, 450 - Gonzaga, Santos/SP',
                'city'                => 'Santos',
                'state'               => 'SP',
                'latitude'            => -23.9678820,
                'longitude'           => -46.3350420,
                'opening_hours'       => 'Todos os dias: 07:00 às 20:00',
                'bio'                 => 'Hospedagem premium e daycare monitorado com área verde e diversão garantida.',
                'primary_color'       => '#0d9488',
                'secondary_color'     => '#0284c7',
                'status'              => 'active',
                'subscription_status' => 'active',
                'plan_id'             => 3, // Pro
                'created_at'          => date('Y-m-d H:i:s', strtotime('-2 months')),
                'updated_at'          => date('Y-m-d H:i:s', strtotime('-2 months'))
            ],
            [
                'company_name'        => 'Clínica Veterinária Maszkot Hills',
                'slug'                => 'clinica-veterinaria-maszkot-hills',
                'segment'             => 'clinica',
                'cnpj_cpf'            => '45.678.901/0001-22',
                'phone'               => '11999990003',
                'address'             => 'Rua das Palmeiras, 80 - Batel, Curitiba/PR',
                'city'                => 'Curitiba',
                'state'               => 'PR',
                'latitude'            => -25.4420140,
                'longitude'           => -49.2861250,
                'opening_hours'       => 'Seg a Sex: 08:00 às 18:00',
                'bio'                 => 'Clínica veterinária completa.',
                'primary_color'       => '#e11d48',
                'secondary_color'     => '#f97316',
                'status'              => 'suspended', // Suspensa por faturamento
                'subscription_status' => 'suspended',
                'plan_id'             => 1, // Básico
                'created_at'          => date('Y-m-d H:i:s', strtotime('-5 months')),
                'updated_at'          => date('Y-m-d H:i:s', strtotime('-5 months'))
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

        // 3b. SEED USER_TENANTS (multi-unit ownership mapping)
        $userTenants = [
            ['user_id' => 2, 'tenant_id' => 1, 'role' => 'admin', 'employee_role' => null, 'created_at' => date('Y-m-d H:i:s', strtotime('-3 months'))],
            ['user_id' => 3, 'tenant_id' => 1, 'role' => 'employee', 'employee_role' => 'groomer', 'created_at' => date('Y-m-d H:i:s', strtotime('-2 months'))],
            ['user_id' => 4, 'tenant_id' => 1, 'role' => 'employee', 'employee_role' => 'veterinarian', 'created_at' => date('Y-m-d H:i:s', strtotime('-2 months'))],
            ['user_id' => 5, 'tenant_id' => 2, 'role' => 'admin', 'employee_role' => null, 'created_at' => date('Y-m-d H:i:s', strtotime('-2 months'))],
            ['user_id' => 6, 'tenant_id' => 2, 'role' => 'employee', 'employee_role' => 'receptionist', 'created_at' => date('Y-m-d H:i:s', strtotime('-1 months'))],
        ];
        $db->table('user_tenants')->insertBatch($userTenants);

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

        // 6. SEED PETS (Unified Pet Passport - pets belong to client, linked via pet_tenants)
        $pets = [
            [
                'tenant_id'            => null,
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
                'tenant_id'            => null,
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
                'tenant_id'            => null,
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

        // Link unique pets to establishments via pet_tenants (Luke attends both Tenant 1 and Tenant 2!)
        $petTenants = [
            ['pet_id' => 1, 'tenant_id' => 1, 'internal_notes' => 'Gosta de petisco de frango após o banho.', 'created_at' => date('Y-m-d H:i:s', strtotime('-3 months'))],
            ['pet_id' => 1, 'tenant_id' => 2, 'internal_notes' => 'Dorme bem na ala de porte grande.', 'created_at' => date('Y-m-d H:i:s', strtotime('-2 months'))],
            ['pet_id' => 2, 'tenant_id' => 1, 'internal_notes' => 'Usar soprador em velocidade baixa.', 'created_at' => date('Y-m-d H:i:s', strtotime('-3 months'))],
            ['pet_id' => 3, 'tenant_id' => 1, 'internal_notes' => 'Entrada preferencial sem outros cães no balcão.', 'created_at' => date('Y-m-d H:i:s', strtotime('-2 months'))],
        ];
        $db->table('pet_tenants')->insertBatch($petTenants);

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
                'pet_id'        => 1, // Luke (unified passport ID 1)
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
                'pet_id'      => 1, // Luke (unified passport ID 1)
                'price'       => 130.00,
                'employee_id' => 6, // Lucas Recepcionista
                'consumed_at' => date('Y-m-d 12:00:00', strtotime('-4 days'))
            ],
            [
                'bill_id'     => 3,
                'service_id'  => 6, // Diária de Hospedagem (130.00)
                'pet_id'      => 1, // Luke (unified passport ID 1)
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
