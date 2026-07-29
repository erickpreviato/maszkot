<?php

namespace App\Controllers;

class Business extends BaseController
{
    protected $db;

    public function __construct()
    {
        $this->db = \Config\Database::connect();
    }

    // Helper to check plan limits
    private function checkPetLimit($tenantId)
    {
        $tenant = $this->db->table('tenants')->where('id', $tenantId)->get()->getRow();
        if (!$tenant || !$tenant->plan_id) return true;

        $plan = $this->db->table('plans')->where('id', $tenant->plan_id)->get()->getRow();
        if (!$plan || $plan->limit_pets == 0) return true; // unlimited

        $currentPets = $this->db->table('pets')->where('tenant_id', $tenantId)->countAllResults();
        return $currentPets < $plan->limit_pets;
    }

    // Dashboard Operacional
    public function dashboard()
    {
        $tenantId = session()->get('tenant_id');

        // 1. Checked-in pets count
        $activeCheckinsCount = $this->db->table('checkins')
            ->where('tenant_id', $tenantId)
            ->where('status', 'active')
            ->countAllResults();

        // 2. Active Pets
        $totalPets = $this->db->table('pets')
            ->where('tenant_id', $tenantId)
            ->countAllResults();

        // 3. Faturamento Diário (Paid bills created today)
        $dailyBillingData = $this->db->table('bills')
            ->selectSum('total_amount', 'total')
            ->where('tenant_id', $tenantId)
            ->where('status', 'paid')
            ->where('updated_at >=', date('Y-m-d 00:00:00'))
            ->get()
            ->getRow();
        $dailyBilling = $dailyBillingData->total ?? 0.00;

        // 4. Open comandas count
        $openComandas = $this->db->table('bills')
            ->where('tenant_id', $tenantId)
            ->where('status', 'open')
            ->countAllResults();

        // 5. Active check-ins list with pet names
        $activeCheckins = $this->db->table('checkins')
            ->select('checkins.*, pets.name as pet_name, pets.breed, clients.name as tutor_name')
            ->join('pets', 'pets.id = checkins.pet_id')
            ->join('clients', 'clients.id = pets.client_id')
            ->where('checkins.tenant_id', $tenantId)
            ->where('checkins.status', 'active')
            ->get()
            ->getResult();

        return view('business/dashboard', [
            'activeCheckinsCount' => $activeCheckinsCount,
            'totalPets'           => $totalPets,
            'dailyBilling'        => $dailyBilling,
            'openComandas'        => $openComandas,
            'activeCheckins'      => $activeCheckins
        ]);
    }

    // Employees List
    public function employees()
    {
        $tenantId = session()->get('tenant_id');
        $employees = $this->db->table('users')
            ->where('tenant_id', $tenantId)
            ->where('role', 'employee')
            ->get()
            ->getResult();

        return view('business/employees', [
            'employees' => $employees
        ]);
    }

    // New Employee (GET / POST)
    public function newEmployee()
    {
        $tenantId = session()->get('tenant_id');

        if ($this->request->getMethod() === 'POST') {
            $email = $this->request->getPost('email');
            
            // Unique email checking
            if ($this->db->table('users')->where('email', $email)->countAllResults() > 0) {
                return redirect()->back()->withInput()->with('error', 'Este e-mail já está em uso.');
            }

            $data = [
                'tenant_id'     => $tenantId,
                'name'          => $this->request->getPost('name'),
                'email'         => $email,
                'password'      => password_hash($this->request->getPost('password') ?: '123456', PASSWORD_BCRYPT),
                'role'          => 'employee',
                'employee_role' => $this->request->getPost('employee_role'),
                'status'        => $this->request->getPost('status') ?? 'active',
                'created_at'    => date('Y-m-d H:i:s'),
                'updated_at'    => date('Y-m-d H:i:s')
            ];
            $this->db->table('users')->insert($data);
            return redirect()->to('/business/employees')->with('success', 'Funcionário cadastrado com sucesso!');
        }

        $customRoles = $this->db->table('tenant_roles')
            ->where('tenant_id', $tenantId)
            ->get()
            ->getResult();

        return view('business/employees_new', [
            'customRoles' => $customRoles
        ]);
    }

