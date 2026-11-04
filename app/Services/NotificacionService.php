<?php
declare(strict_types=1);

namespace App\Services;

use App\Models\Aviso;
use App\Models\Notificacion;
use App\Models\Parametro;
use App\Models\Usuario;

/**
 * R11 y R12: ante un cambio de estado, aplica las reglas configuradas (correos a la cola)
 * y genera los avisos internos. Nunca envía correo en la petición: solo encola.
 */
final class NotificacionService
{
    /** Sustituye las variables {clave} de una plantilla. Función pura: se prueba en tests. */
    public static function renderizar(string $texto, array $variables): string
    {
        $claves = [];
        foreach ($variables as $k => $v) {
            $claves['{' . $k . '}'] = (string) $v;
        }
        return strtr($texto, $claves);
    }

    /** @return array<string,string> variables disponibles para una reparación */
    public static function variables(array $rep, string $enlace = ''): array
    {
        return [
            'cliente'          => $rep['cliente_nombre'] ?? '',
            'codigo'           => $rep['codigo'] ?? '',
            'equipo'           => trim(($rep['equipo_tipo'] ?? '') . ' ' . ($rep['equipo_marca'] ?? '') . ' ' . ($rep['equipo_modelo'] ?? '')),
            'estado'           => $rep['estado_nombre'] ?? '',
            'tecnico'          => $rep['tecnico_nombre'] ?? 'sin asignar',
            'empresa'          => Parametro::get('empresa_nombre'),
            'telefono_empresa' => Parametro::get('empresa_telefono'),
            'enlace'           => $enlace,
        ];
    }

    /** Llamar tras un cambio de estado con la reparación ya actualizada. */
    public static function estadoCambiado(array $rep, ?int $usuarioOrigenId = null): void
    {
        $notif = new Notificacion();
        $vars  = self::variables($rep);
        $usuarios = new Usuario();

        foreach ($notif->reglasActivasPorEstado((int) $rep['estado_id']) as $regla) {
            $asunto = self::renderizar($regla['asunto'], $vars);
            $cuerpo = self::renderizar($regla['cuerpo'], $vars);
            foreach (self::destinatarios($regla['destinatario'], $rep, $usuarios) as $email) {
                $notif->encolar((int) $rep['id'], $email, $asunto, $cuerpo);
            }
        }

        // Avisos internos (campanita): técnico asignado y administración, salvo quien hizo el cambio
        $mensaje = $rep['codigo'] . ' → ' . $rep['estado_nombre'];
        $destinos = [];
        if (!empty($rep['tecnico_id'])) {
            $destinos[] = (int) $rep['tecnico_id'];
        }
        foreach ($usuarios->porRol('administracion') as $u) {
            $destinos[] = (int) $u['id'];
        }
        self::avisar(array_unique($destinos), (int) $rep['id'], $mensaje, $usuarioOrigenId);
    }

    /** Aviso interno a varios usuarios, excluyendo al autor de la acción. */
    public static function avisar(array $usuarioIds, ?int $reparacionId, string $mensaje, ?int $excepto = null): void
    {
        $avisos = new Aviso();
        foreach ($usuarioIds as $uid) {
            if ($uid > 0 && $uid !== $excepto) {
                $avisos->crear($uid, $reparacionId, $mensaje);
            }
        }
    }

    /** @return string[] emails según el tipo de destinatario de la regla */
    private static function destinatarios(string $tipo, array $rep, Usuario $usuarios): array
    {
        switch ($tipo) {
            case 'cliente':
                return !empty($rep['cliente_email']) ? [$rep['cliente_email']] : [];
            case 'tecnico':
                if (!empty($rep['tecnico_id'])) {
                    $t = $usuarios->buscar((int) $rep['tecnico_id']);
                    return $t ? [$t['email']] : [];
                }
                return [];
            case 'administracion':
                return array_column($usuarios->porRol('administracion'), 'email');
        }
        return [];
    }
}
