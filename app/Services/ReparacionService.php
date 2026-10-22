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
        $rep = $this->reparaciones->buscar($reparacionId);
        if ($rep === null) {
            throw new \DomainException('La reparación no existe.');
        }
        $actual = $rep['estado_codigo'];
        if (!$this->maquina->puedeTransicionar($actual, $nuevoCodigo, $rol)) {
            throw new \DomainException("Transición no permitida: $actual → $nuevoCodigo para el rol $rol.");
        }
        // Bloqueo por presupuesto: el equipo solo entra en taller con presupuesto aprobado o en garantía
        if (!$this->puedeEntrarEnTaller($rep, $nuevoCodigo)) {
            throw new \DomainException('No se puede continuar sin un presupuesto aprobado (o sin garantía vigente).');
        }
        $pdo = Database::conexion();
        $pdo->beginTransaction();
        try {
            $nuevoId = $this->estados->idPorCodigo($nuevoCodigo);
            $extra = [];
            if ($nuevoCodigo === 'ENTREGADO') {
                $extra['fecha_entrega'] = date('Y-m-d H:i:s');
            }
            $this->reparaciones->actualizarEstado($reparacionId, $nuevoId, $extra);
            $this->reparaciones->registrarHistorial($reparacionId, (int) $rep['estado_id'], $nuevoId, $usuarioId, $medio, $observaciones);
            $pdo->commit();
            LogService::registrar('reparacion.estado', $rep['codigo'] . ": $actual → $nuevoCodigo ($medio)", $usuarioId);
            $actualizada = $this->reparaciones->buscar($reparacionId);
            if ($actualizada !== null) {
                NotificacionService::estadoCambiado($actualizada, $usuarioId);
            }
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            throw $e;
        }
    }

    /** Cambia de estado solo si la transición existe; si no, no hace nada (p. ej. reenvío de presupuesto). */
    public function cambiarEstadoSiProcede(int $reparacionId, string $nuevoCodigo, string $rol, ?int $usuarioId, string $medio = 'web', ?string $observaciones = null): void
    {
        $rep = $this->reparaciones->buscar($reparacionId);
        if ($rep !== null && $this->maquina->puedeTransicionar($rep['estado_codigo'], $nuevoCodigo, $rol)) {
            $this->cambiarEstado($reparacionId, $nuevoCodigo, $rol, $usuarioId, $medio, $observaciones);
        }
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
