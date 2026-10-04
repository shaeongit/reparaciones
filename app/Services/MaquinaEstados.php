<?php
declare(strict_types=1);

namespace App\Services;

/**
 * Máquina de estados pura (sin base de datos): decide si una transición es
 * válida para un rol. Se construye a partir de config/estados.php o de las
 * tablas estados/transiciones. Es la clase que cubren las pruebas unitarias.
 */
final class MaquinaEstados
{
    /** @var array<string,array<string,array<int,string>>> origen => destino => roles */
    private $transiciones = [];

    /**
     * @param array<int,array{0:string,1:string,2:array<int,string>}> $transiciones
     */
    public function __construct(array $transiciones)
    {
        foreach ($transiciones as [$origen, $destino, $roles]) {
            $this->transiciones[$origen][$destino] = $roles;
        }
    }

    public static function desdeConfiguracion(): self
    {
        $cfg = require BASE_PATH . '/config/estados.php';
        return new self($cfg['transiciones']);
    }

    public function puedeTransicionar(string $estadoActual, string $nuevoEstado, string $rol): bool
    {
        $roles = $this->transiciones[$estadoActual][$nuevoEstado] ?? null;
        return $roles !== null && in_array($rol, $roles, true);
    }

    /** @return array<int,string> códigos de estado alcanzables por ese rol desde el estado actual */
    public function destinosPara(string $estadoActual, string $rol): array
    {
        $destinos = [];
        foreach ($this->transiciones[$estadoActual] ?? [] as $destino => $roles) {
            if (in_array($rol, $roles, true)) {
                $destinos[] = $destino;
            }
        }
        return $destinos;
    }
}
