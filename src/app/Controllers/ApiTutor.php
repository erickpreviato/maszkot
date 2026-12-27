<?php

namespace App\Controllers;

/**
 * App-Ready REST API v1 for future iOS / Android Mobile Apps (Flutter / React Native).
 * Uses Bearer Tokens (SHA-256 hashed in api_tokens) — completely stateless from web cookies.
 */
class ApiTutor extends BaseController
{
    protected $db;

    public function __construct()
    {
        $this->db = \Config\Database::connect();
    }

    private function clientId(): int
    {
        return (int) ($_SERVER['MASZKOT_API_CLIENT_ID'] ?? 0);
    }

    public function login()
    {
        $throttler = \Config\Services::throttler();
        $key = 'api_login_' . md5((string) $this->request->getIPAddress());
        if ($throttler->check($key, 10, MINUTE) === false) {
            return $this->response->setStatusCode(429)->setJSON(['error' => 'Muitas tentativas. Tente novamente em 1 minuto.']);
        }

        $body = $this->request->getJSON(true) ?: $this->request->getPost();
        $email = strtolower(trim((string) ($body['email'] ?? '')));
        $password = (string) ($body['password'] ?? '');
        $deviceName = trim((string) ($body['device_name'] ?? 'Mobile App'));

        $client = $this->db->table('clients')
            ->where('email', $email)
            ->where('deleted_at', null)
            ->get()
            ->getRow();

        if (!$client || !password_verify($password, $client->password)) {
            return $this->response->setStatusCode(401)->setJSON(['error' => 'Credenciais inválidas.']);
        }

        $plainToken = bin2hex(random_bytes(32));
        $expiresAt = date('Y-m-d H:i:s', strtotime('+30 days'));
        $this->db->table('api_tokens')->insert([
            'client_id'   => $client->id,
            'device_name' => substr($deviceName, 0, 100),
            'token_hash'  => hash('sha256', $plainToken),
            'expires_at'  => $expiresAt,
            'created_at'  => date('Y-m-d H:i:s'),
        ]);

        return $this->response->setJSON([
            'token'      => $plainToken,
            'token_type' => 'Bearer',
            'expires_at' => $expiresAt,
            'user'       => [
                'id'    => (int) $client->id,
                'name'  => $client->name,
                'email' => $client->email,
                'phone' => $client->phone,
            ],
        ]);
    }

    public function logout()
    {
        $tokenId = (int) ($_SERVER['MASZKOT_API_TOKEN_ID'] ?? 0);
        if ($tokenId > 0) {
            $this->db->table('api_tokens')->where('id', $tokenId)->update([
                'revoked_at' => date('Y-m-d H:i:s'),
            ]);
        }
        return $this->response->setJSON(['ok' => true, 'message' => 'Token revogado com sucesso.']);
    }

    public function me()
    {
        $client = $this->db->table('clients')
            ->select('id, name, email, cpf, phone, created_at')
            ->where('id', $this->clientId())
            ->where('deleted_at', null)
            ->get()
            ->getRow();

        return $this->response->setJSON(['data' => $client]);
    }

    public function updateMe()
    {
        $body = $this->request->getJSON(true) ?: [];
        $update = ['updated_at' => date('Y-m-d H:i:s')];
        if (!empty($body['name'])) {
            $update['name'] = trim((string) $body['name']);
        }
        if (!empty($body['phone'])) {
            $update['phone'] = trim((string) $body['phone']);
        }
        if (!empty($body['cpf'])) {
            $update['cpf'] = trim((string) $body['cpf']);
        }
        $this->db->table('clients')->where('id', $this->clientId())->update($update);
        return $this->response->setJSON(['ok' => true]);
    }

    public function deleteMe()
    {
        $cid = $this->clientId();
        $now = date('Y-m-d H:i:s');
        $this->db->transStart();
        $this->db->table('clients')->where('id', $cid)->update([
            'name'       => 'Conta Removida #' . $cid,
            'email'      => 'deleted_' . $cid . '_' . time() . '@removed.local',
            'cpf'        => null,
            'phone'      => null,
            'deleted_at' => $now,
            'updated_at' => $now,
        ]);
        $this->db->table('api_tokens')->where('client_id', $cid)->update(['revoked_at' => $now]);
        $this->db->transComplete();

        return $this->response->setJSON(['ok' => true, 'message' => 'Conta anonimizada e encerrada (LGPD).']);
    }

    public function pets()
    {
        $pets = $this->db->table('pets')
            ->select('id, name, breed, size, temperament, allergies, medical_restrictions, photo, created_at')
            ->where('client_id', $this->clientId())
            ->where('deleted_at', null)
            ->orderBy('name', 'ASC')
            ->get()
            ->getResult();

        return $this->response->setJSON(['data' => $pets]);
    }

