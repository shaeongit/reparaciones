<?php
declare(strict_types=1);

namespace App\Core;

use PDO;

/**
 * Conexión única a la base de datos mediante PDO (patrón singleton).
 * Todas las consultas del proyecto usan sentencias preparadas.
 */
final class Database
{
    /** @var PDO|null */
    private static $pdo = null;

    public static function conexion(): PDO
    {
        if (self::$pdo === null) {
            if (Config::get('DB_NAME') === null && defined('BASE_PATH')) {
                Config::cargar(BASE_PATH . '/.env'); // scripts CLI (seed, cron, tests)
            }
            $dsn = sprintf(
                'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
                Config::get('DB_HOST', '127.0.0.1'),
                Config::get('DB_PORT', '3306'),
                Config::get('DB_NAME', 'reparaciones')
            );
            self::$pdo = new PDO($dsn, (string) Config::get('DB_USER'), (string) Config::get('DB_PASS'), [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
            // NOW() de MariaDB debe usar la misma zona horaria que PHP (APP_TIMEZONE). Si el servidor está en UTC,
            // las fechas guardadas con NOW() y comparadas con time() en PHP (bloqueo de login, caducidades) no cuadran.
            $zona = new \DateTimeZone((string) Config::get('APP_TIMEZONE', 'Europe/Madrid'));
            date_default_timezone_set($zona->getName()); // también en los scripts de consola (seed, datos de prueba)
            self::$pdo->exec("SET time_zone = '" . (new \DateTime('now', $zona))->format('P') . "'");
        }
        return self::$pdo;
    }

    /** Permite inyectar una conexión (útil en pruebas). */
    public static function usar(PDO $pdo): void
    {
        self::$pdo = $pdo;
    }
}
