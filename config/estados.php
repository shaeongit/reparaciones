<?php
/**
 * Definición de la máquina de estados de una reparación.
 * Es la ÚNICA fuente de verdad: database/seed.php la vuelca a las tablas
 * estados y transiciones, y las pruebas unitarias la usan directamente.
 */
declare(strict_types=1);

return [
    'estados' => [
        // codigo => [nombre, orden, es_final]
        'RECIBIDO'     => ['Recibido', 1, false],
        'DIAGNOSTICO'  => ['En diagnóstico', 2, false],
        'PTE_PRESUP'   => ['Pendiente de presupuesto', 3, false],
        'PTE_APROB'    => ['Pendiente de aprobación', 4, false],
        'PTE_REPUESTO' => ['Pendiente de repuesto', 5, false],
        'REPARACION'   => ['En reparación', 6, false],
        'LISTO'        => ['Listo para recoger', 7, false],
        'ENTREGADO'    => ['Entregado', 8, false],
        'ABANDONADO'   => ['Abandonado', 9, false],
        'CERRADO'      => ['Cerrado', 10, true],
    ],
    // [origen, destino, roles que pueden hacerla]
    // 'sistema' es el rol interno usado por el enlace de aprobación y el cron.
    'transiciones' => [
        ['RECIBIDO',     'DIAGNOSTICO',  ['tecnico', 'administracion']],
        ['DIAGNOSTICO',  'PTE_PRESUP',   ['tecnico', 'administracion']],
        ['DIAGNOSTICO',  'REPARACION',   ['tecnico', 'administracion']], // garantía / sin coste
        ['PTE_PRESUP',   'PTE_APROB',    ['administracion']],            // enviar presupuesto
        ['PTE_APROB',    'REPARACION',   ['sistema', 'administracion']], // aprobado
        ['PTE_APROB',    'PTE_REPUESTO', ['sistema', 'administracion']], // aprobado, falta pieza
        ['PTE_APROB',    'LISTO',        ['sistema', 'administracion']], // rechazado o caducado
        ['PTE_REPUESTO', 'REPARACION',   ['tecnico', 'administracion']],
        ['REPARACION',   'PTE_REPUESTO', ['tecnico', 'administracion']],
        ['REPARACION',   'LISTO',        ['tecnico', 'administracion']],
        ['LISTO',        'ENTREGADO',    ['comercial', 'administracion']],
        ['LISTO',        'ABANDONADO',   ['administracion']],
        ['ENTREGADO',    'CERRADO',      ['administracion']],
        ['ABANDONADO',   'CERRADO',      ['administracion']],
    ],
];