    // Edit Employee (GET / POST)
    public function editEmployee($id)
    {
        $tenantId = session()->get('tenant_id');
        $emp = $this->db->table('users')
            ->where('id', $id)
            ->where('tenant_id', $tenantId)
            ->get()
            ->getRow();

        if (!$emp) {
            return redirect()->to('/business/employees')->with('error', 'Funcionário não encontrado.');
        }

        if ($this->request->getMethod() === 'POST') {
            $email = $this->request->getPost('email');
            
            // Unique email check excluding itself
            if ($this->db->table('users')->where('email', $email)->where('id !=', $id)->countAllResults() > 0) {
                return redirect()->back()->withInput()->with('error', 'Este e-mail já está em uso por outro usuário.');
            }

            $data = [
                'name'          => $this->request->getPost('name'),
                'email'         => $email,
                'employee_role' => $this->request->getPost('employee_role'),
                'status'        => $this->request->getPost('status'),
                'updated_at'    => date('Y-m-d H:i:s')
            ];

            if ($this->request->getPost('password')) {
                $data['password'] = password_hash($this->request->getPost('password'), PASSWORD_BCRYPT);
            }

            $this->db->table('users')->where('id', $id)->update($data);
            return redirect()->to('/business/employees')->with('success', 'Funcionário atualizado com sucesso!');
        }

        $customRoles = $this->db->table('tenant_roles')
            ->where('tenant_id', $tenantId)
            ->get()
            ->getResult();

        return view('business/employees_edit', [
            'employee'    => $emp,
            'customRoles' => $customRoles
        ]);
    }

    // Delete Employee
    public function deleteEmployee($id)
    {
        $tenantId = session()->get('tenant_id');
        $this->db->table('users')
            ->where('id', $id)
            ->where('tenant_id', $tenantId)
            ->delete();

        return redirect()->to('/business/employees')->with('success', 'Funcionário excluído com sucesso!');
    }

    // --- CUSTOM ROLES CRUD (Dynamic staff roles scoped by tenant) ---
    
    // Roles List
    public function roles()
    {
        $tenantId = session()->get('tenant_id');
        $roles = $this->db->table('tenant_roles')
            ->where('tenant_id', $tenantId)
            ->get()
            ->getResult();

        return view('business/roles', [
            'roles' => $roles
        ]);
    }

    // New Role (GET / POST)
    public function newRole()
    {
        $tenantId = session()->get('tenant_id');

        if ($this->request->getMethod() === 'POST') {
            $data = [
                'tenant_id'   => $tenantId,
                'name'        => $this->request->getPost('name'),
                'description' => $this->request->getPost('description'),
                'created_at'  => date('Y-m-d H:i:s'),
                'updated_at'  => date('Y-m-d H:i:s')
            ];
            $this->db->table('tenant_roles')->insert($data);
            return redirect()->to('/business/roles')->with('success', 'Cargo criado com sucesso!');
        }

        return view('business/roles_new');
    }

    // Edit Role (GET / POST)
    public function editRole($id)
    {
        $tenantId = session()->get('tenant_id');
        $role = $this->db->table('tenant_roles')
            ->where('id', $id)
            ->where('tenant_id', $tenantId)
            ->get()
            ->getRow();

        if (!$role) {
            return redirect()->to('/business/roles')->with('error', 'Cargo não encontrado.');
        }

        if ($this->request->getMethod() === 'POST') {
            $newName = $this->request->getPost('name');
            $oldName = $role->name;

            $this->db->transStart();

            // 1. Update the role name and description
            $this->db->table('tenant_roles')
                ->where('id', $id)
                ->update([
                    'name'        => $newName,
                    'description' => $this->request->getPost('description'),
                    'updated_at'  => date('Y-m-d H:i:s')
                ]);

            // 2. Cascade rename the role inside users.employee_role for this tenant
            if ($newName !== $oldName) {
                $this->db->table('users')
                    ->where('tenant_id', $tenantId)
                    ->where('employee_role', $oldName)
                    ->update([
                        'employee_role' => $newName
                    ]);
            }

            $this->db->transComplete();

            return redirect()->to('/business/roles')->with('success', 'Cargo atualizado com sucesso!');
        }

        return view('business/roles_edit', [
            'role' => $role
        ]);
    }

