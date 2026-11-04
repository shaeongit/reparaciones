<?php
declare(strict_types=1);

namespace App\Core;

use App\Models\Usuario;

/**
 * Usuario autenticado y comprobación de permisos.
 * La autorización se comprueba SIEMPRE aquí (servidor), nunca solo ocultando opciones en la vista.
 */
final class Auth
{
    /** @var array|null */
    private static $usuario = null;
    /** @var array<int,array<int,string>> */
    private static $permisos = [];

    public static function usuario(): ?array
    {
        if (self::$usuario === null) {
            $id = Session::get('usuario_id');
            if ($id) {
                $u = (new Usuario())->buscar((int) $id);
                self::$usuario = ($u !== null && (int) $u['activo'] === 1) ? $u : null;
            }
        }
        return self::$usuario;
    }

    public static function autenticado(): bool
    {
        return self::usuario() !== null;
    }

    public static function id(): int
    {
        $u = self::usuario();
        return $u ? (int) $u['id'] : 0;
    }

    public static function rol(): string
    {
        $u = self::usuario();
        return $u ? (string) $u['rol'] : '';
    }

    /** ¿Tiene el usuario actual el permiso indicado? */
    public static function tiene(string $permiso): bool
    {
        $u = self::usuario();
        if ($u === null) {
            return false;
        }
        if ((string) $u['rol'] === 'administracion') {
            return true; // config/permisos.php: administración tiene todos los permisos ('*'), incluidos los añadidos después del seed
        }
        $rolId = (int) $u['rol_id'];
        if (!isset(self::$permisos[$rolId])) {
            self::$permisos[$rolId] = (new Usuario())->permisosDeRol($rolId);
        }
        return in_array($permiso, self::$permisos[$rolId], true);
    }

    /** Alias de tiene(). */
    public static function tienePermiso(string $permiso): bool
    {
        return self::tiene($permiso);
    }

    public static function iniciar(int $usuarioId): void
    {
        Session::regenerar();
        Session::set('usuario_id', $usuarioId);
        self::$usuario = null;
    }

    public static function cerrar(): void
    {
        self::$usuario = null;
        Session::destruir();
    }
}
