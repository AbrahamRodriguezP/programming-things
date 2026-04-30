<?php

namespace App\Config;

/**
 * Clase de configuración centralizada de la aplicación.
 * Almacena constantes y parámetros globales.
 */
class Config
{
    /** Nombre de la aplicación */
    const APP_NAME = 'Backend API';

    /** Versión de la API */
    const APP_VERSION = '1.0.0';

    /** Modo debug (cambiar a false en producción) */
    const DEBUG = true;

    // ──────────────────────────────────────────────
    // Configuración de base de datos (PostgreSQL)
    // ──────────────────────────────────────────────
    const DB_DRIVER  = 'pgsql';       // Cambiar a 'mysql' si usas MySQL
    const DB_HOST    = 'localhost';
    const DB_PORT    = 5432;          // 3306 para MySQL
    const DB_NAME    = 'BolsaDB';
    const DB_USER    = 'postgres';
    const DB_PASS    = '12345';
    const DB_CHARSET = 'utf8';

    // ──────────────────────────────────────────────
    // Configuración JWT
    // ──────────────────────────────────────────────
    const JWT_SECRET     = 'tu_clave_secreta_super_segura_cambiar_en_produccion';
    const JWT_EXPIRATION = 3600;      // 1 hora en segundos
    const JWT_ALGORITHM  = 'HS256';

    /**
     * Obtiene el DSN de conexión PDO.
     *
     * @return string
     */
    public static function getDsn(): string
    {
        if (self::DB_DRIVER === 'pgsql') {
            return sprintf(
                'pgsql:host=%s;port=%d;dbname=%s',
                self::DB_HOST,
                self::DB_PORT,
                self::DB_NAME
            );
        }

        // MySQL / MariaDB
        return sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            self::DB_HOST,
            self::DB_PORT,
            self::DB_NAME,
            self::DB_CHARSET
        );
    }
}