    // Delete Role
    public function deleteRole($id)
    {
        $tenantId = session()->get('tenant_id');
        $role = $this->db->table('tenant_roles')
            ->where('id', $id)
            ->where('tenant_id', $tenantId)
            ->get()
            ->getRow();

        if ($role) {
            $this->db->transStart();

            // 1. Delete the role
            $this->db->table('tenant_roles')
                ->where('id', $id)
                ->delete();

            // 2. Clear employee_role for all employees who had this role
            $this->db->table('users')
                ->where('tenant_id', $tenantId)
                ->where('employee_role', $role->name)
                ->update([
                    'employee_role' => null
                ]);

            $this->db->transComplete();

            return redirect()->to('/business/roles')->with('success', 'Cargo excluído com sucesso!');
        }

        return redirect()->to('/business/roles')->with('error', 'Cargo não encontrado.');
    }

    // Services Catalog
    public function services()
    {
        $tenantId = session()->get('tenant_id');
        $services = $this->db->table('services')
            ->where('tenant_id', $tenantId)
            ->get()
            ->getResult();

        return view('business/services', [
            'services' => $services
        ]);
    }

    // New Service (GET / POST)
    public function newService()
    {
        $tenantId = session()->get('tenant_id');

        if ($this->request->getMethod() === 'POST') {
            $data = [
                'tenant_id'  => $tenantId,
                'name'       => $this->request->getPost('name'),
                'price'      => $this->request->getPost('price'),
                'duration'   => $this->request->getPost('duration'),
                'type'       => $this->request->getPost('type'),
                'recurrence' => $this->request->getPost('recurrence'),
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')
            ];
            $this->db->table('services')->insert($data);
            return redirect()->to('/business/services')->with('success', 'Serviço adicionado ao catálogo!');
        }

        return view('business/services_new');
    }

    // Edit Service (GET / POST)
    public function editService($id)
    {
        $tenantId = session()->get('tenant_id');
        $srv = $this->db->table('services')
            ->where('id', $id)
            ->where('tenant_id', $tenantId)
            ->get()
            ->getRow();

        if (!$srv) {
            return redirect()->to('/business/services')->with('error', 'Serviço não encontrado.');
        }

        if ($this->request->getMethod() === 'POST') {
            $data = [
                'name'       => $this->request->getPost('name'),
                'price'      => $this->request->getPost('price'),
                'duration'   => $this->request->getPost('duration'),
                'type'       => $this->request->getPost('type'),
                'recurrence' => $this->request->getPost('recurrence'),
                'updated_at' => date('Y-m-d H:i:s')
            ];
            $this->db->table('services')->where('id', $id)->update($data);
            return redirect()->to('/business/services')->with('success', 'Serviço atualizado com sucesso!');
        }

        return view('business/services_edit', [
            'service' => $srv
        ]);
    }

    // Delete Service
    public function deleteService($id)
    {
        $tenantId = session()->get('tenant_id');
        $this->db->table('services')
            ->where('id', $id)
            ->where('tenant_id', $tenantId)
            ->delete();

        return redirect()->to('/business/services')->with('success', 'Serviço removido com sucesso!');
    }

    // Clients List
    public function clients()
    {
        $tenantId = session()->get('tenant_id');
        $clients = $this->db->table('clients')
            ->select('clients.*')
            ->join('client_tenants', 'client_tenants.client_id = clients.id')
            ->where('client_tenants.tenant_id', $tenantId)
            ->get()
            ->getResult();

        return view('business/clients', [
            'clients' => $clients
        ]);
    }

