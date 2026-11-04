<?php
/**
 * R13F03: copia de seguridad de la base de datos (mysqldump) y de las imágenes, con rotación.
 * Cron: 1 vez al día. Requiere mysqldump y tar en el servidor.
 */
require __DIR__ . '/_comun.php';

use App\Core\Config;
use App\Models\Parametro;
use App\Services\LogService;

$dir = BASE_PATH . '/storage/backups';
if (!is_dir($dir)) { mkdir($dir, 0770, true); }
$sello = date('Ymd-His');

// 1) Base de datos (la contraseña va por fichero temporal, nunca en la línea de comandos)
$cnf = tempnam(sys_get_temp_dir(), 'my');
file_put_contents($cnf, sprintf("[client]\nhost=%s\nport=%s\nuser=%s\npassword=\"%s\"\n",
    Config::get('DB_HOST'), Config::get('DB_PORT', '3306'), Config::get('DB_USER'), Config::get('DB_PASS')));
$sql = "$dir/bd-$sello.sql.gz";
$cmd = sprintf('mysqldump --defaults-extra-file=%s --single-transaction --routines %s | gzip > %s',
    escapeshellarg($cnf), escapeshellarg((string) Config::get('DB_NAME')), escapeshellarg($sql));
exec($cmd, $salida, $codigo);
unlink($cnf);
if ($codigo !== 0 || !is_file($sql) || filesize($sql) < 100) {
    @unlink($sql);
    cron_log('ERROR en mysqldump (código ' . $codigo . ')');
    exit(1);
}

// 2) Imágenes
$tar = "$dir/imagenes-$sello.tar.gz";
exec(sprintf('tar -czf %s -C %s imagenes', escapeshellarg($tar), escapeshellarg(BASE_PATH . '/storage')), $salida, $codigo2);

// 3) Rotación: se conservan las N copias más recientes de cada tipo
$conservar = max(1, Parametro::entero('backup_copias'));
foreach (['bd-*.sql.gz', 'imagenes-*.tar.gz'] as $patron) {
    $ficheros = glob("$dir/$patron") ?: [];
    rsort($ficheros);
    foreach (array_slice($ficheros, $conservar) as $viejo) {
        unlink($viejo);
    }
}
LogService::registrar('cron.backup', basename($sql) . ' (' . round(filesize($sql) / 1024) . ' KB)');
cron_log('copia creada: ' . basename($sql) . ' y ' . basename($tar));
