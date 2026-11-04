<?php
/**
 * Plantillas de correo y reglas de notificación iniciales (R11). Variables disponibles:
 * {cliente} {codigo} {equipo} {estado} {empresa} {telefono_empresa} {tecnico} {enlace}
 */
declare(strict_types=1);

return [
    'plantillas' => [
        'recibido' => ['Equipo recibido', 'Hemos recibido su equipo ({codigo})',
            "Hola {cliente},\n\nHemos registrado la entrada de su {equipo} con el número de reparación {codigo}.\nLe informaremos de cualquier novedad.\n\n{empresa} · {telefono_empresa}"],
        'listo' => ['Listo para recoger', 'Su equipo {codigo} está listo para recoger',
            "Hola {cliente},\n\nSu {equipo} ({codigo}) ya está listo. Puede pasar a recogerlo en nuestro horario habitual.\n\n{empresa} · {telefono_empresa}"],
        'entregado' => ['Equipo entregado', 'Reparación {codigo} entregada',
            "Hola {cliente},\n\nLe confirmamos la entrega de su {equipo} ({codigo}). Gracias por confiar en nosotros.\n\n{empresa}"],
        'tecnico_asignado' => ['Aviso interno al técnico', 'Nueva reparación asignada: {codigo}',
            "Se te ha asignado la reparación {codigo} ({equipo}).\nEstado actual: {estado}."],
    ],
    // estado disparador => [[destinatario, plantilla], ...]
    'reglas' => [
        'RECIBIDO'  => [['cliente', 'recibido']],
        'LISTO'     => [['cliente', 'listo']],
        'ENTREGADO' => [['cliente', 'entregado']],
    ],
];
