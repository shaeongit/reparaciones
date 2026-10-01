<?php
declare(strict_types=1);

namespace App\Models;

final class Equipo extends Modelo
{
    public function buscar(int $id): ?array
    {
        $st = $this->db->prepare('SELECT e.*, c.nombre AS cliente_nombre FROM equipos e JOIN clientes c ON c.id = e.cliente_id WHERE e.id = ?');
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }

    public function insertar(array $datos): int
    {
        return $this->insertarEn('equipos', $datos);
    }

    public function actualizar(int $id, array $datos): void
    {
        $this->actualizarEn('equipos', $id, $datos);
    }

    public function existeNumSerie(string $numSerie, ?int $excluirId = null): bool
    {
        $st = $this->db->prepare('SELECT COUNT(*) FROM equipos WHERE num_serie = ? AND id <> ?');
        $st->execute([$numSerie, $excluirId ?? 0]);
        return (int) $st->fetchColumn() > 0;
    }

    public function reparaciones(int $equipoId): array
    {
        $st = $this->db->prepare('SELECT r.*, s.nombre AS estado_nombre FROM reparaciones r JOIN estados s ON s.id = r.estado_id
                                  WHERE r.equipo_id = ? ORDER BY r.fecha_entrada DESC');
        $st->execute([$equipoId]);
        return $st->fetchAll();
    }
}
