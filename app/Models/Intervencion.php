<?php
declare(strict_types=1);

namespace App\Models;

final class Intervencion extends Modelo
{
    public function insertar(array $datos): int
    {
        return $this->insertarEn('intervenciones', $datos);
    }

    public function buscar(int $id): ?array
    {
        $st = $this->db->prepare('SELECT i.*, u.nombre AS tecnico, r.codigo, r.tecnico_id AS rep_tecnico_id
                                  FROM intervenciones i JOIN usuarios u ON u.id = i.tecnico_id JOIN reparaciones r ON r.id = i.reparacion_id
                                  WHERE i.id = ?');
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }

    public function actualizar(int $id, array $datos): void
    {
        $this->actualizarEn('intervenciones', $id, $datos);
    }

    public function borrar(int $id): void
    {
        $this->db->prepare('DELETE FROM intervenciones WHERE id = ?')->execute([$id]);
    }

    public function deReparacion(int $reparacionId): array
    {
        $st = $this->db->prepare('SELECT i.*, u.nombre AS tecnico, m.nombre AS modificado_por_nombre, TIMESTAMPDIFF(MINUTE, i.inicio, i.fin) AS minutos
                                  FROM intervenciones i JOIN usuarios u ON u.id = i.tecnico_id LEFT JOIN usuarios m ON m.id = i.modificado_por
                                  WHERE i.reparacion_id = ? ORDER BY i.inicio DESC');
        $st->execute([$reparacionId]);
        return $st->fetchAll();
    }

    public function minutosTotales(int $reparacionId): int
    {
        $st = $this->db->prepare('SELECT COALESCE(SUM(TIMESTAMPDIFF(MINUTE, inicio, fin)), 0) FROM intervenciones WHERE reparacion_id = ?');
        $st->execute([$reparacionId]);
        return (int) $st->fetchColumn();
    }
}
