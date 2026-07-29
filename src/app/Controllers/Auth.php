<?php

namespace App\Controllers;

class Auth extends BaseController
{
    protected $db;

    public function __construct()
    {
        $this->db = \Config\Database::connect();
    }

    // Portal Switcher / Gateway
    public function gateway()
    {
        $session = session();
        if ($session->get('is_logged_in') && $session->get('role') === 'superadmin') {
            return redirect()->to('/super-admin');
        }
        if ($session->get('is_logged_in') && in_array($session->get('role'), ['admin', 'employee'])) {
            return redirect()->to('/business');
        }
        if ($session->get('client_logged_in')) {
            return redirect()->to('/meu-pet');
        }

        // Get available plans for tenant registration preview
        $plans = $this->db->table('plans')->get()->getResult();

        return view('auth/gateway', [
            'plans' => $plans
        ]);
    }

    // Super Admin Login
    public function superAdminLogin()
    {
        $session = session();
        if ($this->request->getMethod() === 'POST') {
            $email = $this->request->getPost('email');
            $password = $this->request->getPost('password');

            $user = $this->db->table('users')
                ->where('email', $email)
                ->where('role', 'superadmin')
                ->where('status', 'active')
                ->get()
                ->getRow();

            if ($user && password_verify($password, $user->password)) {
                $session->set([
                    'user_id'      => $user->id,
                    'name'         => $user->name,
                    'email'        => $user->email,
                    'role'         => $user->role,
                    'is_logged_in' => true
                ]);
                return redirect()->to('/super-admin');
            } else {
                return redirect()->to('/super-admin/login')->with('error', 'Credenciais inválidas.');
            }
        }
        return view('auth/super_admin_login');
    }

    // Business Portal Login
    public function businessLogin()
    {
        $session = session();
        if ($this->request->getMethod() === 'POST') {
            $email = $this->request->getPost('email');
            $password = $this->request->getPost('password');

            $user = $this->db->table('users')
                ->where('email', $email)
                ->whereIn('role', ['admin', 'employee'])
                ->where('status', 'active')
                ->get()
                ->getRow();

            if ($user && password_verify($password, $user->password)) {
                // Verify tenant active status
                $tenant = $this->db->table('tenants')->where('id', $user->tenant_id)->get()->getRow();
                if (!$tenant || $tenant->status !== 'active') {
                    $msg = $tenant && $tenant->status === 'suspended'
                        ? 'Seu estabelecimento está suspenso por pendências financeiras. Fale com o Administrador.'
                        : 'Seu estabelecimento está inativo.';
                    return redirect()->to('/business/login')->with('error', $msg);
                }

                $session->set([
                    'user_id'       => $user->id,
                    'tenant_id'     => $user->tenant_id,
                    'company_name'  => $tenant->company_name,
                    'name'          => $user->name,
                    'email'         => $user->email,
                    'role'          => $user->role,
                    'employee_role' => $user->employee_role,
                    'is_logged_in'  => true
                ]);
                return redirect()->to('/business');
            } else {
                return redirect()->to('/business/login')->with('error', 'E-mail ou senha incorretos.');
            }
        }
        return view('auth/business_login');
    }

    // Business Registration (Tenant sign-up)
    public function businessRegister()
    {
        $plans = $this->db->table('plans')->get()->getResult();

        if ($this->request->getMethod() === 'POST') {
            // Validation rules
            $rules = [
                'company_name' => 'required|min_length[3]',
                'cnpj_cpf'     => 'required',
                'name'         => 'required|min_length[3]',
                'email'        => 'required|valid_email|is_unique[users.email]',
                'password'     => 'required|min_length[6]',
                'plan_id'      => 'required|numeric'
            ];

            if (!$this->validate($rules)) {
                return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
            }

            // Start Transaction
            $this->db->transStart();

            // Insert Tenant
            $tenantData = [
                'company_name' => $this->request->getPost('company_name'),
                'cnpj_cpf'     => $this->request->getPost('cnpj_cpf'),
                'status'       => 'active',
                'plan_id'      => $this->request->getPost('plan_id'),
                'created_at'   => date('Y-m-d H:i:s'),
                'updated_at'   => date('Y-m-d H:i:s')
            ];
            $this->db->table('tenants')->insert($tenantData);
            $tenantId = $this->db->insertID();

            // Insert Tenant Admin User
            $userData = [
                'tenant_id'     => $tenantId,
                'name'          => $this->request->getPost('name'),
                'email'         => $this->request->getPost('email'),
                'password'      => password_hash($this->request->getPost('password'), PASSWORD_BCRYPT),
                'role'          => 'admin',
                'employee_role' => null,
                'status'        => 'active',
                'created_at'    => date('Y-m-d H:i:s'),
                'updated_at'    => date('Y-m-d H:i:s')
            ];
            $this->db->table('users')->insert($userData);

            $this->db->transComplete();

            if ($this->db->transStatus() === false) {
                return redirect()->to('/business/register')->with('error', 'Ocorreu um erro no cadastro. Tente novamente.');
            }

            return redirect()->to('/business/login')->with('success', 'Estabelecimento registrado com sucesso! Faça login abaixo.');
        }

        return view('auth/business_register', ['plans' => $plans]);
    }

