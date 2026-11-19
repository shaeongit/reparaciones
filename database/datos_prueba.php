<?php
/**
 * Carga datos ficticios para desarrollo y demostración (R16F04).
 * Requiere haber ejecutado antes schema.sql y seed.php.
 * Uso: php database/datos_prueba.php
 */
declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/app/Core/autoload.php';

use App\Core\Database;
use App\Models\Cliente;
use App\Models\Equipo;
use App\Models\Usuario;
use App\Services\PresupuestoService;
use App\Services\ReparacionService;

$pdo = Database::conexion();
$usuarios = new Usuario();
$roles = [];
foreach ($pdo->query('SELECT id, nombre FROM roles') as $r) {
    $roles[$r['nombre']] = (int) $r['id'];
}

// Usuarios de cada rol (contraseña: "demo1234")
$hash = password_hash('demo1234', PASSWORD_DEFAULT);
$personas = [
    ['comercial',      'Laura Comercial', 'comercial@reparaciones.local'],
    ['tecnico',        'Marcos Técnico',  'tecnico@reparaciones.local'],
    ['tecnico',        'Elena Técnica',   'tecnico2@reparaciones.local'],
    ['administracion', 'Sofía Admin',     'sofia@reparaciones.local'],
];
$ids = [];
foreach ($personas as [$rol, $nombre, $email]) {
    $u = $usuarios->buscarPorEmail($email);
    $ids[$email] = $u ? (int) $u['id'] : $usuarios->insertar(['rol_id' => $roles[$rol], 'nombre' => $nombre, 'email' => $email, 'password_hash' => $hash]);
}
$comercial = $ids['comercial@reparaciones.local'];
$tecnico   = $ids['tecnico@reparaciones.local'];
$tecnico2  = $ids['tecnico2@reparaciones.local'];
$admin     = $ids['sofia@reparaciones.local'];

$clientes = new Cliente();
$equipos  = new Equipo();
$servicio = new ReparacionService();

$datosClientes = [
    ['Ana García López',        '600111222', 'ana.garcia@example.com',   '12345678A', 'Calle Mayor 1, Madrid'],
    ['Talleres Pérez SL',       '911222333', 'info@talleresperez.example','B12345678', 'Pol. Ind. Sur, nave 4'],
    ['Luis Martín Ruiz',        '655444333', null,                       '87654321B', null],
    ['Colegio San Isidro',      '913334455', 'secretaria@sanisidro.example', 'Q2800001C', 'Av. de la Paz 20'],
    ['Marta Sánchez Ortega',    '622555666', 'marta.so@example.com',     null, null],
];
$equiposPorCliente = [
    [['Portátil', 'Lenovo', 'ThinkPad T480', 'PF1A2B3C'], ['Impresora', 'HP', 'LaserJet M404', 'CNB4D5E6']],
    [['Sobremesa', 'Dell', 'OptiPlex 7090', 'DL7090XYZ'], ['Monitor', 'LG', '27UL500', 'LG27001']],
    [['Portátil', 'ASUS', 'VivoBook 15', 'AS15ABC']],
    [['Sobremesa', 'HP', 'ProDesk 400', 'HP400001'], ['Sobremesa', 'HP', 'ProDesk 400', 'HP400002'], ['Portátil', 'Acer', 'Aspire 5', 'AC5XYZ']],
    [['Portátil', 'Apple', 'MacBook Air 2020', 'C02ABCDE']],
];
$problemas = [
    'No enciende. El led de carga parpadea en naranja.',
    'Se apaga sola a los pocos minutos de encenderla; hace mucho ruido el ventilador.',
    'Atasca el papel continuamente y deja manchas en las hojas.',
    'Windows no arranca, aparece pantalla azul con error de disco.',
    'La pantalla tiene líneas verticales y parpadea.',
    'Muy lento, sospecha de virus. Pide copia de seguridad de las fotos.',
    'El teclado no responde en varias teclas tras derramar café.',
    'No detecta la red wifi; el cable funciona bien.',
    'Sin imagen, el monitor muestra "No signal" con el equipo encendido.',
    'Batería agotada en 20 minutos; solicita presupuesto de cambio.',
];

$creadas = [];
$n = 0;
foreach ($datosClientes as $i => [$nombre, $tel, $email, $nif, $dir]) {
    $cid = $clientes->insertar(['nombre' => $nombre, 'telefono' => $tel, 'email' => $email, 'nif' => $nif, 'direccion' => $dir, 'origen' => 'manual']);
    foreach ($equiposPorCliente[$i] as [$tipo, $marca, $modelo, $serie]) {
        $eid = $equipos->insertar(['cliente_id' => $cid, 'tipo' => $tipo, 'marca' => $marca, 'modelo' => $modelo, 'num_serie' => $serie]);
        $rid = $servicio->crear([
            'equipo_id'  => $eid,
            'problema'   => $problemas[$n % count($problemas)],
            'accesorios' => $n % 2 ? 'Cargador' : null,
            'garantia'   => $n === 4 ? 1 : 0,   // la 4 entra en taller por garantía; la 3 queda en Pendiente de aprobación
            'tecnico_id' => $n % 3 === 2 ? $tecnico2 : $tecnico,
        ], $comercial);
        $creadas[] = [$rid, $n];
        $n++;
    }
}

