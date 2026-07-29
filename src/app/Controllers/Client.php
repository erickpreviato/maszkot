<?php

namespace App\Controllers;

class Client extends BaseController
{
    protected $db;

    public function __construct()
    {
        $this->db = \Config\Database::connect();
    }

    // Dashboard
    public function dashboard()
    {
        $clientId = session()->get('client_id');
        $activeTenantId = session()->get('active_tenant_id');

        // Retrieve mapped establishments (Multi-tenant selection)
        $mappedTenants = $this->db->table('client_tenants')
            ->select('client_tenants.tenant_id, tenants.company_name')
            ->join('tenants', 'tenants.id = client_tenants.tenant_id')
            ->where('client_tenants.client_id', $clientId)
            ->where('tenants.status', 'active')
            ->get()
            ->getResult();

        // Retrieve pets of this tutor inside the active tenant
        $pets = $this->db->table('pets')
            ->where('client_id', $clientId)
            ->where('tenant_id', $activeTenantId)
            ->get()
            ->getResult();

        // Active Check-ins of client's pets
        $activeCheckins = $this->db->table('checkins')
            ->select('checkins.*, pets.name as pet_name')
            ->join('pets', 'pets.id = checkins.pet_id')
            ->where('pets.client_id', $clientId)
            ->where('checkins.tenant_id', $activeTenantId)
            ->where('checkins.status', 'active')
            ->get()
            ->getResult();

        // Open bill summary
        $bill = $this->db->table('bills')
            ->where('tenant_id', $activeTenantId)
            ->where('client_id', $clientId)
            ->where('status', 'open')
            ->get()
            ->getRow();

        return view('client/dashboard', [
            'mappedTenants'  => $mappedTenants,
            'pets'           => $pets,
            'activeCheckins' => $activeCheckins,
            'bill'           => $bill
        ]);
    }

    // Switch Tenant scope
    public function switchTenant()
    {
        $clientId = session()->get('client_id');
        $tenantId = $this->request->getPost('tenant_id');

        // Check validation mapping
        $mapping = $this->db->table('client_tenants')
            ->select('client_tenants.tenant_id, tenants.company_name')
            ->join('tenants', 'tenants.id = client_tenants.tenant_id')
            ->where('client_tenants.client_id', $clientId)
            ->where('client_tenants.tenant_id', $tenantId)
            ->where('tenants.status', 'active')
            ->get()
            ->getRow();

        if ($mapping) {
            session()->set([
                'active_tenant_id'    => $mapping->tenant_id,
                'active_company_name' => $mapping->company_name
            ]);
            return redirect()->to('/meu-pet')->with('success', "Alternado para o estabelecimento *{$mapping->company_name}*!");
        }

        return redirect()->to('/meu-pet')->with('error', 'Acesso negado para este estabelecimento.');
    }

    // Edit pet details
    public function editPet($id)
    {
        $clientId = session()->get('client_id');
        $activeTenantId = session()->get('active_tenant_id');

        $pet = $this->db->table('pets')
            ->where('id', $id)
            ->where('client_id', $clientId)
            ->where('tenant_id', $activeTenantId)
            ->get()
            ->getRow();

        if (!$pet) {
            return redirect()->to('/meu-pet')->with('error', 'Pet não encontrado.');
        }

        if ($this->request->getMethod() === 'POST') {
            $data = [
                'breed'                => $this->request->getPost('breed'),
                'temperament'          => $this->request->getPost('temperament'),
                'allergies'            => $this->request->getPost('allergies'),
                'medical_restrictions' => $this->request->getPost('medical_restrictions'),
                'updated_at'           => date('Y-m-d H:i:s')
            ];

            $file = $this->request->getFile('photo');
            if ($file && $file->isValid() && !$file->hasMoved()) {
                $newName = $file->getRandomName();
                $file->move(FCPATH . 'uploads/pets/', $newName);
                $data['photo'] = '/uploads/pets/' . $newName;
            }

            $this->db->table('pets')
                ->where('id', $id)
                ->update($data);

            return redirect()->to('/meu-pet')->with('success', 'Perfil do pet atualizado com sucesso!');
        }

        return view('client/edit_pet', [
            'pet' => $pet
        ]);
    }

    // Digital Vaccination Card List
    public function vaccines()
    {
        $clientId = session()->get('client_id');
        $activeTenantId = session()->get('active_tenant_id');

        // Get tutor pets
        $pets = $this->db->table('pets')
            ->where('client_id', $clientId)
            ->where('tenant_id', $activeTenantId)
            ->get()
            ->getResult();

        // Get vaccines list
        $petIds = array_column($pets, 'id');
        $vaccines = [];
        if (count($petIds) > 0) {
            $vaccines = $this->db->table('vaccines')
                ->select('vaccines.*, pets.name as pet_name')
                ->join('pets', 'pets.id = vaccines.pet_id')
                ->whereIn('vaccines.pet_id', $petIds)
                ->orderBy('vaccines.expiration_date', 'ASC')
                ->get()
                ->getResult();
        }

        return view('client/vaccines', [
            'vaccines' => $vaccines
        ]);
    }

