<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\Core\Database;
use App\Models\Presupuesto;

/**
 * Cálculo de importes y gestión del token de aprobación.
 * Los métodos calcular*, generarToken y validarToken son puros (sin BD) y
 * están cubiertos por pruebas unitarias.
 */
final class PresupuestoService
{
    public const TOKEN_HORAS_EXTRA = 24; // el enlace caduca 24 h después de la validez del presupuesto

    /**
     * @param array<int,array{cantidad:mixed,precio_unitario:mixed}> $lineas
     * @return array{base:float,iva:float,total:float}
     */
    public static function calcular(array $lineas, float $ivaPct): array
    {
        $base = 0.0;
        foreach ($lineas as $l) {
            $base += round((float) $l['cantidad'] * (float) $l['precio_unitario'], 2);
        }
        $base  = round($base, 2);
        $iva   = round($base * $ivaPct / 100, 2);
        $total = round($base + $iva, 2);
        return ['base' => $base, 'iva' => $iva, 'total' => $total];
    }

    /** @return array{plano:string,hash:string} el texto plano va en el enlace; en BD solo el hash */
    public static function generarToken(): array
    {
        $plano = bin2hex(random_bytes(32));
        return ['plano' => $plano, 'hash' => hash('sha256', $plano)];
    }

    /**
     * Comprueba un token contra los datos del presupuesto.
     * @return string 'ok' | 'invalido' | 'caducado' | 'usado'
     */
    public static function validarToken(string $plano, ?string $hashGuardado, ?string $expira, ?string $usadoEn, ?int $ahora = null): string
    {
        if ($hashGuardado === null || $hashGuardado === '' || !preg_match('/^[a-f0-9]{64}$/', $plano)) {
            return 'invalido';
        }
        if (!hash_equals($hashGuardado, hash('sha256', $plano))) {
            return 'invalido';
        }
        if ($usadoEn !== null && $usadoEn !== '') {
            return 'usado';
        }
        $ahora = $ahora ?? time();
        if ($expira !== null && strtotime($expira) < $ahora) {
            return 'caducado';
        }
        return 'ok';
    }

    /** Crea el presupuesto con sus líneas y recalcula los totales en servidor. */
    public function crear(int $reparacionId, array $lineas, ?int $usuarioId): int
    {
        $lineas = array_values(array_filter($lineas, function ($l) {
            return isset($l['concepto']) && trim((string) $l['concepto']) !== '';
        }));
        if ($lineas === []) {
            throw new \DomainException('El presupuesto necesita al menos una línea.');
        }
        $ivaPct = (float) \App\Models\Parametro::get('iva_pct');
        $tot = self::calcular($lineas, $ivaPct);
        $dias = (int) \App\Models\Parametro::get('presupuesto_validez_dias');

        $pdo = Database::conexion();
        $pdo->beginTransaction();
        try {
            $modelo = new Presupuesto();
            $id = $modelo->insertar([
                'reparacion_id' => $reparacionId,
                'numero'        => CodigoService::siguiente($pdo, 'presupuestos', 'numero', 'PRE'),
                'base'          => $tot['base'],
                'iva_pct'       => $ivaPct,
                'total'         => $tot['total'],
                'valido_hasta'  => date('Y-m-d', strtotime("+$dias days")),
                'registrado_por'=> $usuarioId,
            ]);
            foreach ($lineas as $l) {
                $modelo->insertarLinea($id, $l);
            }
            $pdo->commit();
            return $id;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            throw $e;
        }
    }

