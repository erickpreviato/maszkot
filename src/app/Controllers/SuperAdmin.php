<?php

namespace App\Controllers;

class SuperAdmin extends BaseController
{
    protected $db;

    public function __construct()
    {
        $this->db = \Config\Database::connect();
    }

    // Dashboard
    public function dashboard()
    {
        // 1. Total Tenants
        $totalTenants = $this->db->table('tenants')->countAllResults();
        $activeTenantsCount = $this->db->table('tenants')->where('status', 'active')->countAllResults();

        // 2. MRR (Monthly Recurring Revenue)
        $mrrData = $this->db->table('tenants')
            ->selectSum('plans.price', 'mrr')
            ->join('plans', 'plans.id = tenants.plan_id')
            ->where('tenants.status', 'active')
            ->get()
            ->getRow();
        $mrr = $mrrData->mrr ?? 0.00;

        // 3. New tenants this month
        $newTenantsThisMonth = $this->db->table('tenants')
            ->where('created_at >=', date('Y-m-01 00:00:00'))
            ->countAllResults();

        // 4. Server Mock Status
        $servers = [
            ['name' => 'Servidor Web (Apache)', 'status' => 'Online', 'class' => 'success'],
            ['name' => 'Banco de Dados (MySQL 8.0)', 'status' => 'Saudável', 'class' => 'success'],
            ['name' => 'Serviço de Arquivos (Storage)', 'status' => '32% de capacidade', 'class' => 'warning'],
            ['name' => 'API Notificações (WhatsApp)', 'status' => 'Operacional', 'class' => 'success']
        ];

        // 5. Recent Tenants
        $recentTenants = $this->db->table('tenants')
            ->select('tenants.*, plans.name as plan_name')
            ->join('plans', 'plans.id = tenants.plan_id', 'left')
            ->orderBy('tenants.id', 'DESC')
            ->limit(5)
            ->get()
            ->getResult();

        return view('super_admin/dashboard', [
            'totalTenants'        => $totalTenants,
            'activeTenantsCount'  => $activeTenantsCount,
            'mrr'                 => $mrr,
            'churnRate'           => '2.4%', // Mocked Churn rate
            'newTenantsThisMonth' => $newTenantsThisMonth,
            'servers'             => $servers,
            'recentTenants'       => $recentTenants
        ]);
    }

    // Tenant Management (CRUD/List and Toggle block status)
    public function tenants()
    {
        $tenants = $this->db->table('tenants')
            ->select('tenants.*, plans.name as plan_name, plans.price as plan_price')
            ->join('plans', 'plans.id = tenants.plan_id', 'left')
            ->get()
            ->getResult();

        return view('super_admin/tenants', [
            'tenants' => $tenants
        ]);
    }

    // Toggle active/suspended
    public function toggleTenant($id)
    {
        $tenant = $this->db->table('tenants')->where('id', $id)->get()->getRow();
        if ($tenant) {
            $newStatus = $tenant->status === 'active' ? 'suspended' : 'active';
            $this->db->table('tenants')->where('id', $id)->update(['status' => $newStatus]);
            
            $msg = $newStatus === 'active' 
                ? 'Estabelecimento ativado com sucesso!' 
                : 'Estabelecimento suspenso/bloqueado por inadimplência!';
            return redirect()->to('/super-admin/tenants')->with('success', $msg);
        }
        return redirect()->to('/super-admin/tenants')->with('error', 'Estabelecimento não encontrado.');
    }

    // Plans List
    public function plans()
    {
        $plans = $this->db->table('plans')->get()->getResult();
        return view('super_admin/plans', [
            'plans' => $plans
        ]);
    }

    // New Plan Form (GET / POST)
    public function newPlan()
    {
        if ($this->request->getMethod() === 'POST') {
            $data = [
                'name'        => $this->request->getPost('name'),
                'price'       => $this->request->getPost('price'),
                'limit_pets'  => $this->request->getPost('limit_pets'),
                'limit_users' => $this->request->getPost('limit_users'),
                'created_at'  => date('Y-m-d H:i:s'),
                'updated_at'  => date('Y-m-d H:i:s')
            ];
            $this->db->table('plans')->insert($data);
            return redirect()->to('/super-admin/plans')->with('success', 'Plano criado com sucesso!');
        }

        return view('super_admin/plans_new');
    }

    // Edit Plan Form (GET / POST)
    public function editPlan($id)
    {
        $plan = $this->db->table('plans')->where('id', $id)->get()->getRow();
        if (!$plan) {
            return redirect()->to('/super-admin/plans')->with('error', 'Plano não encontrado.');
        }

        if ($this->request->getMethod() === 'POST') {
            $data = [
                'name'        => $this->request->getPost('name'),
                'price'       => $this->request->getPost('price'),
                'limit_pets'  => $this->request->getPost('limit_pets'),
                'limit_users' => $this->request->getPost('limit_users'),
                'updated_at'  => date('Y-m-d H:i:s')
            ];
            $this->db->table('plans')->where('id', $id)->update($data);
            return redirect()->to('/super-admin/plans')->with('success', 'Plano atualizado com sucesso!');
        }

        return view('super_admin/plans_edit', [
            'plan' => $plan
        ]);
    }

    // Delete Plan
    public function deletePlan($id)
    {
        // Set plan_id to NULL for any tenants associated with this plan
        $this->db->table('tenants')->where('plan_id', $id)->update(['plan_id' => null]);
        
        $this->db->table('plans')->where('id', $id)->delete();
        return redirect()->to('/super-admin/plans')->with('success', 'Plano removido com sucesso!');
    }

    // Financial Global Report
    public function financial()
    {
        // Monthly incomes (SaaS charges billing history)
        $activeTenants = $this->db->table('tenants')
            ->select('tenants.company_name, plans.name as plan_name, plans.price as amount, tenants.created_at')
            ->join('plans', 'plans.id = tenants.plan_id')
            ->where('tenants.status', 'active')
            ->get()
            ->getResult();

        $suspendedTenants = $this->db->table('tenants')
            ->select('tenants.company_name, plans.name as plan_name, plans.price as amount, tenants.created_at')
            ->join('plans', 'plans.id = tenants.plan_id')
            ->where('tenants.status', 'suspended')
            ->get()
            ->getResult();

        return view('super_admin/financial', [
            'activeTenants'    => $activeTenants,
            'suspendedTenants' => $suspendedTenants
        ]);
    }
}
