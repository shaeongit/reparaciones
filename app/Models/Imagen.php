<?php
declare(strict_types=1);

namespace App\Models;

final class Imagen extends Modelo
{
    public function buscar(int $id): ?array
    {
        $st = $this->db->prepare('SELECT i.*, r.tecnico_id, r.codigo FROM imagenes i JOIN reparaciones r ON r.id = i.reparacion_id WHERE i.id = ?');
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }

    public function deReparacion(int $reparacionId): array
    {
        $st = $this->db->prepare('SELECT i.*, u.nombre AS usuario FROM imagenes i JOIN usuarios u ON u.id = i.subido_por WHERE i.reparacion_id = ? ORDER BY i.id');
        $st->execute([$reparacionId]);
        return $st->fetchAll();
    }

    public function insertar(array $datos): int
    {
        return $this->insertarEn('imagenes', $datos);
    }

    public function borrar(int $id): void
    {
        $this->db->prepare('DELETE FROM imagenes WHERE id = ?')->execute([$id]);
    }

    /** Imágenes de reparaciones cerradas hace más de $meses meses (política de retención). */
    public function caducadas(int $meses): array
    {
        $st = $this->db->prepare('SELECT i.*, r.codigo FROM imagenes i JOIN reparaciones r ON r.id = i.reparacion_id
            JOIN estados s ON s.id = r.estado_id
            WHERE s.es_final = 1 AND r.fecha_entrega IS NOT NULL AND r.fecha_entrega < DATE_SUB(NOW(), INTERVAL ? MONTH)');
        $st->execute([$meses]);
        return $st->fetchAll();
    }
}
