<?php
/**
 * Roles y permisos de la aplicación. database/seed.php los vuelca a la BD.
 */
declare(strict_types=1);

return [
    'permisos' => [
        'clientes.ver'              => 'Consultar clientes',
        'clientes.editar'           => 'Crear y modificar clientes y equipos',
        'reparaciones.ver'          => 'Consultar reparaciones',
        'reparaciones.crear'        => 'Dar de alta reparaciones',
        'reparaciones.asignar'      => 'Asignar técnico',
        'reparaciones.estado'       => 'Cambiar el estado (según transiciones del rol)',
        'reparaciones.diagnostico'  => 'Registrar diagnóstico e intervenciones',
        'presupuestos.ver'          => 'Consultar presupuestos',
        'presupuestos.editar'       => 'Crear y modificar presupuestos en borrador',
        'presupuestos.enviar'       => 'Enviar presupuestos al cliente',
        'presupuestos.aprobar'      => 'Registrar aprobación manual',
        'usuarios.gestionar'        => 'Gestionar usuarios',
        'actividad.ver'             => 'Consultar el registro de actividad',
    ],
    'roles' => [
        'comercial' => [
            'clientes.ver', 'clientes.editar', 'reparaciones.ver', 'reparaciones.crear',
            'reparaciones.asignar', 'reparaciones.estado', 'presupuestos.ver',
        ],
        'tecnico' => [
            'clientes.ver', 'reparaciones.ver', 'reparaciones.estado',
            'reparaciones.diagnostico', 'presupuestos.ver', 'presupuestos.editar',
        ],
        'administracion' => '*', // todos los permisos
        'sistema'        => [],  // rol interno, no asignable a personas
    ],
];
