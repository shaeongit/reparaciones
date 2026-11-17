<?php
declare(strict_types=1);

namespace App\Models;

/** Plantillas de correo, reglas de notificación y cola de envío (R11). */
final class Notificacion extends Modelo
{
    // --- plantillas ---
    public function plantillas(): array
    {
        return $this->db->query('SELECT * FROM plantillas_correo ORDER BY nombre')->fetchAll();
    }

    public function plantilla(int $id): ?array
    {
        $st = $this->db->prepare('SELECT * FROM plantillas_correo WHERE id = ?');
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }

    public function guardarPlantilla(?int $id, array $datos): int
    {
        if ($id) {
            $this->actualizarEn('plantillas_correo', $id, $datos);
            return $id;
        }
        return $this->insertarEn('plantillas_correo', $datos);
    }

    // --- reglas ---
    public function reglas(): array
    {
        return $this->db->query('SELECT g.*, s.nombre AS estado, s.codigo AS estado_codigo, p.nombre AS plantilla
            FROM reglas_notificacion g JOIN estados s ON s.id = g.estado_id JOIN plantillas_correo p ON p.id = g.plantilla_id
            ORDER BY s.orden, g.destinatario')->fetchAll();
    }

    public function reglasActivasPorEstado(int $estadoId): array
    {
        $st = $this->db->prepare('SELECT g.*, p.asunto, p.cuerpo FROM reglas_notificacion g JOIN plantillas_correo p ON p.id = g.plantilla_id
            WHERE g.estado_id = ? AND g.activa = 1');
        $st->execute([$estadoId]);
        return $st->fetchAll();
    }

    public function crearRegla(int $estadoId, int $plantillaId, string $destinatario): int
    {
        return $this->insertarEn('reglas_notificacion', ['estado_id' => $estadoId, 'plantilla_id' => $plantillaId, 'destinatario' => $destinatario]);
    }

    public function alternarRegla(int $id): void
    {
        $this->db->prepare('UPDATE reglas_notificacion SET activa = 1 - activa WHERE id = ?')->execute([$id]);
    }

    public function borrarRegla(int $id): void
    {
        $this->db->prepare('DELETE FROM reglas_notificacion WHERE id = ?')->execute([$id]);
    }

    // --- cola ---
    public function encolar(?int $reparacionId, string $destinatario, string $asunto, string $cuerpo): int
    {
        return $this->insertarEn('cola_correos', ['reparacion_id' => $reparacionId, 'destinatario' => $destinatario, 'asunto' => mb_substr($asunto, 0, 200), 'cuerpo' => $cuerpo]);
    }

    public function pendientes(int $maxIntentos, int $limite = 50): array
    {
        $st = $this->db->prepare("SELECT * FROM cola_correos WHERE estado = 'pendiente' AND intentos < ? ORDER BY id LIMIT $limite");
        $st->execute([$maxIntentos]);
        return $st->fetchAll();
    }

    public function marcarEnviado(int $id): void
    {
        $this->db->prepare("UPDATE cola_correos SET estado = 'enviado', enviado_en = NOW(), intentos = intentos + 1, ultimo_error = NULL WHERE id = ?")->execute([$id]);
    }

    public function marcarIntentoFallido(int $id, string $error, int $maxIntentos): void
    {
        // MySQL/MariaDB evalúan las asignaciones de un UPDATE de izquierda a derecha: el estado se calcula
        // ANTES de incrementar "intentos" para que intentos + 1 sea el número de este intento.
        $this->db->prepare("UPDATE cola_correos SET estado = IF(intentos + 1 >= ?, 'error', 'pendiente'),
            intentos = intentos + 1, ultimo_error = ? WHERE id = ?")->execute([$maxIntentos, mb_substr($error, 0, 255), $id]);
    }

    public function registroEnvios(int $limite = 100): array
    {
        return $this->db->query("SELECT c.*, r.codigo FROM cola_correos c LEFT JOIN reparaciones r ON r.id = c.reparacion_id ORDER BY c.id DESC LIMIT $limite")->fetchAll();
    }
}
