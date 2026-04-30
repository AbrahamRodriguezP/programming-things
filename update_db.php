<?php
require_once 'app/config/Database.php';
use App\Config\Database;

try {
    $db = Database::getConnection();
    $db->exec("ALTER TABLE egresados ADD COLUMN cv_google_id VARCHAR(255)");
    echo "¡Columna cv_google_id agregada con éxito!";
} catch (Exception $e) {
    echo "Error o la columna ya existe: " . $e->getMessage();
}
