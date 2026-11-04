<?php
declare(strict_types=1);

namespace App\Models;

final class Aviso extends Modelo
{
    public function crear(int $usuarioId, ?int $reparacionId, string $mensaje): int
    {
        return $this->insertarEn('avisos', ['usuario_id' => $usuarioId, 'reparacion_id' => $reparacionId, 'mensaje' => mb_substr($mensaje, 0, 255)]);
    }

    public function pendientes(int $usuarioId, int $limite = 10): array
    {
        $st = $this->db->prepare("SELECT a.*, r.codigo FROM avisos a LEFT JOIN reparaciones r ON r.id = a.reparacion_id
            WHERE a.usuario_id = ? AND a.leido = 0 ORDER BY a.id DESC LIMIT $limite");
        $st->execute([$usuarioId]);
        return $st->fetchAll();
    }

    public function contarPendientes(int $usuarioId): int
    {
        $st = $this->db->prepare('SELECT COUNT(*) FROM avisos WHERE usuario_id = ? AND leido = 0');
        $st->execute([$usuarioId]);
        return (int) $st->fetchColumn();
    }

    public function listar(int $usuarioId, int $limite = 100): array
    {
        $st = $this->db->prepare("SELECT a.*, r.codigo FROM avisos a LEFT JOIN reparaciones r ON r.id = a.reparacion_id
            WHERE a.usuario_id = ? ORDER BY a.id DESC LIMIT $limite");
        $st->execute([$usuarioId]);
        return $st->fetchAll();
    }

    public function marcarLeido(int $usuarioId, ?int $id = null): void
    {
        if ($id === null) {
            $this->db->prepare('UPDATE avisos SET leido = 1 WHERE usuario_id = ?')->execute([$usuarioId]);
        } else {
            $this->db->prepare('UPDATE avisos SET leido = 1 WHERE usuario_id = ? AND id = ?')->execute([$usuarioId, $id]);
        }
    }

    public function marcarNoLeido(int $usuarioId, int $id): void
    {
        $this->db->prepare('UPDATE avisos SET leido = 0 WHERE usuario_id = ? AND id = ?')->execute([$usuarioId, $id]);
    }

    /** ¿Existe ya un aviso con este mensaje para la reparación hoy? (evita duplicados del cron) */
    public function existeHoy(int $usuarioId, int $reparacionId, string $mensaje): bool
    {
        $st = $this->db->prepare('SELECT COUNT(*) FROM avisos WHERE usuario_id = ? AND reparacion_id = ? AND mensaje = ? AND creado_en >= CURDATE()');
        $st->execute([$usuarioId, $reparacionId, mb_substr($mensaje, 0, 255)]);
        return (int) $st->fetchColumn() > 0;
    }
}
