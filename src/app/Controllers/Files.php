<?php

namespace App\Controllers;

use App\Libraries\AuthSession;
use CodeIgniter\Exceptions\PageNotFoundException;

/**
 * Authenticated file delivery controller.
 * Serves user-uploaded pet photos and vaccine proofs stored outside public/
 * only to authorized owners (Client), linked establishments (Business), or Super Admin.
 */
class Files extends BaseController
{
    public function petPhoto(string $filename)
    {
        if (!preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $filename)) {
            throw PageNotFoundException::forPageNotFound();
        }

        $path = '/files/pets/' . $filename;
        $db = \Config\Database::connect();
        $pet = $db->table('pets')
            ->where('photo', $path)
            ->where('deleted_at', null)
            ->get()
            ->getRow();

        if (!$pet || !$this->canAccessPet((int) $pet->id, (int) $pet->client_id)) {
            return $this->response->setStatusCode(403)->setBody('Acesso negado.');
        }

        return $this->streamFile(WRITEPATH . 'uploads/pets/' . $filename);
    }

    public function vaccineProof(string $filename)
    {
        if (!preg_match('/^[a-f0-9]{32}\.(jpg|png|webp|pdf)$/', $filename)) {
            throw PageNotFoundException::forPageNotFound();
        }

        $path = '/files/vaccines/' . $filename;
        $db = \Config\Database::connect();
        $vaccine = $db->table('vaccines')
            ->select('vaccines.id, pets.id as pet_id, pets.client_id')
            ->join('pets', 'pets.id = vaccines.pet_id')
            ->where('vaccines.proof_file', $path)
            ->where('pets.deleted_at', null)
            ->get()
            ->getRow();

        if (!$vaccine || !$this->canAccessPet((int) $vaccine->pet_id, (int) $vaccine->client_id)) {
            return $this->response->setStatusCode(403)->setBody('Acesso negado.');
        }

        return $this->streamFile(WRITEPATH . 'uploads/vaccines/' . $filename);
    }

    /**
     * Publicly readable logo for active establishments (used in /{slug} storefront and portals).
     */
    public function tenantLogo(string $filename)
    {
        if (!preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $filename)) {
            throw PageNotFoundException::forPageNotFound();
        }

        $path = '/files/logos/' . $filename;
        $db = \Config\Database::connect();
        $tenant = $db->table('tenants')
            ->where('logo', $path)
            ->where('deleted_at', null)
            ->get()
            ->getRow();

        if (!$tenant) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $this->streamFile(WRITEPATH . 'uploads/logos/' . $filename);
    }

    /**
     * Publicly readable portfolio/showcase photo for active establishments.
     */
    public function galleryPhoto(string $filename)
    {
        if (!preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $filename)) {
            throw PageNotFoundException::forPageNotFound();
        }

        $path = '/files/gallery/' . $filename;
        $db = \Config\Database::connect();
        $row = $db->table('tenant_photos')
            ->join('tenants', 'tenants.id = tenant_photos.tenant_id')
            ->where('tenant_photos.photo_path', $path)
            ->where('tenants.deleted_at', null)
            ->get()
            ->getRow();

        if (!$row) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $this->streamFile(WRITEPATH . 'uploads/gallery/' . $filename);
    }

    /**
     * Authenticated real-time pet diary photo (only owner tutor, linked business, or super admin).
     */
    public function petUpdatePhoto(string $filename)
    {
        if (!preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $filename)) {
            throw PageNotFoundException::forPageNotFound();
        }

        $path = '/files/updates/' . $filename;
        $db = \Config\Database::connect();
        $upd = $db->table('pet_updates')
            ->where('photo_path', $path)
            ->get()
            ->getRow();

        if (!$upd || !$this->canAccessPet((int) $upd->pet_id, (int) $upd->client_id)) {
            return $this->response->setStatusCode(403)->setBody('Acesso negado.');
        }

        return $this->streamFile(WRITEPATH . 'uploads/updates/' . $filename);
    }

    private function canAccessPet(int $petId, int $ownerClientId): bool
    {
        if (AuthSession::isSuperAdmin()) {
            return true;
        }

        if (AuthSession::isClient() && (int) AuthSession::client('client_id') === $ownerClientId) {
            return true;
        }

        if (AuthSession::isBusiness()) {
            $tenantId = (int) AuthSession::business('tenant_id');
            $db = \Config\Database::connect();
            $linked = $db->table('pet_tenants')
                ->where('pet_id', $petId)
                ->where('tenant_id', $tenantId)
                ->countAllResults();
            if ($linked > 0) {
                return true;
            }
        }

        return false;
    }

    private function streamFile(string $fullPath)
    {
        if (!is_file($fullPath)) {
            throw PageNotFoundException::forPageNotFound();
        }

        $mime = mime_content_type($fullPath) ?: 'application/octet-stream';
        $allowed = ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'];
        if (!in_array($mime, $allowed, true)) {
            return $this->response->setStatusCode(403)->setBody('Tipo de arquivo não permitido.');
        }

        return $this->response
            ->setHeader('Content-Type', $mime)
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setHeader('Cache-Control', 'private, max-age=3600')
            ->setHeader('Content-Disposition', 'inline; filename="' . basename($fullPath) . '"')
            ->setBody((string) file_get_contents($fullPath));
    }
}
