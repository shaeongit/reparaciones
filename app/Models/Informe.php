<?php
declare(strict_types=1);

namespace App\Models;

/** R15: consultas agregadas para los informes. $desde/$hasta en formato Y-m-d (fecha de entrada). */
final class Informe extends Modelo
{
    private function rango(string $desde, string $hasta): array
    {
        return [$desde . ' 00:00:00', $hasta . ' 23:59:59'];
    }

    public function porEstado(string $desde, string $hasta): array
    {
        $st = $this->db->prepare('SELECT s.codigo, s.nombre, COUNT(r.id) AS total FROM estados s
            LEFT JOIN reparaciones r ON r.estado_id = s.id AND r.fecha_entrada BETWEEN ? AND ?
            GROUP BY s.id ORDER BY s.orden');
        $st->execute($this->rango($desde, $hasta));
        return $st->fetchAll();
    }

    public function porTecnico(string $desde, string $hasta): array
    {
        $st = $this->db->prepare('SELECT COALESCE(u.nombre, "Sin asignar") AS tecnico, COUNT(r.id) AS total,
                SUM(s.es_final) AS cerradas,
                ROUND(AVG(CASE WHEN r.fecha_entrega IS NOT NULL THEN TIMESTAMPDIFF(HOUR, r.fecha_entrada, r.fecha_entrega) / 24 END), 1) AS dias_medios,
                COALESCE((SELECT SUM(TIMESTAMPDIFF(MINUTE, i.inicio, i.fin)) FROM intervenciones i JOIN reparaciones r2 ON r2.id = i.reparacion_id
                          WHERE i.tecnico_id = u.id AND r2.fecha_entrada BETWEEN ? AND ?), 0) AS minutos
            FROM reparaciones r JOIN estados s ON s.id = r.estado_id LEFT JOIN usuarios u ON u.id = r.tecnico_id
            WHERE r.fecha_entrada BETWEEN ? AND ? GROUP BY u.id ORDER BY total DESC');
        $st->execute(array_merge($this->rango($desde, $hasta), $this->rango($desde, $hasta)));
        return $st->fetchAll();
    }

    public function porTipoEquipo(string $desde, string $hasta): array
    {
        $st = $this->db->prepare('SELECT e.tipo, COUNT(r.id) AS total,
                ROUND(AVG(CASE WHEN r.fecha_entrega IS NOT NULL THEN TIMESTAMPDIFF(HOUR, r.fecha_entrada, r.fecha_entrega) / 24 END), 1) AS dias_medios
            FROM reparaciones r JOIN equipos e ON e.id = r.equipo_id
            WHERE r.fecha_entrada BETWEEN ? AND ? GROUP BY e.tipo ORDER BY total DESC');
        $st->execute($this->rango($desde, $hasta));
        return $st->fetchAll();
    }

    public function porMes(string $desde, string $hasta): array
    {
        $st = $this->db->prepare('SELECT DATE_FORMAT(fecha_entrada, "%Y-%m") AS mes, COUNT(*) AS entradas,
                SUM(fecha_entrega IS NOT NULL) AS entregadas
            FROM reparaciones WHERE fecha_entrada BETWEEN ? AND ? GROUP BY mes ORDER BY mes');
        $st->execute($this->rango($desde, $hasta));
        return $st->fetchAll();
    }

    public function presupuestos(string $desde, string $hasta): array
    {
        $st = $this->db->prepare('SELECT COUNT(*) AS total,
                SUM(p.estado = "aprobado") AS aprobados, SUM(p.estado = "rechazado") AS rechazados, SUM(p.estado = "caducado") AS caducados,
                COALESCE(SUM(CASE WHEN p.estado = "aprobado" THEN p.total END), 0) AS importe_aprobado,
                ROUND(AVG(p.total), 2) AS importe_medio
            FROM presupuestos p JOIN reparaciones r ON r.id = p.reparacion_id WHERE r.fecha_entrada BETWEEN ? AND ?');
        $st->execute($this->rango($desde, $hasta));
        return $st->fetch() ?: [];
    }

    public function resumen(string $desde, string $hasta): array
    {
        $st = $this->db->prepare('SELECT COUNT(*) AS total, SUM(fecha_entrega IS NOT NULL) AS entregadas,
                ROUND(AVG(CASE WHEN fecha_entrega IS NOT NULL THEN TIMESTAMPDIFF(HOUR, fecha_entrada, fecha_entrega) / 24 END), 1) AS dias_medios,
                SUM(garantia) AS garantia
            FROM reparaciones WHERE fecha_entrada BETWEEN ? AND ?');
        $st->execute($this->rango($desde, $hasta));
        return $st->fetch() ?: [];
    }

    /** Filas para exportar a CSV. $tabla: clientes | reparaciones | presupuestos */
    public function exportar(string $tabla, string $desde, string $hasta): array
    {
        switch ($tabla) {
            case 'clientes':
                return $this->db->query('SELECT c.codigo, c.nombre, c.nif, c.telefono, c.email, c.direccion, c.creado_en,
                    (SELECT COUNT(*) FROM equipos e WHERE e.cliente_id = c.id) AS equipos FROM clientes c ORDER BY c.nombre')->fetchAll();
            case 'presupuestos':
                $st = $this->db->prepare('SELECT p.numero, r.codigo AS reparacion, c.nombre AS cliente, p.estado, p.base, p.iva_pct, p.total, p.valido_hasta, p.respuesta_medio, p.respuesta_fecha, p.creado_en
                    FROM presupuestos p JOIN reparaciones r ON r.id = p.reparacion_id JOIN equipos e ON e.id = r.equipo_id JOIN clientes c ON c.id = e.cliente_id
                    WHERE r.fecha_entrada BETWEEN ? AND ? ORDER BY p.id');
                break;
            default:
                $st = $this->db->prepare('SELECT r.codigo, c.nombre AS cliente, e.tipo, e.marca, e.modelo, e.num_serie, s.nombre AS estado, u.nombre AS tecnico,
                    r.garantia, r.fecha_entrada, r.fecha_entrega, r.problema
                    FROM reparaciones r JOIN estados s ON s.id = r.estado_id JOIN equipos e ON e.id = r.equipo_id JOIN clientes c ON c.id = e.cliente_id
                    LEFT JOIN usuarios u ON u.id = r.tecnico_id WHERE r.fecha_entrada BETWEEN ? AND ? ORDER BY r.id');
        }
        $st->execute($this->rango($desde, $hasta));
        return $st->fetchAll();
    }
}
