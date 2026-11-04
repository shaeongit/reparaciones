<?php
/**
 * R13F02: reparaciones que llevan demasiado tiempo en "Listo para recoger".
 * Genera un aviso interno a administración (y propone el abandono pasado el plazo). Cron: 1 vez al día.
 */
require __DIR__ . '/_comun.php';

use App\Core\Database;
use App\Models\Aviso;
use App\Models\Parametro;
use App\Models\Usuario;
use App\Services\LogService;

$diasAviso    = Parametro::entero('aviso_listo_dias');
$diasAbandono = Parametro::entero('abandono_dias');
$admins = array_map(function ($u) { return (int) $u['id']; }, (new Usuario())->porRol('administracion'));
$avisos = new Aviso();

$st = Database::conexion()->prepare("SELECT r.id, r.codigo, DATEDIFF(NOW(), h.fecha) AS dias
    FROM reparaciones r JOIN estados s ON s.id = r.estado_id
    JOIN historial_estados h ON h.reparacion_id = r.id AND h.estado_nuevo_id = r.estado_id
    WHERE s.codigo = 'LISTO' AND h.id = (SELECT MAX(id) FROM historial_estados WHERE reparacion_id = r.id)
      AND h.fecha < DATE_SUB(NOW(), INTERVAL ? DAY)");
$st->execute([$diasAviso]);
$n = 0;
foreach ($st->fetchAll() as $r) {
    $msg = (int) $r['dias'] >= $diasAbandono
        ? "{$r['codigo']} lleva {$r['dias']} días sin recoger: se puede marcar como abandonada"
        : "{$r['codigo']} lleva {$r['dias']} días lista para recoger sin entregar";
    foreach ($admins as $uid) {
        if (!$avisos->existeHoy($uid, (int) $r['id'], $msg)) {
            $avisos->crear($uid, (int) $r['id'], $msg);
            $n++;
        }
    }
}
LogService::registrar('cron.avisos', "$n avisos generados");
cron_log("avisos generados: $n");
