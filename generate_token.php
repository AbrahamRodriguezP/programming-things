<?php
require __DIR__ . '/vendor/autoload.php';

use Google\Client;
use Google\Service\Drive;

// 1. Configurar el cliente
$client = new Client();
$client->setApplicationName('Mi Proyecto Google Drive');
$client->setScopes(Drive::DRIVE); // Acceso total a Drive
$client->setAuthConfig('oauth-credentials.json'); // El archivo que bajaste de Google
$client->setAccessType('offline');
$client->setPrompt('select_account consent');

// 2. Ruta donde se guardará el token
$tokenPath = 'token.json';

if (file_exists($tokenPath)) {
    echo "El archivo token.json ya existe. Bórralo si quieres generar uno nuevo.";
    exit;
}

// 3. Obtener el código de verificación
$authUrl = $client->createAuthUrl();
printf("1. Abre el siguiente enlace en tu navegador:\n%s\n", $authUrl);
print("2. Introduce el código de verificación que te dará Google: ");
$authCode = trim(fgets(STDIN));

// 4. Intercambiar código por Token
$accessToken = $client->fetchAccessTokenWithAuthCode($authCode);
$client->setAccessToken($accessToken);

// 5. Guardar el token en un archivo
if (!file_exists(dirname($tokenPath))) {
    mkdir(dirname($tokenPath), 0700, true);
}
file_put_contents($tokenPath, json_encode($client->getAccessToken()));

echo "\n¡Listo! El archivo token.json se ha creado correctamente.\n";