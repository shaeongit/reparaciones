<?php
/**
 * Tabla de rutas de la aplicación. $router está definido en App::ejecutar().
 * @var \App\Core\Router $router
 */
declare(strict_types=1);

// Acceso
$router->get('/login', 'AuthController', 'formulario');
$router->post('/login', 'AuthController', 'entrar');
$router->post('/logout', 'AuthController', 'salir');

// Panel
$router->get('/', 'DashboardController', 'index');

// Clientes
$router->get('/clientes', 'ClienteController', 'index');
$router->get('/clientes/nuevo', 'ClienteController', 'crear');
$router->post('/clientes', 'ClienteController', 'guardar');
$router->get('/clientes/{id}', 'ClienteController', 'ver');
$router->get('/clientes/{id}/editar', 'ClienteController', 'editar');
$router->post('/clientes/{id}', 'ClienteController', 'actualizar');

// Equipos
$router->get('/clientes/{id}/equipos/nuevo', 'EquipoController', 'crear');
$router->post('/clientes/{id}/equipos', 'EquipoController', 'guardar');
$router->get('/equipos/{id}', 'EquipoController', 'ver');
$router->get('/equipos/{id}/editar', 'EquipoController', 'editar');
$router->post('/equipos/{id}', 'EquipoController', 'actualizar');

// Reparaciones
$router->get('/reparaciones', 'ReparacionController', 'index');
$router->get('/equipos/{id}/reparaciones/nueva', 'ReparacionController', 'crear');
$router->post('/equipos/{id}/reparaciones', 'ReparacionController', 'guardar');
$router->get('/reparaciones/{id}', 'ReparacionController', 'ver');
$router->post('/reparaciones/{id}/estado', 'ReparacionController', 'cambiarEstado');
$router->post('/reparaciones/{id}/tecnico', 'ReparacionController', 'asignarTecnico');
$router->post('/reparaciones/{id}/diagnostico', 'ReparacionController', 'guardarDiagnostico');
$router->post('/reparaciones/{id}/intervenciones', 'IntervencionController', 'guardar');
$router->get('/intervenciones/{id}/editar', 'IntervencionController', 'editar');
$router->post('/intervenciones/{id}', 'IntervencionController', 'actualizar');
$router->post('/intervenciones/{id}/borrar', 'IntervencionController', 'borrar');

// Presupuestos
$router->get('/reparaciones/{id}/presupuestos/nuevo', 'PresupuestoController', 'crear');
$router->post('/reparaciones/{id}/presupuestos', 'PresupuestoController', 'guardar');
$router->get('/presupuestos/{id}', 'PresupuestoController', 'ver');
$router->get('/presupuestos/{id}/editar', 'PresupuestoController', 'editar');
$router->post('/presupuestos/{id}/actualizar', 'PresupuestoController', 'actualizar');
$router->post('/presupuestos/{id}/nueva-version', 'PresupuestoController', 'nuevaVersion');
$router->post('/presupuestos/{id}/enviar', 'PresupuestoController', 'enviar');
$router->post('/presupuestos/{id}/respuesta-manual', 'PresupuestoController', 'respuestaManual');

// Aprobación pública por enlace con token (sin sesión)
$router->get('/p/{token}', 'PublicoController', 'presupuesto');
$router->post('/p/{token}', 'PublicoController', 'responder');

// Administración
$router->get('/usuarios', 'UsuarioController', 'index');
$router->get('/usuarios/nuevo', 'UsuarioController', 'crear');
$router->post('/usuarios', 'UsuarioController', 'guardar');
$router->get('/usuarios/{id}/editar', 'UsuarioController', 'editar');
$router->post('/usuarios/{id}', 'UsuarioController', 'actualizar');
$router->post('/usuarios/{id}/desbloquear', 'UsuarioController', 'desbloquear');
$router->get('/actividad', 'ActividadController', 'index');

$router->post('/reparaciones/{id}/garantia', 'ReparacionController', 'cambiarGarantia');

// Documentos PDF, etiqueta QR y acceso por QR (R08, R09)
$router->get('/reparaciones/{id}/pdf/consentimiento', 'DocumentoController', 'consentimiento');
$router->get('/reparaciones/{id}/pdf/justificante', 'DocumentoController', 'justificante');
$router->get('/reparaciones/{id}/etiqueta', 'DocumentoController', 'etiqueta');
$router->get('/presupuestos/{id}/pdf', 'DocumentoController', 'presupuesto');
$router->get('/r/{codigo}', 'DocumentoController', 'porCodigoPublico');

// Imágenes (R10)
$router->post('/reparaciones/{id}/imagenes', 'ImagenController', 'subir');
$router->get('/imagenes/{id}', 'ImagenController', 'ver');
$router->post('/imagenes/{id}/borrar', 'ImagenController', 'borrar');

// Avisos internos (R12)
$router->get('/avisos', 'AvisoController', 'index');
$router->get('/avisos/json', 'AvisoController', 'json');
$router->post('/avisos/{id}/leer', 'AvisoController', 'leer');
$router->post('/avisos/{id}/noleido', 'AvisoController', 'noLeido');

// Notificaciones por correo (R11)
$router->get('/notificaciones', 'NotificacionController', 'index');
$router->post('/notificaciones/reglas', 'NotificacionController', 'crearRegla');
$router->post('/notificaciones/reglas/{id}/alternar', 'NotificacionController', 'alternarRegla');
$router->post('/notificaciones/reglas/{id}/borrar', 'NotificacionController', 'borrarRegla');
$router->get('/notificaciones/plantillas/{id}', 'NotificacionController', 'editarPlantilla');
$router->post('/notificaciones/plantillas/{id}', 'NotificacionController', 'guardarPlantilla');

// Informes (R15) y configuración (R17)
$router->get('/informes', 'InformeController', 'index');
$router->get('/informes/csv/{tabla}', 'InformeController', 'csv');
$router->get('/configuracion', 'ConfiguracionController', 'index');
$router->post('/configuracion', 'ConfiguracionController', 'guardar');