    // Tutor Portal Login
    public function clientLogin()
    {
        $session = session();
        if ($this->request->getMethod() === 'POST') {
            $email = $this->request->getPost('email');
            $password = $this->request->getPost('password');

            $client = $this->db->table('clients')
                ->where('email', $email)
                ->get()
                ->getRow();

            if ($client && password_verify($password, $client->password)) {
                // Find all tenants this client is associated with
                $mappings = $this->db->table('client_tenants')
                    ->select('client_tenants.tenant_id, tenants.company_name')
                    ->join('tenants', 'tenants.id = client_tenants.tenant_id')
                    ->where('client_tenants.client_id', $client->id)
                    ->where('tenants.status', 'active')
                    ->get()
                    ->getResult();

                if (count($mappings) === 0) {
                    // Mapeia automaticamente a um tenant ativo para teste se for novo
                    $firstActiveTenant = $this->db->table('tenants')->where('status', 'active')->get()->getRow();
                    if ($firstActiveTenant) {
                        $this->db->table('client_tenants')->insert([
                            'client_id'  => $client->id,
                            'tenant_id'  => $firstActiveTenant->id,
                            'created_at' => date('Y-m-d H:i:s')
                        ]);
                        $mappings = [$firstActiveTenant];
                    } else {
                        return redirect()->to('/meu-pet/login')->with('error', 'Nenhum estabelecimento ativo disponível para associação no momento.');
                    }
                }

                // Choose the first mapped tenant as default
                $selectedTenantId = $mappings[0]->tenant_id ?? $mappings[0]->id;
                $selectedCompanyName = $mappings[0]->company_name;

                $session->set([
                    'client_id'           => $client->id,
                    'client_name'         => $client->name,
                    'client_email'        => $client->email,
                    'client_logged_in'    => true,
                    'active_tenant_id'    => $selectedTenantId,
                    'active_company_name' => $selectedCompanyName
                ]);

                return redirect()->to('/meu-pet');
            } else {
                return redirect()->to('/meu-pet/login')->with('error', 'Credenciais inválidas.');
            }
        }
        return view('auth/client_login');
    }

    // Tutor Portal Self-Registration
    public function clientRegister()
    {
        if ($this->request->getMethod() === 'POST') {
            $rules = [
                'name'     => 'required|min_length[3]',
                'email'    => 'required|valid_email|is_unique[clients.email]',
                'password' => 'required|min_length[6]',
                'phone'    => 'required',
                'cpf'      => 'required'
            ];

            if (!$this->validate($rules)) {
                return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
            }

            // Start Transaction
            $this->db->transStart();

            $clientData = [
                'name'       => $this->request->getPost('name'),
                'email'      => $this->request->getPost('email'),
                'password'   => password_hash($this->request->getPost('password'), PASSWORD_BCRYPT),
                'cpf'        => $this->request->getPost('cpf'),
                'phone'      => $this->request->getPost('phone'),
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')
            ];
            $this->db->table('clients')->insert($clientData);
            $clientId = $this->db->insertID();

            // Link to the first active tenant automatically so they can see data
            $firstTenant = $this->db->table('tenants')->where('status', 'active')->get()->getRow();
            if ($firstTenant) {
                $this->db->table('client_tenants')->insert([
                    'client_id'  => $clientId,
                    'tenant_id'  => $firstTenant->id,
                    'created_at' => date('Y-m-d H:i:s')
                ]);
            }

            $this->db->transComplete();

            if ($this->db->transStatus() === false) {
                return redirect()->to('/meu-pet/register')->with('error', 'Erro no cadastro de Tutor.');
            }

            return redirect()->to('/meu-pet/login')->with('success', 'Cadastro realizado com sucesso! Faça login abaixo.');
        }

        return view('auth/client_register');
    }

    // Logout for all portals
    public function logout()
    {
        $session = session();
        $session->destroy();
        return redirect()->to('/');
    }
}