    // New Client (GET / POST)
    public function newClient()
    {
        $tenantId = session()->get('tenant_id');

        if ($this->request->getMethod() === 'POST') {
            $email = $this->request->getPost('email');
            
            // Unique email checking
            if ($this->db->table('clients')->where('email', $email)->countAllResults() > 0) {
                return redirect()->back()->withInput()->with('error', 'E-mail do tutor já cadastrado no sistema.');
            }

            $this->db->transStart();

            $clientData = [
                'name'       => $this->request->getPost('name'),
                'email'      => $email,
                'cpf'        => $this->request->getPost('cpf'),
                'phone'      => $this->request->getPost('phone'),
                'password'   => password_hash('123456', PASSWORD_BCRYPT),
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')
            ];
            $this->db->table('clients')->insert($clientData);
            $clientId = $this->db->insertID();

            // Link client to this tenant
            $this->db->table('client_tenants')->insert([
                'client_id'  => $clientId,
                'tenant_id'  => $tenantId,
                'created_at' => date('Y-m-d H:i:s')
            ]);

            $this->db->transComplete();

            return redirect()->to('/business/clients')->with('success', 'Tutor cadastrado e associado com sucesso!');
        }

        return view('business/clients_new');
    }

    // Edit Client (GET / POST)
    public function editClient($id)
    {
        $tenantId = session()->get('tenant_id');

        // Verify client belongs to tenant
        $mapping = $this->db->table('client_tenants')
            ->where('client_id', $id)
            ->where('tenant_id', $tenantId)
            ->get()
            ->getRow();

        if (!$mapping) {
            return redirect()->to('/business/clients')->with('error', 'Acesso negado.');
        }

        $client = $this->db->table('clients')->where('id', $id)->get()->getRow();

        if ($this->request->getMethod() === 'POST') {
            $email = $this->request->getPost('email');
            if ($this->db->table('clients')->where('email', $email)->where('id !=', $id)->countAllResults() > 0) {
                return redirect()->back()->withInput()->with('error', 'E-mail já está em uso.');
            }

            $data = [
                'name'       => $this->request->getPost('name'),
                'email'      => $email,
                'cpf'        => $this->request->getPost('cpf'),
                'phone'      => $this->request->getPost('phone'),
                'updated_at' => date('Y-m-d H:i:s')
            ];

            if ($this->request->getPost('password')) {
                $data['password'] = password_hash($this->request->getPost('password'), PASSWORD_BCRYPT);
            }

            $this->db->table('clients')->where('id', $id)->update($data);
            return redirect()->to('/business/clients')->with('success', 'Tutor atualizado com sucesso!');
        }

        return view('business/clients_edit', [
            'client' => $client
        ]);
    }

    // Pets List
    public function pets()
    {
        $tenantId = session()->get('tenant_id');
        $pets = $this->db->table('pets')
            ->select('pets.*, clients.name as tutor_name')
            ->join('clients', 'clients.id = pets.client_id')
            ->where('pets.tenant_id', $tenantId)
            ->get()
            ->getResult();

        return view('business/pets', [
            'pets' => $pets
        ]);
    }

    // New Pet (GET / POST)
    public function newPet()
    {
        $tenantId = session()->get('tenant_id');

        if ($this->request->getMethod() === 'POST') {
            if (!$this->checkPetLimit($tenantId)) {
                return redirect()->to('/business/pets')->with('error', 'Seu estabelecimento atingiu o limite de pets cadastrados do seu plano. Faça um upgrade no Super Admin!');
            }

            $data = [
                'tenant_id'            => $tenantId,
                'client_id'            => $this->request->getPost('client_id'),
                'name'                 => $this->request->getPost('name'),
                'breed'                => $this->request->getPost('breed'),
                'size'                 => $this->request->getPost('size'),
                'temperament'          => $this->request->getPost('temperament'),
                'medical_restrictions' => $this->request->getPost('medical_restrictions'),
                'allergies'            => $this->request->getPost('allergies'),
                'created_at'           => date('Y-m-d H:i:s'),
                'updated_at'           => date('Y-m-d H:i:s')
            ];

            $file = $this->request->getFile('photo');
            if ($file && $file->isValid() && !$file->hasMoved()) {
                $newName = $file->getRandomName();
                $file->move(FCPATH . 'uploads/pets/', $newName);
                $data['photo'] = '/uploads/pets/' . $newName;
            }

            $this->db->table('pets')->insert($data);
            return redirect()->to('/business/pets')->with('success', 'Pet cadastrado com sucesso!');
        }

        // Get clients list for tutor dropdown
        $clients = $this->db->table('clients')
            ->select('clients.id, clients.name')
            ->join('client_tenants', 'client_tenants.client_id = clients.id')
            ->where('client_tenants.tenant_id', $tenantId)
            ->get()
            ->getResult();

        return view('business/pets_new', [
            'clients' => $clients
        ]);
    }

