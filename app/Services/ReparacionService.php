<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\Estado;
use App\Models\Presupuesto;
use App\Models\Reparacion;

/**
 * Lógica de negocio de las reparaciones: alta y cambios de estado.
 */
final class ReparacionService
{
    /** @var MaquinaEstados */
    private $maquina;
    /** @var Reparacion */
    private $reparaciones;
    /** @var Estado */
    private $estados;

    public function __construct(?MaquinaEstados $maquina = null)
    {
        $this->maquina      = $maquina ?? MaquinaEstados::desdeConfiguracion();
        $this->reparaciones = new Reparacion();
        $this->estados      = new Estado();
    }

    public function maquina(): MaquinaEstados
    {
        return $this->maquina;
    }

    /** Da de alta una reparación en estado RECIBIDO y registra el historial. */
    public function crear(array $datos, int $usuarioId): int
    {
        $pdo = Database::conexion();
        $pdo->beginTransaction();
        try {
            $datos['codigo']         = CodigoService::siguiente($pdo, 'reparaciones', 'codigo', 'REP');
            $datos['codigo_publico'] = CodigoService::codigoPublico();
            $datos['estado_id']      = $this->estados->idPorCodigo('RECIBIDO');
            $datos['creado_por']     = $usuarioId;
            $id = $this->reparaciones->insertar($datos);
            $this->reparaciones->registrarHistorial($id, null, $datos['estado_id'], $usuarioId, 'web', 'Alta de la reparación');
            $pdo->commit();
            LogService::registrar('reparacion.alta', 'Alta de la reparación ' . $datos['codigo'], $usuarioId);
            $creada = $this->reparaciones->buscar($id);
            if ($creada !== null) {
                NotificacionService::estadoCambiado($creada, $usuarioId);
            }
            return $id;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            throw $e;
        }
    }

    /**
     * Cambia el estado comprobando en SERVIDOR que la transición es válida para el rol.
     * @throws \DomainException si la transición no está permitida
     */
    public function cambiarEstado(int $reparacionId, string $nuevoCodigo, string $rol, ?int $usuarioId, string $medio = 'web', ?string $observaciones = null): void
    {
        $this->enTransaccion(function () use ($reparacionId, $nuevoCodigo, $rol, $usuarioId, $medio, $observaciones) {
            return $this->aplicarCambioEstado($reparacionId, $nuevoCodigo, $rol, $usuarioId, $medio, $observaciones);
        }, $usuarioId);
    }

    /** Cambia de estado solo si la transición existe; si no, no hace nada (p. ej. reenvío de presupuesto). */
    public function cambiarEstadoSiProcede(int $reparacionId, string $nuevoCodigo, string $rol, ?int $usuarioId, string $medio = 'web', ?string $observaciones = null): void
    {
        $this->enTransaccion(function () use ($reparacionId, $nuevoCodigo, $rol, $usuarioId, $medio, $observaciones) {
            return $this->aplicarCambioEstado($reparacionId, $nuevoCodigo, $rol, $usuarioId, $medio, $observaciones, true);
        }, $usuarioId);
    }