    /** Sustituye las líneas de un presupuesto en borrador y recalcula. Un presupuesto ya enviado es inmutable. */
    public function actualizar(array $presupuesto, array $lineas, ?int $usuarioId): void
    {
        if ($presupuesto['estado'] !== 'borrador') {
            throw new \DomainException('Solo se puede modificar un presupuesto en borrador. Si ya se envió, crea una nueva versión.');
        }
        $lineas = array_values(array_filter($lineas, function ($l) {
            return isset($l['concepto']) && trim((string) $l['concepto']) !== '';
        }));
        if ($lineas === []) {
            throw new \DomainException('El presupuesto necesita al menos una línea.');
        }
        $ivaPct = (float) \App\Models\Parametro::get('iva_pct');
        $tot = self::calcular($lineas, $ivaPct);
        $pdo = Database::conexion();
        $pdo->beginTransaction();
        try {
            $modelo = new Presupuesto();
            $modelo->borrarLineas((int) $presupuesto['id']);
            foreach ($lineas as $l) {
                $modelo->insertarLinea((int) $presupuesto['id'], $l);
            }
            $modelo->actualizar((int) $presupuesto['id'], ['base' => $tot['base'], 'iva_pct' => $ivaPct, 'total' => $tot['total'], 'registrado_por' => $usuarioId]);
            $pdo->commit();
            LogService::registrar('presupuesto.editado', $presupuesto['numero'] . ' modificado: total ' . $tot['total'] . ' €', $usuarioId);
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            throw $e;
        }
    }

    /** Crea un borrador nuevo con las mismas líneas que otro presupuesto (nueva versión tras un envío, rechazo o caducidad). */
    public function nuevaVersion(array $presupuesto, ?int $usuarioId): int
    {
        if ($presupuesto['estado'] === 'borrador') {
            throw new \DomainException('El presupuesto todavía está en borrador: edítalo directamente.');
        }
        $lineas = (new Presupuesto())->lineas((int) $presupuesto['id']);
        $id = $this->crear((int) $presupuesto['reparacion_id'], $lineas, $usuarioId);
        LogService::registrar('presupuesto.version', 'Nueva versión del ' . $presupuesto['numero'], $usuarioId);
        return $id;
    }

    /**
     * Marca el presupuesto como enviado, genera el token y encola el correo.
     * Devuelve el enlace público (token en claro) para mostrarlo una sola vez.
     */
    /** Estados de la reparación desde los que se puede enviar un presupuesto (PTE_APROB: reenvío de una nueva versión). */
    public const ESTADOS_ENVIO = ['PTE_PRESUP', 'PTE_APROB'];

    public static function reparacionPermiteEnvio(array $reparacion): bool
    {
        return in_array($reparacion['estado_codigo'] ?? '', self::ESTADOS_ENVIO, true);
    }

    public function enviar(array $presupuesto, array $reparacion, ?int $usuarioId): string
    {
        $modelo = new Presupuesto();
        $servicio = new ReparacionService();
        $pdo = Database::conexion();
        // Una sola transacción: marcar el presupuesto como enviado, encolar el correo y pasar la reparación a
        // Pendiente de aprobación. Si algo falla no queda nada a medias. Las dos filas se leen bloqueadas para
        // que dos envíos simultáneos no se pisen: el segundo espera y trabaja con los datos ya actualizados.
        $pdo->beginTransaction();
        try {
            $presupuesto = $modelo->bloquear((int) $presupuesto['id']);
            $reparacion = (new \App\Models\Reparacion())->bloquear((int) $reparacion['id']);
            if ($presupuesto === null || $reparacion === null) {
                throw new \DomainException('El presupuesto o la reparación ya no existen.');
            }
            if (!in_array($presupuesto['estado'], ['borrador', 'enviado'], true)) {
                throw new \DomainException('Solo se pueden enviar presupuestos en borrador.');
            }
            // Sin esta comprobación, un presupuesto enviado con la reparación en otro estado (p. ej. Diagnóstico)
            // quedaba aprobado por el cliente pero la reparación no podía pasar a "En reparación".
            if (!self::reparacionPermiteEnvio($reparacion)) {
                throw new \DomainException('Para enviar el presupuesto, la reparación tiene que estar en "Pendiente de presupuesto" (ahora está en "'
                    . ($reparacion['estado_nombre'] ?? $reparacion['estado_codigo'] ?? '?') . '").');
            }
            $token = self::generarToken();
            $expira = date('Y-m-d H:i:s', strtotime($presupuesto['valido_hasta'] . ' 23:59:59') + self::TOKEN_HORAS_EXTRA * 3600);
            $modelo->marcarEnviado((int) $presupuesto['id'], $token['hash'], $expira);
            $enlace = url('p/' . $token['plano']);

            if (!empty($reparacion['cliente_email'])) {
                $cuerpo = sprintf(
                    "Hola %s,\n\nTiene disponible el presupuesto %s de la reparación %s por importe de %s (IVA incluido).\n"
                  . "Puede aprobarlo o rechazarlo en el siguiente enlace, válido hasta el %s:\n%s\n\nGracias.",
                    $reparacion['cliente_nombre'], $presupuesto['numero'], $reparacion['codigo'],
                    euros($presupuesto['total']), fecha($presupuesto['valido_hasta'], false), $enlace
                );
                $modelo->encolarCorreo((int) $reparacion['id'], $reparacion['cliente_email'],
                    'Presupuesto ' . $presupuesto['numero'] . ' – ' . $reparacion['codigo'], $cuerpo);
            }
            $cambio = $servicio->aplicarCambioEstado((int) $reparacion['id'], 'PTE_APROB', 'administracion', $usuarioId, 'web',
                'Presupuesto ' . $presupuesto['numero'] . ' enviado', true);
            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            throw $e;
        }
        $servicio->despuesDeCambiarEstado($cambio, $usuarioId);
        LogService::registrar('presupuesto.enviado', 'Presupuesto ' . $presupuesto['numero'] . ' enviado', $usuarioId);
        return $enlace;
    }