    // Edit Pet (GET / POST)
    public function editPet($id)
    {
        $tenantId = session()->get('tenant_id');
        $pet = $this->db->table('pets')
            ->where('id', $id)
            ->where('tenant_id', $tenantId)
            ->get()
            ->getRow();

        if (!$pet) {
            return redirect()->to('/business/pets')->with('error', 'Pet não encontrado.');
        }

        if ($this->request->getMethod() === 'POST') {
            $data = [
                'client_id'            => $this->request->getPost('client_id'),
                'name'                 => $this->request->getPost('name'),
                'breed'                => $this->request->getPost('breed'),
                'size'                 => $this->request->getPost('size'),
                'temperament'          => $this->request->getPost('temperament'),
                'medical_restrictions' => $this->request->getPost('medical_restrictions'),
                'allergies'            => $this->request->getPost('allergies'),
                'updated_at'           => date('Y-m-d H:i:s')
            ];

            $file = $this->request->getFile('photo');
            if ($file && $file->isValid() && !$file->hasMoved()) {
                $newName = $file->getRandomName();
                $file->move(FCPATH . 'uploads/pets/', $newName);
                $data['photo'] = '/uploads/pets/' . $newName;
            }

            $this->db->table('pets')->where('id', $id)->update($data);
            return redirect()->to('/business/pets')->with('success', 'Pet atualizado com sucesso!');
        }

        $clients = $this->db->table('clients')
            ->select('clients.id, clients.name')
            ->join('client_tenants', 'client_tenants.client_id = clients.id')
            ->where('client_tenants.tenant_id', $tenantId)
            ->get()
            ->getResult();

        return view('business/pets_edit', [
            'pet'     => $pet,
            'clients' => $clients
        ]);
    }

    // Delete Pet
    public function deletePet($id)
    {
        $tenantId = session()->get('tenant_id');
        $this->db->table('pets')
            ->where('id', $id)
            ->where('tenant_id', $tenantId)
            ->delete();

        return redirect()->to('/business/pets')->with('success', 'Pet excluído com sucesso!');
    }

