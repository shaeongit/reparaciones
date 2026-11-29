<?php
declare(strict_types=1);

namespace App\Models;

final class Reparacion extends Modelo
{
    private const SELECT = 'SELECT r.*, s.codigo AS estado_codigo, s.nombre AS estado_nombre,
            e.tipo AS equipo_tipo, e.marca AS equipo_marca, e.modelo AS equipo_modelo, e.num_serie AS equipo_serie,
            c.id AS cliente_id, c.nombre AS cliente_nombre, c.telefono AS cliente_telefono, c.email AS cliente_email,
            t.nombre AS tecnico_nombre
        FROM reparaciones r
        JOIN estados s ON s.id = r.estado_id
        JOIN equipos e ON e.id = r.equipo_id
        JOIN clientes c ON c.id = e.cliente_id
        LEFT JOIN usuarios t ON t.id = r.tecnico_id';

    public function buscar(int $id): ?array
    {
        $st = $this->db->prepare(self::SELECT . ' WHERE r.id = ?');
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }

    /**
     * Lee la reparación bloqueando su fila hasta el final de la transacción en curso (SELECT ... FOR UPDATE).
     * Otra petición que intente cambiarla a la vez espera, y después ve los datos ya actualizados.
     */
    public function bloquear(int $id): ?array
    {
        $this->db->prepare('SELECT id FROM reparaciones WHERE id = ? FOR UPDATE')->execute([$id]);
        return $this->buscar($id);
    }

    public function buscarPorCodigoPublico(string $codigo): ?array
    {
        $st = $this->db->prepare(self::SELECT . ' WHERE r.codigo_publico = ?');
        $st->execute([$codigo]);
        return $st->fetch() ?: null;
    }

    /**
     * Listado con filtros, ordenación y paginación.
     * $filtros: q, estado (código), tecnico_id, desde, hasta (fecha de entrada), tipo (equipo),
     *           orden (fecha_entrada|codigo|cliente|estado), dir (asc|desc).
     */
    public function listar(array $filtros = [], int $limite = 25, int $pagina = 1): array
    {
        [$where, $params] = $this->condiciones($filtros);
        $ordenes = ['fecha_entrada' => 'r.fecha_entrada', 'codigo' => 'r.codigo', 'cliente' => 'c.nombre', 'estado' => 's.orden'];
        $orden = $ordenes[$filtros['orden'] ?? ''] ?? 'r.fecha_entrada';
        $dir   = (($filtros['dir'] ?? 'desc') === 'asc') ? 'ASC' : 'DESC';
        $offset = max(0, ($pagina - 1) * $limite);
        $sql = self::SELECT . $where . " ORDER BY $orden $dir, r.id DESC LIMIT $limite OFFSET $offset";
        $st = $this->db->prepare($sql);
        $st->execute($params);
        return $st->fetchAll();
    }

    public function contar(array $filtros = []): int
    {
        [$where, $params] = $this->condiciones($filtros);
        $st = $this->db->prepare('SELECT COUNT(*) FROM reparaciones r JOIN estados s ON s.id = r.estado_id
            JOIN equipos e ON e.id = r.equipo_id JOIN clientes c ON c.id = e.cliente_id' . $where);
        $st->execute($params);
        return (int) $st->fetchColumn();
    }

    /** @return array{0:string,1:array} cláusula WHERE y parámetros */
    private function condiciones(array $f): array
    {
        $where = [];
        $params = [];
        if (!empty($f['q'])) {
            $where[] = '(r.codigo LIKE ? OR c.nombre LIKE ? OR e.num_serie LIKE ? OR e.marca LIKE ? OR e.modelo LIKE ?)';
            $like = '%' . $f['q'] . '%';
            array_push($params, $like, $like, $like, $like, $like);
        }
        if (!empty($f['estado']))     { $where[] = 's.codigo = ?';          $params[] = $f['estado']; }
        if (!empty($f['tecnico_id'])) { $where[] = 'r.tecnico_id = ?';      $params[] = (int) $f['tecnico_id']; }
        if (!empty($f['tipo']))       { $where[] = 'e.tipo = ?';            $params[] = $f['tipo']; }
        if (!empty($f['desde']))      { $where[] = 'r.fecha_entrada >= ?';  $params[] = $f['desde'] . ' 00:00:00'; }
        if (!empty($f['hasta']))      { $where[] = 'r.fecha_entrada <= ?';  $params[] = $f['hasta'] . ' 23:59:59'; }
        if (!empty($f['abiertas']))   { $where[] = 's.es_final = 0'; }
        return [$where ? ' WHERE ' . implode(' AND ', $where) : '', $params];
    }

    /** Tipos de equipo distintos (para el filtro). */
    public function tiposEquipo(): array
    {
        return $this->db->query('SELECT DISTINCT tipo FROM equipos ORDER BY tipo')->fetchAll(\PDO::FETCH_COLUMN);
    }

    /** Contadores por estado (para el panel). $tecnicoId limita a las asignadas a ese técnico. */
    public function contarPorEstado(?int $tecnicoId = null): array
    {
        $sql = 'SELECT s.codigo, s.nombre, s.orden, COUNT(r.id) AS total FROM estados s
                LEFT JOIN reparaciones r ON r.estado_id = s.id' . ($tecnicoId ? ' AND r.tecnico_id = ?' : '') . '
                GROUP BY s.id ORDER BY s.orden';
        $st = $this->db->prepare($sql);
        $st->execute($tecnicoId ? [$tecnicoId] : []);
        return $st->fetchAll();
    }

    public function insertar(array $datos): int
    {
        return $this->insertarEn('reparaciones', $datos);
    }

    public function actualizar(int $id, array $datos): void
    {
        $this->actualizarEn('reparaciones', $id, $datos);
    }

    public function actualizarEstado(int $id, int $estadoId, array $extra = []): void
    {
        $this->actualizarEn('reparaciones', $id, ['estado_id' => $estadoId] + $extra);
    }

    public function registrarHistorial(int $reparacionId, ?int $anteriorId, int $nuevoId, ?int $usuarioId, string $medio, ?string $observaciones): void
    {
        $this->insertarEn('historial_estados', [
            'reparacion_id'      => $reparacionId,
            'estado_anterior_id' => $anteriorId,
            'estado_nuevo_id'    => $nuevoId,
            'usuario_id'         => $usuarioId,
            'medio'              => $medio,
            'observaciones'      => $observaciones,
        ]);
    }

    public function historial(int $reparacionId): array
    {
        $st = $this->db->prepare('SELECT h.*, sa.nombre AS anterior, sn.nombre AS nuevo, u.nombre AS usuario
            FROM historial_estados h
            LEFT JOIN estados sa ON sa.id = h.estado_anterior_id
            JOIN estados sn ON sn.id = h.estado_nuevo_id
            LEFT JOIN usuarios u ON u.id = h.usuario_id
            WHERE h.reparacion_id = ? ORDER BY h.fecha DESC, h.id DESC');
        $st->execute([$reparacionId]);
        return $st->fetchAll();
    }
}
