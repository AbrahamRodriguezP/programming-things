<?php
require __DIR__ . '/vendor/autoload.php';

use Google\Client;
use Google\Service\Drive;

class GoogleDriveHelper {
    private $service;

    public function __construct() {
        $client = new Client();
        $client->setAuthConfig('oauth-credentials.json');
        $client->setScopes(Drive::DRIVE);
        $client->setAccessToken(json_decode(file_get_contents('token.json'), true));

        // Si el token expiró, lo actualizamos
        if ($client->isAccessTokenExpired()) {
            if ($client->getRefreshToken()) {
                $client->fetchAccessTokenWithRefreshToken($client->getRefreshToken());
                file_put_contents('token.json', json_encode($client->getAccessToken()));
            }
        }

        $this->service = new Drive($client);
    }

    // Listar archivos (ejemplo existente)
    public function listarArchivos() {
        $optParams = [
            'pageSize' => 10,
            'fields' => 'nextPageToken, files(id, name)'
        ];
        return $this->service->files->listFiles($optParams);
    }

    /**
     * Sube un archivo a Google Drive.
     * 
     * @param string $nombre Nombre con el que se guardará en Drive
     * @param string $rutaTemporal Ruta del archivo en el servidor (tmp_name)
     * @param string $mimeType Tipo de archivo (ej: application/pdf)
     * @param string|null $carpetaId ID de la carpeta destino
     * @return string ID del archivo creado en Drive
     */
    public function subirArchivo($nombre, $rutaTemporal, $mimeType, $carpetaId = null) {
        $fileMetadata = new \Google\Service\Drive\DriveFile([
            'name' => $nombre
        ]);

        if ($carpetaId) {
            $fileMetadata->setParents([$carpetaId]);
        }

        $content = file_get_contents($rutaTemporal);

        $file = $this->service->files->create($fileMetadata, [
            'data' => $content,
            'mimeType' => $mimeType,
            'uploadType' => 'multipart',
            'fields' => 'id'
        ]);

        return $file->id;
    }

    /**
     * Crea una carpeta en Google Drive.
     * 
     * @param string $nombre Nombre de la carpeta
     * @return string ID de la carpeta creada
     */
    public function crearCarpeta($nombre) {
        $fileMetadata = new \Google\Service\Drive\DriveFile([
            'name' => $nombre,
            'mimeType' => 'application/vnd.google-apps.folder'
        ]);

        $file = $this->service->files->create($fileMetadata, [
            'fields' => 'id'
        ]);

        return $file->id;
    }
}