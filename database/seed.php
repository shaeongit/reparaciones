<?php
/**
 * Carga los datos maestros: roles, permisos, estados, transiciones y el
 * usuario administrador inicial.
 * Uso: php database/seed.php [email_admin] [password_admin]
 */
declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/app/Core/autoload.php';

use App\Core\Database;

$pdo = Database::conexion();
$permisosCfg = require BASE_PATH . '/config/permisos.php';
$estadosCfg  = require BASE_PATH . '/config/estados.php';

$pdo->beginTransaction();

// Roles
$roles = [];
foreach (array_keys($permisosCfg['roles']) as $nombre) {
    $pdo->prepare('INSERT IGNORE INTO roles (nombre) VALUES (?)')->execute([$nombre]);
    $roles[$nombre] = (int) $pdo->query("SELECT id FROM roles WHERE nombre = " . $pdo->quote($nombre))->fetchColumn();
}

// Permisos
$permisos = [];
foreach ($permisosCfg['permisos'] as $clave => $desc) {
    $pdo->prepare('INSERT INTO permisos (clave, descripcion) VALUES (?, ?) ON DUPLICATE KEY UPDATE descripcion = VALUES(descripcion)')->execute([$clave, $desc]);
    $permisos[$clave] = (int) $pdo->query("SELECT id FROM permisos WHERE clave = " . $pdo->quote($clave))->fetchColumn();
}
$pdo->exec('DELETE FROM rol_permiso');
$insRP = $pdo->prepare('INSERT INTO rol_permiso (rol_id, permiso_id) VALUES (?, ?)');
foreach ($permisosCfg['roles'] as $rol => $lista) {
    $claves = $lista === '*' ? array_keys($permisos) : $lista;
    foreach ($claves as $clave) {
        $insRP->execute([$roles[$rol], $permisos[$clave]]);
    }
}

// Estados
$estados = [];
foreach ($estadosCfg['estados'] as $codigo => [$nombre, $orden, $final]) {
    $pdo->prepare('INSERT INTO estados (codigo, nombre, orden, es_final) VALUES (?, ?, ?, ?)
                   ON DUPLICATE KEY UPDATE nombre = VALUES(nombre), orden = VALUES(orden), es_final = VALUES(es_final)')
        ->execute([$codigo, $nombre, $orden, $final ? 1 : 0]);
    $estados[$codigo] = (int) $pdo->query("SELECT id FROM estados WHERE codigo = " . $pdo->quote($codigo))->fetchColumn();
}

// Transiciones
$pdo->exec('DELETE FROM transiciones');
$insT = $pdo->prepare('INSERT INTO transiciones (estado_origen_id, estado_destino_id, rol_id) VALUES (?, ?, ?)');
foreach ($estadosCfg['transiciones'] as [$origen, $destino, $rolesT]) {
    foreach ($rolesT as $rol) {
        $insT->execute([$estados[$origen], $estados[$destino], $roles[$rol]]);
    }
}

// Parámetros (solo se crean los que no existen: no pisa los valores configurados)
$parametrosCfg = require BASE_PATH . '/config/parametros.php';
$insP = $pdo->prepare('INSERT IGNORE INTO parametros (clave, valor, descripcion) VALUES (?, ?, ?)');
foreach ($parametrosCfg as $clave => [$valor, $desc]) {
    $insP->execute([$clave, $valor, $desc]);
}

// Plantillas de correo y reglas de notificación iniciales (solo si no hay ninguna)
$plantillasCfg = require BASE_PATH . '/config/plantillas.php';
if ((int) $pdo->query('SELECT COUNT(*) FROM plantillas_correo')->fetchColumn() === 0) {
    $plantillas = [];
    foreach ($plantillasCfg['plantillas'] as $clave => [$nombre, $asunto, $cuerpo]) {
        $pdo->prepare('INSERT INTO plantillas_correo (nombre, asunto, cuerpo) VALUES (?, ?, ?)')->execute([$nombre, $asunto, $cuerpo]);
        $plantillas[$clave] = (int) $pdo->lastInsertId();
    }
    foreach ($plantillasCfg['reglas'] as $codigo => $lista) {
        foreach ($lista as [$dest, $plantilla]) {
            $pdo->prepare('INSERT INTO reglas_notificacion (estado_id, plantilla_id, destinatario) VALUES (?, ?, ?)')
                ->execute([$estados[$codigo], $plantillas[$plantilla], $dest]);
        }
    }
}

// Usuario administrador inicial
$email = $argv[1] ?? 'admin@reparaciones.local';
$pass  = $argv[2] ?? 'admin1234';
$existe = $pdo->prepare('SELECT COUNT(*) FROM usuarios WHERE email = ?');
$existe->execute([$email]);
if ((int) $existe->fetchColumn() === 0) {
    $pdo->prepare('INSERT INTO usuarios (rol_id, nombre, email, password_hash) VALUES (?, ?, ?, ?)')
        ->execute([$roles['administracion'], 'Administrador', $email, password_hash($pass, PASSWORD_DEFAULT)]);
    echo "Usuario administrador creado: $email / $pass (cámbiala en el primer acceso)\n";
} else {
    echo "El usuario $email ya existía; no se ha modificado.\n";
}

$pdo->commit();
echo "Datos maestros cargados: " . count($roles) . " roles, " . count($permisos) . " permisos, "
   . count($estados) . " estados, " . count($estadosCfg['transiciones']) . " transiciones.\n";
