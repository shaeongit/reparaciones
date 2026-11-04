<?php
/**
 * Parámetros configurables desde Administración → Configuración (R17).
 * clave => [valor por defecto, descripción, tipo]. seed.php crea los que falten sin pisar los existentes.
 */
declare(strict_types=1);

return [
    'empresa_nombre'           => ['Servicio Técnico Demo', 'Nombre de la empresa (documentos y correos)', 'texto'],
    'empresa_nif'              => ['B00000000', 'NIF de la empresa', 'texto'],
    'empresa_direccion'        => ['Calle Ejemplo 1, 28000 Madrid', 'Dirección postal', 'texto'],
    'empresa_telefono'         => ['900 000 000', 'Teléfono de contacto', 'texto'],
    'empresa_email'            => ['info@reparaciones.local', 'Email de contacto y remitente de los correos', 'email'],
    'iva_pct'                  => ['21', 'Porcentaje de IVA aplicado a los presupuestos', 'numero'],
    'presupuesto_validez_dias' => ['15', 'Días de validez de un presupuesto', 'numero'],
    'aviso_listo_dias'         => ['7', 'Días en "Listo para recoger" antes de generar un aviso', 'numero'],
    'abandono_dias'            => ['90', 'Días en "Listo para recoger" a partir de los cuales se propone el abandono', 'numero'],
    'imagen_max_kb'            => ['4096', 'Tamaño máximo de cada imagen (KB)', 'numero'],
    'retencion_imagenes_meses' => ['12', 'Meses tras el cierre a partir de los cuales se borran las imágenes (RGPD)', 'numero'],
    'backup_copias'            => ['7', 'Número de copias de seguridad que se conservan', 'numero'],
    'texto_consentimiento'     => ['El cliente autoriza la revisión y, en su caso, la reparación del equipo descrito. Las reparaciones tienen una garantía de 3 meses sobre la mano de obra. Los equipos no recogidos en 90 días desde el aviso se considerarán abandonados.', 'Condiciones impresas en la hoja de consentimiento', 'texto_largo'],
    'texto_rgpd'               => ['Sus datos serán tratados por la empresa con la única finalidad de gestionar la reparación, conforme al Reglamento (UE) 2016/679 y la LOPDGDD 3/2018. Puede ejercer sus derechos de acceso, rectificación y supresión dirigiéndose a la dirección de contacto.', 'Cláusula RGPD de la hoja de consentimiento', 'texto_largo'],
];