    // Billing & Caixas
    public function billing()
    {
        $tenantId = session()->get('tenant_id');

        if ($this->request->getMethod() === 'POST') {
            $clientId = $this->request->getPost('client_id');
            $petId = $this->request->getPost('pet_id');
            $serviceId = $this->request->getPost('service_id');
            $employeeId = $this->request->getPost('employee_id');

            $service = $this->db->table('services')
                ->where('id', $serviceId)
                ->where('tenant_id', $tenantId)
                ->get()
                ->getRow();

            if (!$service) {
                return redirect()->to('/business/billing')->with('error', 'Serviço inválido.');
            }

            $price = $service->price;

            $this->db->transStart();

            if ($service->recurrence === 'single' && $this->request->getPost('billing_mode') === 'avulsa') {
                $billData = [
                    'tenant_id'    => $tenantId,
                    'client_id'    => $clientId,
                    'status'       => 'paid',
                    'total_amount' => $price,
                    'created_at'   => date('Y-m-d H:i:s'),
                    'updated_at'   => date('Y-m-d H:i:s')
                ];
                $this->db->table('bills')->insert($billData);
                $billId = $this->db->insertID();

                $itemData = [
                    'bill_id'     => $billId,
                    'service_id'  => $serviceId,
                    'pet_id'      => $petId,
                    'price'       => $price,
                    'employee_id' => $employeeId ?: null,
                    'consumed_at' => date('Y-m-d H:i:s')
                ];
                $this->db->table('bill_items')->insert($itemData);

                $msg = 'Serviço Avulso lançado e pago com sucesso!';
                $this->logWhatsappAlert($tenantId, $clientId, $petId, 'checkout', $service->name);
            } else {
                $bill = $this->db->table('bills')
                    ->where('tenant_id', $tenantId)
                    ->where('client_id', $clientId)
                    ->where('status', 'open')
                    ->get()
                    ->getRow();

                if (!$bill) {
                    $billData = [
                        'tenant_id'    => $tenantId,
                        'client_id'    => $clientId,
                        'status'       => 'open',
                        'cycle_start'  => date('Y-m-01'),
                        'cycle_end'    => date('Y-m-t'),
                        'total_amount' => 0.00,
                        'created_at'   => date('Y-m-d H:i:s'),
                        'updated_at'   => date('Y-m-d H:i:s')
                    ];
                    $this->db->table('bills')->insert($billData);
                    $billId = $this->db->insertID();
                } else {
                    $billId = $bill->id;
                }

                $itemData = [
                    'bill_id'     => $billId,
                    'service_id'  => $serviceId,
                    'pet_id'      => $petId,
                    'price'       => $price,
                    'employee_id' => $employeeId ?: null,
                    'consumed_at' => date('Y-m-d H:i:s')
                ];
                $this->db->table('bill_items')->insert($itemData);

                $totalData = $this->db->table('bill_items')
                    ->selectSum('price')
                    ->where('bill_id', $billId)
                    ->get()
                    ->getRow();

                $this->db->table('bills')
                    ->where('id', $billId)
                    ->update([
                        'total_amount' => $totalData->price ?? 0.00,
                        'updated_at'   => date('Y-m-d H:i:s')
                    ]);

                $msg = 'Serviço lançado na Comanda Aberta do cliente!';
            }

            $this->db->transComplete();
            return redirect()->to('/business/billing')->with('success', $msg);
        }

        // List Bills
        $bills = $this->db->table('bills')
            ->select('bills.*, clients.name as tutor_name, clients.phone as tutor_phone')
            ->join('clients', 'clients.id = bills.client_id')
            ->where('bills.tenant_id', $tenantId)
            ->orderBy('bills.status', 'ASC')
            ->orderBy('bills.id', 'DESC')
            ->get()
            ->getResult();

        $billsWithItems = [];
        foreach ($bills as $b) {
            $items = $this->db->table('bill_items')
                ->select('bill_items.*, services.name as service_name, pets.name as pet_name')
                ->join('services', 'services.id = bill_items.service_id')
                ->join('pets', 'pets.id = bill_items.pet_id')
                ->where('bill_items.bill_id', $b->id)
                ->get()
                ->getResult();
            $b->items = $items;
            $billsWithItems[] = $b;
        }

        $clients = $this->db->table('clients')
            ->select('clients.id, clients.name')
            ->join('client_tenants', 'client_tenants.client_id = clients.id')
            ->where('client_tenants.tenant_id', $tenantId)
            ->get()
            ->getResult();

        $pets = $this->db->table('pets')
            ->where('tenant_id', $tenantId)
            ->get()
            ->getResult();

        $services = $this->db->table('services')
            ->where('tenant_id', $tenantId)
            ->get()
            ->getResult();

        $employees = $this->db->table('users')
            ->where('tenant_id', $tenantId)
            ->where('role', 'employee')
            ->get()
            ->getResult();

        return view('business/billing', [
            'bills'     => $billsWithItems,
            'clients'   => $clients,
            'pets'      => $pets,
            'services'  => $services,
            'employees' => $employees
        ]);
    }

    // Close Comanda
    public function closeBill($id)
    {
        $tenantId = session()->get('tenant_id');
        $this->db->table('bills')
            ->where('id', $id)
            ->where('tenant_id', $tenantId)
            ->update([
                'status'     => 'closed',
                'updated_at' => date('Y-m-d H:i:s')
            ]);

        $bill = $this->db->table('bills')->where('id', $id)->get()->getRow();
        if ($bill) {
            $this->logWhatsappAlert($tenantId, $bill->client_id, null, 'invoice', null);
        }

        return redirect()->to('/business/billing')->with('success', 'Fatura fechada e enviada via WhatsApp simulado!');
    }

    // Pay Comanda
    public function payBill($id)
    {
        $tenantId = session()->get('tenant_id');
        $this->db->table('bills')
            ->where('id', $id)
            ->where('tenant_id', $tenantId)
            ->update([
                'status'     => 'paid',
                'updated_at' => date('Y-m-d H:i:s')
            ]);

        return redirect()->to('/business/billing')->with('success', 'Fatura/Comanda quitada com sucesso!');
    }

