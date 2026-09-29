<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Database;

/** Registro de actividad: accesos, intentos fallidos y acciones relevantes. */
final class LogService
{
    public static function registrar(string $tipo, string $descripcion, ?int $usuarioId = null, ?string $ip = null): void
    {
        $sql = 'INSERT INTO log_actividad (usuario_id, tipo, descripcion, ip) VALUES (?, ?, ?, ?)';
        Database::conexion()->prepare($sql)->execute([
            $usuarioId ?? (Auth::id() ?: null),
            $tipo,
            mb_substr($descripcion, 0, 255),
            $ip ?? ($_SERVER['REMOTE_ADDR'] ?? 'cli'),
        ]);
    }
}