    public function createPet()
    {
        $body = $this->request->getJSON(true) ?: [];
        $name = trim((string) ($body['name'] ?? ''));
        $size = (string) ($body['size'] ?? 'medium');
        if (strlen($name) < 2 || !in_array($size, ['small', 'medium', 'large'], true)) {
            return $this->response->setStatusCode(422)->setJSON(['error' => 'Nome (>= 2 caracteres) e porte (small/medium/large) são obrigatórios.']);
        }

        $now = date('Y-m-d H:i:s');
        $this->db->table('pets')->insert([
            'tenant_id'            => null,
            'client_id'            => $this->clientId(),
            'name'                 => $name,
            'breed'                => trim((string) ($body['breed'] ?? '')) ?: null,
            'size'                 => $size,
            'temperament'          => trim((string) ($body['temperament'] ?? '')) ?: null,
            'allergies'            => trim((string) ($body['allergies'] ?? '')) ?: null,
            'medical_restrictions' => trim((string) ($body['medical_restrictions'] ?? '')) ?: null,
            'created_at'           => $now,
            'updated_at'           => $now,
        ]);

        return $this->response->setStatusCode(201)->setJSON(['ok' => true, 'id' => (int) $this->db->insertID()]);
    }

    public function petVaccines($petId)
    {
        $pet = $this->db->table('pets')
            ->where('id', (int) $petId)
            ->where('client_id', $this->clientId())
            ->where('deleted_at', null)
            ->get()
            ->getRow();

        if (!$pet) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Pet não encontrado.']);
        }

        $vaccines = $this->db->table('vaccines')
            ->where('pet_id', (int) $petId)
            ->orderBy('expiration_date', 'ASC')
            ->get()
            ->getResult();