    // Checkin/out Board
    public function checkin()
    {
        $tenantId = session()->get('tenant_id');

        if ($this->request->getMethod() === 'POST') {
            $petId = $this->request->getPost('pet_id');

            $active = $this->db->table('checkins')
                ->where('tenant_id', $tenantId)
                ->where('pet_id', $petId)
                ->where('status', 'active')
                ->countAllResults();

            if ($active > 0) {
                return redirect()->to('/business/checkin')->with('error', 'Este pet já está no estabelecimento!');
            }

            $this->db->table('checkins')->insert([
                'tenant_id'    => $tenantId,
                'pet_id'       => $petId,
                'checkin_time' => date('Y-m-d H:i:s'),
                'status'       => 'active'
            ]);

            $pet = $this->db->table('pets')->where('id', $petId)->get()->getRow();
            if ($pet) {
                $this->logWhatsappAlert($tenantId, $pet->client_id, $petId, 'checkin', null);
            }

            return redirect()->to('/business/checkin')->with('success', 'Check-in efetuado com sucesso!');
        }

        $activeCheckins = $this->db->table('checkins')
            ->select('checkins.*, pets.name as pet_name, pets.breed, pets.size, clients.name as tutor_name')
            ->join('pets', 'pets.id = checkins.pet_id')
            ->join('clients', 'clients.id = pets.client_id')
            ->where('checkins.tenant_id', $tenantId)
            ->where('checkins.status', 'active')
            ->get()
            ->getResult();

        $history = $this->db->table('checkins')
            ->select('checkins.*, pets.name as pet_name, clients.name as tutor_name')
            ->join('pets', 'pets.id = checkins.pet_id')
            ->join('clients', 'clients.id = pets.client_id')
            ->where('checkins.tenant_id', $tenantId)
            ->where('checkins.status', 'completed')
            ->orderBy('checkins.id', 'DESC')
            ->limit(10)
            ->get()
            ->getResult();

        $checkedInPetIds = $this->db->table('checkins')
            ->select('pet_id')
            ->where('tenant_id', $tenantId)
            ->where('status', 'active')
            ->get()
            ->getResultArray();
        
        $ids = array_column($checkedInPetIds, 'pet_id');

        $availablePetsQuery = $this->db->table('pets')
            ->where('tenant_id', $tenantId);
        if (count($ids) > 0) {
            $availablePetsQuery->whereNotIn('id', $ids);
        }
        $availablePets = $availablePetsQuery->get()->getResult();

        return view('business/checkin', [
            'activeCheckins' => $activeCheckins,
            'history'        => $history,
            'availablePets'  => $availablePets
        ]);
    }

    public function checkoutPet($id)
    {
        $tenantId = session()->get('tenant_id');
        $checkin = $this->db->table('checkins')
            ->where('id', $id)
            ->where('tenant_id', $tenantId)
            ->get()
            ->getRow();

        if ($checkin) {
            $this->db->table('checkins')
                ->where('id', $id)
                ->update([
                    'checkout_time' => date('Y-m-d H:i:s'),
                    'status'        => 'completed'
                ]);

            $pet = $this->db->table('pets')->where('id', $checkin->pet_id)->get()->getRow();
            if ($pet) {
                $this->logWhatsappAlert($tenantId, $pet->client_id, $checkin->pet_id, 'checkout', null);
            }

            return redirect()->to('/business/checkin')->with('success', 'Check-out efetuado com sucesso!');
        }

        return redirect()->to('/business/checkin')->with('error', 'Registro não encontrado.');
    }

