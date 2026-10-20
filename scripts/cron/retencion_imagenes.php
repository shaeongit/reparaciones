<?php
/** R10F03 (RGPD): borra las imágenes de reparaciones cerradas hace más del plazo configurado. Cron: semanal. */
require __DIR__ . '/_comun.php';

use App\Models\Imagen;
use App\Models\Parametro;
use App\Services\ImagenService;
use App\Services\LogService;

$meses = Parametro::entero('retencion_imagenes_meses');
$n = 0;
foreach ((new Imagen())->caducadas($meses) as $img) {
    ImagenService::eliminar($img);
    LogService::registrar('imagen.retencion', $img['codigo'] . ': ' . $img['fichero']);
    $n++;
}
cron_log("imágenes eliminadas por retención (> $meses meses): $n");
