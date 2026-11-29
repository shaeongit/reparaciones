<?php
declare(strict_types=1);

namespace App\Models;

final class Presupuesto extends Modelo
{
    public function buscar(int $id): ?array
    {
        $st = $this->db->prepare('SELECT * FROM presupuestos WHERE id = ?');
        $st->execute([$id]);
        $p = $st->fetch() ?: null;
        return $p ? $this->caducarSiProcede($p) : null;
    }

    /** Lee el presupuesto bloqueando su fila hasta el final de la transacción en curso (SELECT ... FOR UPDATE). */
    public function bloquear(int $id): ?array
    {
        $st = $this->db->prepare('SELECT * FROM presupuestos WHERE id = ? FOR UPDATE');
        $st->execute([$id]);
        $p = $st->fetch() ?: null;
        return $p ? $this->caducarSiProcede($p) : null;
    }

    public function buscarPorTokenHash(string $hash): ?array
    {
        $st = $this->db->prepare('SELECT * FROM presupuestos WHERE token_hash = ?');
        $st->execute([$hash]);
        $p = $st->fetch() ?: null;
        return $p ? $this->caducarSiProcede($p) : null;
    }

    /** Si un presupuesto enviado ha superado su validez, se marca como caducado. */
    private function caducarSiProcede(array $p): array
    {
        if ($p['estado'] === 'enviado' && $p['valido_hasta'] < date('Y-m-d')) {
            $this->db->prepare("UPDATE presupuestos SET estado = 'caducado' WHERE id = ?")->execute([$p['id']]);
            $p['estado'] = 'caducado';
        }
        return $p;
    }

    public function deReparacion(int $reparacionId): array
    {
        $st = $this->db->prepare('SELECT * FROM presupuestos WHERE reparacion_id = ? ORDER BY id DESC');
        $st->execute([$reparacionId]);
        return $st->fetchAll();
    }

    public function lineas(int $presupuestoId): array
    {
        $st = $this->db->prepare('SELECT * FROM presupuesto_lineas WHERE presupuesto_id = ? ORDER BY id');
        $st->execute([$presupuestoId]);
        return $st->fetchAll();
    }

    public function tieneAprobado(int $reparacionId): bool
    {
        $st = $this->db->prepare("SELECT COUNT(*) FROM presupuestos WHERE reparacion_id = ? AND estado = 'aprobado'");
        $st->execute([$reparacionId]);
        return (int) $st->fetchColumn() > 0;
    }

    public function insertar(array $datos): int
    {
        return $this->insertarEn('presupuestos', $datos);
    }

    public function actualizar(int $id, array $datos): void
    {
        $this->actualizarEn('presupuestos', $id, $datos);
    }

    public function borrarLineas(int $presupuestoId): void
    {
        $this->db->prepare('DELETE FROM presupuesto_lineas WHERE presupuesto_id = ?')->execute([$presupuestoId]);
    }

    public function insertarLinea(int $presupuestoId, array $l): void
    {
        $this->insertarEn('presupuesto_lineas', [
            'presupuesto_id'  => $presupuestoId,
            'tipo'            => in_array($l['tipo'] ?? '', ['pieza', 'mano_obra', 'otro'], true) ? $l['tipo'] : 'otro',
            'concepto'        => mb_substr((string) $l['concepto'], 0, 200),
            'cantidad'        => (float) $l['cantidad'],
            'precio_unitario' => (float) $l['precio_unitario'],
        ]);
    }

    public function marcarEnviado(int $id, string $tokenHash, string $expira): void
    {
        $this->actualizarEn('presupuestos', $id, [
            'estado' => 'enviado', 'token_hash' => $tokenHash, 'token_expira' => $expira, 'token_usado_en' => null,
        ]);
    }

    public function registrarRespuesta(int $id, string $estado, string $medio, ?string $ip, ?int $usuarioId): void
    {
        $this->actualizarEn('presupuestos', $id, [
            'estado' => $estado, 'respuesta_medio' => $medio, 'respuesta_ip' => $ip,
            'respuesta_fecha' => date('Y-m-d H:i:s'), 'token_usado_en' => date('Y-m-d H:i:s'),
            'registrado_por' => $usuarioId,
        ]);
    }

    public function encolarCorreo(int $reparacionId, string $destinatario, string $asunto, string $cuerpo): void
    {
        $this->insertarEn('cola_correos', ['reparacion_id' => $reparacionId, 'destinatario' => $destinatario, 'asunto' => $asunto, 'cuerpo' => $cuerpo]);
    }
}
