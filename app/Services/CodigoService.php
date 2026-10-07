<?php
declare(strict_types=1);

namespace App\Services;

use PDO;

/**
 * Genera identificadores correlativos por año (REP-2026-00001, PRE-2026-00001).
 * Debe llamarse dentro de una transacción: bloquea la última fila del año.
 */
final class CodigoService
{
    public static function siguiente(PDO $pdo, string $tabla, string $columna, string $prefijo): string
    {
        $anio = date('Y');
        $like = sprintf('%s-%s-%%', $prefijo, $anio);
        $st = $pdo->prepare("SELECT $columna FROM $tabla WHERE $columna LIKE ? ORDER BY $columna DESC LIMIT 1 FOR UPDATE");
        $st->execute([$like]);
        $ultimo = $st->fetchColumn();
        $n = $ultimo ? (int) substr((string) $ultimo, -5) + 1 : 1;
        return sprintf('%s-%s-%05d', $prefijo, $anio, $n);
    }

    /** Código aleatorio opaco para el QR: no revela id ni datos del cliente. */
    public static function codigoPublico(): string
    {
        return bin2hex(random_bytes(16));
    }
}