        return $this->response->setJSON(['data' => $vaccines]);
    }

    public function stores()
    {
        $stores = $this->db->table('client_tenants')
            ->select('tenants.id, tenants.company_name, tenants.slug, tenants.segment, tenants.logo, tenants.primary_color, tenants.secondary_color, tenants.phone, tenants.address, tenants.city, tenants.state, tenants.latitude, tenants.longitude, tenants.opening_hours')
            ->join('tenants', 'tenants.id = client_tenants.tenant_id')
            ->where('client_tenants.client_id', $this->clientId())
            ->where('tenants.status', 'active')
            ->where('tenants.deleted_at', null)
            ->get()
            ->getResult();

        return $this->response->setJSON(['data' => $stores]);
    }

    /**
     * Public Geo-Discovery Endpoint (GET /api/v1/explore)
     * Supports optional ?lat=&lng=&radius_km=&state=&segment=&q=
     */
    public function explore()
    {
        $latRaw = $this->request->getGet('lat');
        $lngRaw = $this->request->getGet('lng');
        $radiusRaw = $this->request->getGet('radius_km');
        $state = strtoupper(trim((string) $this->request->getGet('state')));
        $segment = trim((string) $this->request->getGet('segment'));
        $businessType = trim((string) $this->request->getGet('business_type'));
        $verifiedOnly = (string) $this->request->getGet('verified') === '1';
        $q = trim((string) $this->request->getGet('q'));

        $builder = $this->db->table('tenants')
            ->select("tenants.id, tenants.company_name, tenants.slug, tenants.segment, tenants.business_type, tenants.service_mode, tenants.service_radius_km, tenants.hide_exact_address, tenants.is_verified, tenants.instagram, tenants.tiktok, tenants.website, tenants.logo, tenants.primary_color, tenants.secondary_color, tenants.phone, tenants.address, tenants.city, tenants.state, tenants.latitude, tenants.longitude, tenants.opening_hours, tenants.bio, (SELECT ROUND(AVG(r.rating), 1) FROM reviews r WHERE r.tenant_id = tenants.id AND r.moderation_status = 'approved') as avg_rating, (SELECT COUNT(*) FROM reviews r WHERE r.tenant_id = tenants.id AND r.moderation_status = 'approved') as reviews_count")
            ->where('tenants.status', 'active')
            ->where('tenants.deleted_at', null)
            ->where('tenants.latitude IS NOT NULL', null, false)
            ->where('tenants.longitude IS NOT NULL', null, false);

        if ($verifiedOnly) {
            $builder->where('tenants.is_verified', 1);
        }

        if ($state !== '' && preg_match('/^[A-Z]{2}$/', $state)) {
            $builder->where('tenants.state', $state);
        }
        if ($segment !== '' && in_array($segment, \App\Libraries\TenantHelper::validSegmentKeys(), true)) {
            $builder->where('tenants.segment', $segment);
        }
        if (in_array($businessType, ['establishment', 'autonomous'], true)) {
            $builder->where('tenants.business_type', $businessType);
        }
        if ($q !== '') {
            $builder->groupStart()
                ->like('company_name', $q)
                ->orLike('city', $q)
                ->orLike('address', $q)
                ->groupEnd();
        }

        $rows = $builder->orderBy('company_name', 'ASC')->get()->getResultArray();

        $hasUserCoords = ($latRaw !== null && $lngRaw !== null && is_numeric($latRaw) && is_numeric($lngRaw));
        $userLat = $hasUserCoords ? (float) $latRaw : null;
        $userLng = $hasUserCoords ? (float) $lngRaw : null;
        $maxRadius = ($radiusRaw !== null && is_numeric($radiusRaw) && (float) $radiusRaw > 0) ? (float) $radiusRaw : null;

        $results = [];
        foreach ($rows as $row) {
            $row['id'] = (int) $row['id'];
            $row['is_verified'] = (int) ($row['is_verified'] ?? 0);
            $row['instagram_url'] = \App\Libraries\TenantHelper::instagramUrl($row['instagram'] ?? null);
            $row['latitude'] = (float) $row['latitude'];
            $row['longitude'] = (float) $row['longitude'];
            $row['service_radius_km'] = (int) ($row['service_radius_km'] ?? 10);
            $row['hide_exact_address'] = (int) ($row['hide_exact_address'] ?? 0);
            if ($row['hide_exact_address'] === 1) {
                $row['address'] = trim(($row['city'] ?? '') . (!empty($row['state']) ? '/' . $row['state'] : '')) . ' (Atendimento a domicílio)';
            }
            $row['storefront_url'] = rtrim(base_url(), '/') . '/' . $row['slug'];

            if ($hasUserCoords) {
                // Haversine formula (km)
                $dLat = deg2rad($row['latitude'] - $userLat);
                $dLng = deg2rad($row['longitude'] - $userLng);
                $a = sin($dLat / 2) * sin($dLat / 2)
                    + cos(deg2rad($userLat)) * cos(deg2rad($row['latitude']))
                    * sin($dLng / 2) * sin($dLng / 2);
                $distanceKm = 6371.0 * (2 * atan2(sqrt($a), sqrt(1 - $a)));
                $row['distance_km'] = round($distanceKm, 2);

                if ($maxRadius !== null && $distanceKm > $maxRadius) {
                    continue;
                }
            } else {
                $row['distance_km'] = null;
            }

            $results[] = $row;
        }

        if ($hasUserCoords) {
            usort($results, static fn ($a, $b) => ($a['distance_km'] <=> $b['distance_km']));
        }

        return $this->response->setJSON([
            'count' => count($results),
            'data'  => $results,
        ]);
    }

    public function storeTimeline($storeId)
    {
        $cid = $this->clientId();
        $tid = (int) $storeId;

        $linked = $this->db->table('client_tenants')
            ->where('client_id', $cid)
            ->where('tenant_id', $tid)
            ->countAllResults();
        if ($linked === 0) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Acesso negado a este estabelecimento.']);
        }

        $checkins = $this->db->table('checkins')
            ->select('checkins.checkin_time as event_time, checkins.checkout_time, pets.name as pet_name, "checkin" as event_type, "" as service_name')
            ->join('pets', 'pets.id = checkins.pet_id')
            ->where('pets.client_id', $cid)
            ->where('checkins.tenant_id', $tid)
            ->get()
            ->getResultArray();

        $services = $this->db->table('bill_items')
            ->select('bill_items.consumed_at as event_time, "" as checkout_time, pets.name as pet_name, "service" as event_type, services.name as service_name')
            ->join('pets', 'pets.id = bill_items.pet_id')
            ->join('services', 'services.id = bill_items.service_id')
            ->join('bills', 'bills.id = bill_items.bill_id')
            ->where('bills.client_id', $cid)
            ->where('bills.tenant_id', $tid)
            ->get()
            ->getResultArray();

        $all = array_merge($checkins, $services);
        usort($all, static fn ($a, $b) => strcmp($b['event_time'], $a['event_time']));

        return $this->response->setJSON(['data' => $all]);
    }

    public function storeBills($storeId)
    {
        $cid = $this->clientId();
        $tid = (int) $storeId;

        $bills = $this->db->table('bills')
            ->select('id, status, cycle_start, cycle_end, total_amount, payment_method, gateway_provider, payment_url, paid_at, created_at')
            ->where('client_id', $cid)
            ->where('tenant_id', $tid)
            ->orderBy('id', 'DESC')
            ->get()
            ->getResult();

        return $this->response->setJSON(['data' => $bills]);
    }
}
