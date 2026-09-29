<?php
declare(strict_types=1);

namespace App\Models;

final class LogActividad extends Modelo
{
    public function listar(array $filtros = [], int $limite = 200): array
    {
        $where = [];
        $params = [];
        if (!empty($filtros['usuario_id'])) { $where[] = 'l.usuario_id = ?'; $params[] = (int) $filtros['usuario_id']; }
        if (!empty($filtros['tipo']))       { $where[] = 'l.tipo LIKE ?';    $params[] = $filtros['tipo'] . '%'; }
        if (!empty($filtros['desde']))      { $where[] = 'l.fecha >= ?';     $params[] = $filtros['desde'] . ' 00:00:00'; }
        if (!empty($filtros['hasta']))      { $where[] = 'l.fecha <= ?';     $params[] = $filtros['hasta'] . ' 23:59:59'; }
        $sql = 'SELECT l.*, u.nombre AS usuario FROM log_actividad l LEFT JOIN usuarios u ON u.id = l.usuario_id'
             . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . " ORDER BY l.fecha DESC, l.id DESC LIMIT $limite";
        $st = $this->db->prepare($sql);
        $st->execute($params);
        return $st->fetchAll();
    }
}
