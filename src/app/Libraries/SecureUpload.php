<?php

namespace App\Libraries;

use CodeIgniter\HTTP\Files\UploadedFile;

/**
 * Validates uploaded files strictly by real MIME type and size,
 * stores them outside FCPATH (in writable/uploads), and derives
 * safe extensions from MIME rather than trusting user filenames.
 */
class SecureUpload
{
    private const IMAGE_MIMES = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    private const VACCINE_MIMES = [
        'image/jpeg'      => 'jpg',
        'image/png'       => 'png',
        'image/webp'      => 'webp',
        'application/pdf' => 'pdf',
    ];

    public static function storePetPhoto(?UploadedFile $file): array
    {
        return self::store($file, self::IMAGE_MIMES, 3 * 1024 * 1024, 'pets', 'A foto deve ser JPG, PNG ou WEBP de até 3MB.');
    }

    public static function storeTenantLogo(?UploadedFile $file): array
    {
        return self::store($file, self::IMAGE_MIMES, 3 * 1024 * 1024, 'logos', 'O logo deve ser JPG, PNG ou WEBP de até 3MB.');
    }

    public static function storeGalleryPhoto(?UploadedFile $file): array
    {
        return self::store($file, self::IMAGE_MIMES, 4 * 1024 * 1024, 'gallery', 'A foto da galeria deve ser JPG, PNG ou WEBP de até 4MB.');
    }

    public static function storePetUpdatePhoto(?UploadedFile $file): array
    {
        return self::store($file, self::IMAGE_MIMES, 4 * 1024 * 1024, 'updates', 'A foto da atualização deve ser JPG, PNG ou WEBP de até 4MB.');
    }

    public static function storeVaccineProof(?UploadedFile $file): array
    {
        return self::store($file, self::VACCINE_MIMES, 5 * 1024 * 1024, 'vaccines', 'O comprovante deve ser PDF, JPG, PNG ou WEBP de até 5MB.');
    }

    private static function store(?UploadedFile $file, array $allowedMimes, int $maxBytes, string $folder, string $typeErrorMsg): array
    {
        if (!$file || $file->getError() === UPLOAD_ERR_NO_FILE) {
            return ['ok' => true, 'path' => null];
        }

        if (!$file->isValid() || $file->hasMoved()) {
            return ['ok' => false, 'error' => 'Falha no envio do arquivo. Tente novamente.'];
        }

        if ($file->getSize() > $maxBytes) {
            return ['ok' => false, 'error' => $typeErrorMsg];
        }

        $mime = $file->getMimeType();
        if (!isset($allowedMimes[$mime])) {
            return ['ok' => false, 'error' => $typeErrorMsg];
        }

        // Extra check for images to verify binary header is actually a valid image
        if (str_starts_with($mime, 'image/') && @getimagesize($file->getTempName()) === false) {
            return ['ok' => false, 'error' => 'Arquivo de imagem inválido ou corrompido.'];
        }

        $ext = $allowedMimes[$mime];
        $safeName = bin2hex(random_bytes(16)) . '.' . $ext;
        $targetDir = WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . $folder;

        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0750, true);
        }

        $file->move($targetDir, $safeName);

        return [
            'ok'   => true,
            'path' => '/files/' . $folder . '/' . $safeName,
        ];
    }
}