    /**
     * Comprueba y guarda un cambio de estado DENTRO de la transacción que ya tiene abierta quien llama
     * (bloquea la fila de la reparación). No registra el log ni genera notificaciones: devuelve lo necesario
     * para que quien llama lo haga con despuesDeCambiarEstado() una vez confirmada la transacción.
     * Con $siProcede = true, si la transición no existe no hace nada y devuelve null.
     * @return array{rep:array,anterior:string,nuevo:string,medio:string}|null
     * @throws \DomainException si la transición no está permitida
     */
    public function aplicarCambioEstado(int $reparacionId, string $nuevoCodigo, string $rol, ?int $usuarioId, string $medio = 'web', ?string $observaciones = null, bool $siProcede = false): ?array
    {
        $pdo = Database::conexion();
        if (!$pdo->inTransaction()) {
            throw new \LogicException('aplicarCambioEstado() debe llamarse dentro de una transacción.');
        }
        $rep = $this->reparaciones->bloquear($reparacionId);
        if ($rep === null) {
            throw new \DomainException('La reparación no existe.');
        }
        $actual = $rep['estado_codigo'];
        if (!$this->maquina->puedeTransicionar($actual, $nuevoCodigo, $rol)) {
            if ($siProcede) {
                return null;
            }
            throw new \DomainException("Transición no permitida: $actual → $nuevoCodigo para el rol $rol.");
        }
        // Bloqueo por presupuesto: el equipo solo entra en taller con presupuesto aprobado o en garantía
        if (!$this->puedeEntrarEnTaller($rep, $nuevoCodigo)) {
            throw new \DomainException('No se puede continuar sin un presupuesto aprobado (o sin garantía vigente).');
        }
        $nuevoId = $this->estados->idPorCodigo($nuevoCodigo);
        $extra = [];
        if ($nuevoCodigo === 'ENTREGADO') {
            $extra['fecha_entrega'] = date('Y-m-d H:i:s');
        }
        $this->reparaciones->actualizarEstado($reparacionId, $nuevoId, $extra);
        $this->reparaciones->registrarHistorial($reparacionId, (int) $rep['estado_id'], $nuevoId, $usuarioId, $medio, $observaciones);
        return ['rep' => $rep, 'anterior' => $actual, 'nuevo' => $nuevoCodigo, 'medio' => $medio];
    }

    /** Log y notificaciones de un cambio de estado, una vez confirmada la transacción. */
    public function despuesDeCambiarEstado(?array $cambio, ?int $usuarioId): void
    {
        if ($cambio === null) {
            return;
        }
        LogService::registrar('reparacion.estado', $cambio['rep']['codigo'] . ': ' . $cambio['anterior'] . ' → ' . $cambio['nuevo'] . ' (' . $cambio['medio'] . ')', $usuarioId);
        $actualizada = $this->reparaciones->buscar((int) $cambio['rep']['id']);
        if ($actualizada !== null) {
            NotificacionService::estadoCambiado($actualizada, $usuarioId);
        }
    }

    /** Ejecuta $operacion en una transacción y, si se confirma, registra el log y las notificaciones. */
    private function enTransaccion(callable $operacion, ?int $usuarioId): void
    {
        $pdo = Database::conexion();
        $pdo->beginTransaction();
        try {
            $cambio = $operacion();
            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            throw $e;
        }
        $this->despuesDeCambiarEstado($cambio, $usuarioId);
    }

    /** @return array<int,array{codigo:string,nombre:string}> */
    /**
     * Regla de negocio: pasar a En reparación o Pendiente de repuesto desde fuera del taller
     * exige garantía vigente o un presupuesto aprobado. Entre ambos estados se circula libremente.
     */
    public function puedeEntrarEnTaller(array $rep, string $nuevoCodigo): bool
    {
        if (!in_array($nuevoCodigo, ['REPARACION', 'PTE_REPUESTO'], true)) {
            return true;
        }
        if (in_array($rep['estado_codigo'], ['REPARACION', 'PTE_REPUESTO'], true)) {
            return true;
        }
        if ((int) $rep['garantia'] === 1) {
            return true;
        }
        return (new Presupuesto())->tieneAprobado((int) $rep['id']);
    }

    /** Destinos válidos para el rol; si se pasa la reparación, se aplican además las reglas de negocio. */
    public function destinosDisponibles(string $estadoActual, string $rol, ?array $rep = null): array
    {
        $nombres = $this->estados->mapaNombres();
        $out = [];
        foreach ($this->maquina->destinosPara($estadoActual, $rol) as $codigo) {
            if ($rep !== null && !$this->puedeEntrarEnTaller($rep, $codigo)) {
                continue;
            }
            $out[] = ['codigo' => $codigo, 'nombre' => $nombres[$codigo] ?? $codigo];
        }
        return $out;
    }
}