    private function logWhatsappAlert($tenantId, $clientId, $petId, $type, $customVal = null)
    {
        $client = $this->db->table('clients')->where('id', $clientId)->get()->getRow();
        if (!$client) return;

        $petName = '';
        if ($petId) {
            $pet = $this->db->table('pets')->where('id', $petId)->get()->getRow();
            $petName = $pet ? $pet->name : '';
        }

        $tenantName = session()->get('company_name');

        $message = '';
        switch ($type) {
            case 'checkin':
                $message = "Olá, {$client->name}! 🐾 Informamos que o seu pet *{$petName}* acabou de fazer *CHECK-IN* com sucesso na creche do *{$tenantName}* às " . date('H:i') . ". Ele já está se divertindo! 🎉";
                break;
            case 'checkout':
                $serviceText = $customVal ? "*{$customVal}*" : "estadia";
                $message = "Olá, {$client->name}! 🐾 O seu pet *{$petName}* acaba de realizar o *CHECK-OUT* do serviço de {$serviceText} no *{$tenantName}* às " . date('H:i') . ". Esperamos vocês de volta em breve! ❤️";
                break;
            case 'invoice':
                $message = "Olá, {$client->name}! 💸 Sua fatura mensal consolidada do *{$tenantName}* foi fechada e está pronta. Você pode acessar os detalhes no seu portal de Tutor. Agradecemos a preferência! 📄🐾";
                break;
            case 'vaccine_7days':
                $message = "Aviso Maszkot: ⚠️ Olá, {$client->name}! A vacina *{$customVal}* do seu pet *{$petName}* vencerá em 7 dias. Por favor, regularize para manter a carteira digital em dia e garantir o acesso do seu pet! 💉🐕";
                break;
        }

        $session = session();
        $logs = $session->get('whatsapp_simulated_logs') ?: [];
        array_unshift($logs, [
            'tutor_name'  => $client->name,
            'phone'       => $client->phone,
            'message'     => $message,
            'sent_at'     => date('H:i:s'),
            'type'        => $type
        ]);
        $session->set('whatsapp_simulated_logs', $logs);
    }

    public function whatsapp()
    {
        $session = session();
        $logs = $session->get('whatsapp_simulated_logs');
        
        if (empty($logs)) {
            $logs = [
                [
                    'tutor_name' => 'Erick Tutor',
                    'phone' => '11987654321',
                    'message' => 'Aviso Maszkot: ⚠️ Olá, Erick Tutor! A vacina *Antirrábica Básica* do seu pet *Mel* vencerá em 7 dias. Por favor, regularize para manter a carteira digital em dia!',
                    'sent_at' => date('H:i:s', strtotime('-1 hour')),
                    'type' => 'vaccine_7days'
                ],
                [
                    'tutor_name' => 'Erick Tutor',
                    'phone' => '11987654321',
                    'message' => 'Olá, Erick Tutor! 🐾 Informamos que o seu pet *Mel* acabou de fazer *CHECK-IN* com sucesso na creche do *Maszkot Petshop Centro* às 08:30. Ele já está se divertindo! 🎉',
                    'sent_at' => '08:30:12',
                    'type' => 'checkin'
                ],
                [
                    'tutor_name' => 'Erick Tutor',
                    'phone' => '11987654321',
                    'message' => 'Olá, Erick Tutor! 💸 Sua fatura mensal consolidada do *Maszkot Petshop Centro* foi fechada e está pronta. Você pode acessar os detalhes no seu portal de Tutor.',
                    'sent_at' => 'Ontem 18:00',
                    'type' => 'invoice'
                ]
            ];
            $session->set('whatsapp_simulated_logs', $logs);
        }

        return view('business/whatsapp', [
            'logs' => $logs
        ]);
    }

    public function reports()
    {
        $tenantId = session()->get('tenant_id');

        $activeCheckins = $this->db->table('checkins')
            ->where('tenant_id', $tenantId)
            ->where('status', 'active')
            ->countAllResults();

        $ranking = $this->db->table('bill_items')
            ->select('services.name, COUNT(bill_items.id) as volume, SUM(bill_items.price) as total_revenue')
            ->join('services', 'services.id = bill_items.service_id')
            ->join('bills', 'bills.id = bill_items.bill_id')
            ->where('bills.tenant_id', $tenantId)
            ->groupBy('services.id')
            ->orderBy('total_revenue', 'DESC')
            ->get()
            ->getResult();

        $overdueBills = $this->db->table('bills')
            ->select('bills.*, clients.name as tutor_name, clients.phone')
            ->join('clients', 'clients.id = bills.client_id')
            ->where('bills.tenant_id', $tenantId)
            ->where('bills.status', 'overdue')
            ->get()
            ->getResult();

        return view('business/reports', [
            'activeCheckins' => $activeCheckins,
            'ranking'        => $ranking,
            'overdueBills'   => $overdueBills
        ]);
    }
}