    /**
     * Registra la respuesta (aprobado/rechazado) y mueve la reparación.
     * $medio: 'enlace' (cliente con token, rol sistema) | 'telefono' | 'presencial' (administración).
     */
    public function responder(array $presupuesto, bool $aprobado, string $medio, ?int $usuarioId, ?string $ip, ?string $observaciones = null): void
    {
        $modelo = new Presupuesto();
        $servicio = new ReparacionService();
        $pdo = Database::conexion();
        // Una sola transacción para la respuesta y el cambio de estado de la reparación. El presupuesto se lee
        // bloqueado: si llegan dos respuestas a la vez (doble clic, dos pestañas o cliente y administración), la
        // segunda espera a que termine la primera y después lo encuentra ya respondido, así que se rechaza.
        $pdo->beginTransaction();
        try {
            $presupuesto = $modelo->bloquear((int) $presupuesto['id']);
            if ($presupuesto === null || $presupuesto['estado'] !== 'enviado') {
                throw new \DomainException('El presupuesto no está pendiente de respuesta.');
            }
            // Si la reparación no está pendiente de aprobación no se guarda nada (el enlace sigue sin usar), en lugar
            // de quedar el presupuesto aprobado y la reparación sin moverse.
            $rep = (new \App\Models\Reparacion())->bloquear((int) $presupuesto['reparacion_id']);
            if ($rep === null || $rep['estado_codigo'] !== 'PTE_APROB') {
                throw new \DomainException('La reparación no está pendiente de aprobación.');
            }
            $modelo->registrarRespuesta((int) $presupuesto['id'], $aprobado ? 'aprobado' : 'rechazado', $medio, $ip, $usuarioId);
            $rol = $medio === 'enlace' ? 'sistema' : 'administracion';
            $texto = ($aprobado ? 'Presupuesto aprobado' : 'Presupuesto rechazado') . " ($medio)" . ($observaciones ? ': ' . $observaciones : '');
            $cambio = $servicio->aplicarCambioEstado((int) $presupuesto['reparacion_id'], $aprobado ? 'REPARACION' : 'LISTO', $rol, $usuarioId, $medio, $texto);
            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            throw $e;
        }
        $servicio->despuesDeCambiarEstado($cambio, $usuarioId);
        if ($medio === 'enlace') {
            $admins = array_map(function ($u) { return (int) $u['id']; }, (new \App\Models\Usuario())->porRol('administracion'));
            NotificacionService::avisar($admins, (int) $presupuesto['reparacion_id'], 'El cliente ha ' . ($aprobado ? 'aprobado' : 'rechazado') . ' el presupuesto ' . $presupuesto['numero']);
        }
        LogService::registrar('presupuesto.respuesta', 'Presupuesto ' . $presupuesto['numero'] . ' ' . ($aprobado ? 'aprobado' : 'rechazado') . " por $medio", $usuarioId, $ip);
    }
}