// Llevar cada reparación a un punto distinto del flujo para poblar todos los estados
$presupuestos = new PresupuestoService();
$pdo->exec("UPDATE reparaciones SET fecha_entrada = DATE_SUB(NOW(), INTERVAL FLOOR(1 + RAND() * 30) DAY)");
foreach ($creadas as [$rid, $k]) {
    $rep = (new \App\Models\Reparacion())->buscar($rid);
    $rol = (int) $rep['tecnico_id'] === $tecnico2 ? 'tecnico' : 'tecnico';
    $uid = (int) $rep['tecnico_id'];
    $paso = $k % 10;
    if ($paso === 0) { continue; }                                                     // RECIBIDO
    $servicio->cambiarEstado($rid, 'DIAGNOSTICO', $rol, $uid, 'web', 'Inicio del diagnóstico');
    if ($paso === 1) { continue; }                                                     // DIAGNOSTICO
    if ($rep['garantia']) {
        $servicio->cambiarEstado($rid, 'REPARACION', $rol, $uid, 'web', 'En garantía');
    } else {
        $servicio->cambiarEstado($rid, 'PTE_PRESUP', $rol, $uid, 'web', 'Requiere presupuesto');
        if ($paso === 2) { continue; }                                                 // PTE_PRESUP
        $pid = $presupuestos->crear($rid, [
            ['tipo' => 'pieza', 'concepto' => 'Repuesto original', 'cantidad' => 1, 'precio_unitario' => 45 + $k * 10],
            ['tipo' => 'mano_obra', 'concepto' => 'Mano de obra (1 h)', 'cantidad' => 1, 'precio_unitario' => 35],
        ], $admin);
        $p = (new \App\Models\Presupuesto())->buscar($pid);
        $presupuestos->enviar($p, (new \App\Models\Reparacion())->buscar($rid), $admin);   // estado actual: PTE_PRESUP
        if ($paso === 3) { continue; }                                                 // PTE_APROB
        $p = (new \App\Models\Presupuesto())->buscar($pid);
        $presupuestos->responder($p, $paso !== 9, $paso % 2 ? 'telefono' : 'presencial', $admin, '127.0.0.1', 'Registrado en datos de prueba');
        if ($paso === 9) { continue; }                                                 // LISTO (rechazado)
    }
    (new \App\Models\Intervencion())->insertar(['reparacion_id' => $rid, 'tecnico_id' => $uid,
        'inicio' => date('Y-m-d 10:00:00'), 'fin' => date('Y-m-d 10:45:00'), 'descripcion' => 'Sustitución del componente y pruebas']);
    if ($paso === 4) { continue; }                                                     // REPARACION
    if ($paso === 5) { $servicio->cambiarEstado($rid, 'PTE_REPUESTO', $rol, $uid, 'web', 'A la espera de pieza'); continue; }
    $servicio->cambiarEstado($rid, 'LISTO', $rol, $uid, 'web', 'Reparación finalizada');
    if ($paso === 6) { continue; }                                                     // LISTO
    if ($paso === 7) { $servicio->cambiarEstado($rid, 'ENTREGADO', 'comercial', $comercial, 'web', 'Entregado al cliente'); continue; }
    $servicio->cambiarEstado($rid, 'ENTREGADO', 'comercial', $comercial, 'web', 'Entregado al cliente');
    $servicio->cambiarEstado($rid, 'CERRADO', 'administracion', $admin, 'web', 'Cierre');
}
// Una reparación más, en garantía, que el cliente no recoge: Abandonado (así hay reparaciones en los 10 estados)
$primera = (new \App\Models\Reparacion())->buscar($creadas[0][0]);
$rid = $servicio->crear(['equipo_id' => (int) $primera['equipo_id'], 'problema' => 'Revisión tras reparación anterior',
    'accesorios' => null, 'garantia' => 1, 'tecnico_id' => $tecnico], $comercial);
$servicio->cambiarEstado($rid, 'DIAGNOSTICO', 'tecnico', $tecnico, 'web', 'Inicio del diagnóstico');
$servicio->cambiarEstado($rid, 'REPARACION', 'tecnico', $tecnico, 'web', 'En garantía');
$servicio->cambiarEstado($rid, 'LISTO', 'tecnico', $tecnico, 'web', 'Reparación finalizada');
$servicio->cambiarEstado($rid, 'ABANDONADO', 'administracion', $admin, 'web', 'El cliente no ha recogido el equipo');
$n++;

echo "Datos de prueba cargados: " . count($datosClientes) . " clientes, " . ($n - 1) . " equipos y $n reparaciones (una en cada estado).\n";
echo "Usuarios (contraseña demo1234): " . implode(', ', array_keys($ids)) . "\n";