    // New Vaccine (GET / POST)
    public function newVaccine()
    {
        $clientId = session()->get('client_id');
        $activeTenantId = session()->get('active_tenant_id');

        if ($this->request->getMethod() === 'POST') {
            $petId = $this->request->getPost('pet_id');
            
            // Validate ownership
            $pet = $this->db->table('pets')
                ->where('id', $petId)
                ->where('client_id', $clientId)
                ->get()
                ->getRow();

            if (!$pet) {
                return redirect()->to('/meu-pet/vaccines')->with('error', 'Pet inválido.');
            }

            $data = [
                'pet_id'           => $petId,
                'vaccine_name'     => $this->request->getPost('vaccine_name'),
                'application_date' => $this->request->getPost('application_date'),
                'expiration_date'  => $this->request->getPost('expiration_date'),
                'created_at'       => date('Y-m-d H:i:s'),
                'updated_at'       => date('Y-m-d H:i:s')
            ];

            // Proof upload
            $file = $this->request->getFile('proof_file');
            if ($file && $file->isValid() && !$file->hasMoved()) {
                $newName = $file->getRandomName();
                $file->move(FCPATH . 'uploads/vaccines/', $newName);
                $data['proof_file'] = '/uploads/vaccines/' . $newName;
            }

            $this->db->table('vaccines')->insert($data);
            return redirect()->to('/meu-pet/vaccines')->with('success', 'Vacina cadastrada na carteira digital!');
        }

        $pets = $this->db->table('pets')
            ->where('client_id', $clientId)
            ->where('tenant_id', $activeTenantId)
            ->get()
            ->getResult();

        return view('client/vaccines_new', [
            'pets' => $pets
        ]);
    }

    // Delete Vaccine
    public function deleteVaccine($id)
    {
        $clientId = session()->get('client_id');
        
        // Ownership verify
        $vaccine = $this->db->table('vaccines')
            ->select('vaccines.id')
            ->join('pets', 'pets.id = vaccines.pet_id')
            ->where('vaccines.id', $id)
            ->where('pets.client_id', $clientId)
            ->get()
            ->getRow();

        if ($vaccine) {
            $this->db->table('vaccines')->where('id', $id)->delete();
            return redirect()->to('/meu-pet/vaccines')->with('success', 'Registro de vacina removido.');
        }

        return redirect()->to('/meu-pet/vaccines')->with('error', 'Acesso negado.');
    }

    // Client routine timeline
    public function timeline()
    {
        $clientId = session()->get('client_id');
        $activeTenantId = session()->get('active_tenant_id');

        // 1. Get checkins
        $checkins = $this->db->table('checkins')
            ->select('checkins.checkin_time as event_time, checkins.checkout_time, pets.name as pet_name, "checkin" as event_type, "" as service_name, "" as employee_name')
            ->join('pets', 'pets.id = checkins.pet_id')
            ->where('pets.client_id', $clientId)
            ->where('checkins.tenant_id', $activeTenantId)
            ->get()
            ->getResultArray();

        // 2. Get consumed services
        $consumptions = $this->db->table('bill_items')
            ->select('bill_items.consumed_at as event_time, "" as checkout_time, pets.name as pet_name, "service" as event_type, services.name as service_name, users.name as employee_name')
            ->join('pets', 'pets.id = bill_items.pet_id')
            ->join('services', 'services.id = bill_items.service_id')
            ->join('bills', 'bills.id = bill_items.bill_id')
            ->join('users', 'users.id = bill_items.employee_id', 'left')
            ->where('bills.client_id', $clientId)
            ->where('bills.tenant_id', $activeTenantId)
            ->get()
            ->getResultArray();

        // Merge and sort
        $timeline = array_merge($checkins, $consumptions);
        usort($timeline, function($a, $b) {
            return strcmp($b['event_time'], $a['event_time']); // Descending
        });

        return view('client/timeline', [
            'timeline' => $timeline
        ]);
    }

    // Annual spent tracker
    public function spending()
    {
        $clientId = session()->get('client_id');
        $activeTenantId = session()->get('active_tenant_id');

        // Query total spend by category
        $payments = $this->db->table('bill_items')
            ->select('services.type, services.name as service_name, SUM(bill_items.price) as total')
            ->join('services', 'services.id = bill_items.service_id')
            ->join('bills', 'bills.id = bill_items.bill_id')
            ->where('bills.client_id', $clientId)
            ->where('bills.tenant_id', $activeTenantId)
            ->where('bills.status', 'paid')
            ->groupBy('services.type')
            ->groupBy('services.name')
            ->get()
            ->getResult();

        $spendData = [
            'esthetic' => 0.00,
            'hotel'    => 0.00,
            'other'    => 0.00
        ];

        foreach ($payments as $p) {
            if ($p->type === 'unit') {
                if (stripos($p->service_name, 'banho') !== false || stripos($p->service_name, 'tosa') !== false) {
                    $spendData['esthetic'] += $p->total;
                } else {
                    $spendData['other'] += $p->total;
                }
            } elseif ($p->type === 'daily') {
                $spendData['hotel'] += $p->total;
            }
        }

        return view('client/spending', [
            'spendData' => $spendData
        ]);
    }
}
