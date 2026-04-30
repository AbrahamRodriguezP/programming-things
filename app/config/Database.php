<?php

namespace App\Config;

use PDO;
use PDOException;

/**
 * Clase Singleton para la conexión a base de datos.
 * Garantiza una única conexión PDO durante todo el ciclo de vida de la petición.
 */
class Database
{
    /** @var PDO|null Instancia única de la conexión */
    private static ?PDO $connection = null;

    /**
     * Constructor privado para evitar instanciación externa.
     */
    private function __construct() {}

    /**
     * Obtiene la instancia de conexión PDO.
     * Si no existe, la crea.
     *
     * @return PDO
     * @throws PDOException Si la conexión falla
     */
    public static function getConnection(): PDO
    {
        if (self::$connection === null) {
            try {
                self::$connection = new PDO(
                    Config::getDsn(),
                    Config::DB_USER,
                    Config::DB_PASS,
                    [
                        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                        PDO::ATTR_EMULATE_PREPARES   => false,
                    ]
                );

                // Configurar charset para PostgreSQL
                if (Config::DB_DRIVER === 'pgsql') {
                    self::$connection->exec("SET NAMES '" . Config::DB_CHARSET . "'");
                }
            } catch (PDOException $e) {
                throw new PDOException(
                    'Error de conexión a la base de datos: ' . $e->getMessage(),
                    (int) $e->getCode()
                );
            }
        }

        return self::$connection;
    }

    /**
     * Cierra la conexión (útil para tests).
     */
    public static function close(): void
    {
        self::$connection = null;
    }
}
