<?php
declare(strict_types=1);

namespace App\Models;

final class Usuario extends Modelo
{
    public function buscar(int $id): ?array
    {
        $st = $this->db->prepare('SELECT u.*, r.nombre AS rol FROM usuarios u JOIN roles r ON r.id = u.rol_id WHERE u.id = ?');
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }

    public function buscarPorEmail(string $email): ?array
    {
        $st = $this->db->prepare('SELECT u.*, r.nombre AS rol FROM usuarios u JOIN roles r ON r.id = u.rol_id WHERE u.email = ?');
        $st->execute([$email]);
        return $st->fetch() ?: null;
    }

    /** @return array<int,string> claves de permiso del rol */
    public function permisosDeRol(int $rolId): array
    {
        $st = $this->db->prepare('SELECT p.clave FROM rol_permiso rp JOIN permisos p ON p.id = rp.permiso_id WHERE rp.rol_id = ?');
        $st->execute([$rolId]);
        return $st->fetchAll(\PDO::FETCH_COLUMN);
    }

    public function listar(): array
    {
        return $this->db->query('SELECT u.*, r.nombre AS rol FROM usuarios u JOIN roles r ON r.id = u.rol_id ORDER BY u.nombre')->fetchAll();
    }

    /** Usuarios a los que se puede asignar una reparación (técnicos y administración). */
    public function tecnicos(): array
    {
        return $this->db->query("SELECT u.id, u.nombre FROM usuarios u JOIN roles r ON r.id = u.rol_id
            WHERE u.activo = 1 AND r.nombre IN ('tecnico','administracion') ORDER BY u.nombre")->fetchAll();
    }

    /** Usuarios activos de un rol. */
    public function porRol(string $rol): array
    {
        $st = $this->db->prepare('SELECT u.id, u.nombre, u.email FROM usuarios u JOIN roles r ON r.id = u.rol_id WHERE u.activo = 1 AND r.nombre = ? ORDER BY u.nombre');
        $st->execute([$rol]);
        return $st->fetchAll();
    }

    /** Roles asignables a personas (excluye el rol interno 'sistema'). */
    public function roles(): array
    {
        return $this->db->query("SELECT id, nombre FROM roles WHERE nombre <> 'sistema' ORDER BY id")->fetchAll();
    }

    public function insertar(array $datos): int
    {
        return $this->insertarEn('usuarios', $datos);
    }

    public function actualizar(int $id, array $datos): void
    {
        $this->actualizarEn('usuarios', $id, $datos);
    }

    public function registrarIntentoFallido(int $id, int $maxIntentos, int $minutosBloqueo): void
    {
        $this->db->prepare('UPDATE usuarios SET intentos_fallidos = intentos_fallidos + 1 WHERE id = ?')->execute([$id]);
        $this->db->prepare('UPDATE usuarios SET bloqueado_hasta = DATE_ADD(NOW(), INTERVAL ? MINUTE), intentos_fallidos = 0
                            WHERE id = ? AND intentos_fallidos >= ?')->execute([$minutosBloqueo, $id, $maxIntentos]);
    }

    public function reiniciarIntentos(int $id): void
    {
        $this->db->prepare('UPDATE usuarios SET intentos_fallidos = 0, bloqueado_hasta = NULL WHERE id = ?')->execute([$id]);
    }
}
