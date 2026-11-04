<?php
declare(strict_types=1);

namespace App\Models;

/** Parámetros de funcionamiento (tabla parametros) con caché por petición y valores por defecto. */
final class Parametro extends Modelo
{
    /** @var array<string,string>|null */
    private static $cache = null;

    /** @return array<string,string> clave => valor */
    public function todos(): array
    {
        if (self::$cache === null) {
            self::$cache = [];
            foreach ($this->db->query('SELECT clave, valor FROM parametros') as $f) {
                self::$cache[$f['clave']] = $f['valor'];
            }
        }
        return self::$cache;
    }

    /** Valor del parámetro, o el valor por defecto de config/parametros.php si no existe. */
    public static function get(string $clave, ?string $porDefecto = null): string
    {
        $valores = (new self())->todos();
        if (isset($valores[$clave])) {
            return $valores[$clave];
        }
        $cfg = require BASE_PATH . '/config/parametros.php';
        return $porDefecto ?? ($cfg[$clave][0] ?? '');
    }

    public static function entero(string $clave): int
    {
        return (int) self::get($clave);
    }

    public function guardar(string $clave, string $valor): void
    {
        $this->db->prepare('INSERT INTO parametros (clave, valor) VALUES (?, ?) ON DUPLICATE KEY UPDATE valor = VALUES(valor)')
            ->execute([$clave, $valor]);
        self::$cache = null;
    }

    /** Definición de los parámetros editables, con el valor actual. */
    public function definicion(): array
    {
        $cfg = require BASE_PATH . '/config/parametros.php';
        $out = [];
        foreach ($cfg as $clave => [$def, $desc, $tipo]) {
            $out[$clave] = ['valor' => self::get($clave), 'descripcion' => $desc, 'tipo' => $tipo, 'por_defecto' => $def];
        }
        return $out;
    }
}
