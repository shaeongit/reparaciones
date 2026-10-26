<?php /** @var array|null $usuarioActual @var array $flash @var string $contenido */ ?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
<meta name="csrf" content="<?= e(\App\Core\Csrf::token()) ?>">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($titulo ?? 'Gestión de reparaciones') ?></title>
  <link rel="stylesheet" href="<?= url('assets/vendor/bootstrap.min.css') ?>">
  <link rel="stylesheet" href="<?= url('assets/css/app.css') ?>">
</head>
<body class="bg-light">
<nav class="navbar navbar-expand-lg navbar-dark bg-primary mb-4">
  <div class="container-fluid">
    <a class="navbar-brand" href="<?= url('/') ?>">🔧 Reparaciones</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav"><span class="navbar-toggler-icon"></span></button>
    <div class="collapse navbar-collapse" id="nav">
      <ul class="navbar-nav me-auto">
        <?php if (\App\Core\Auth::tiene('reparaciones.ver')): ?><li class="nav-item"><a class="nav-link" href="<?= url('reparaciones') ?>">Reparaciones</a></li><?php endif; ?>
        <?php if (\App\Core\Auth::tiene('clientes.ver')): ?><li class="nav-item"><a class="nav-link" href="<?= url('clientes') ?>">Clientes</a></li><?php endif; ?>
        <?php if (\App\Core\Auth::tiene('informes.ver')): ?><li class="nav-item"><a class="nav-link" href="<?= url('informes') ?>">Informes</a></li><?php endif; ?>
        <?php if (\App\Core\Auth::tiene('usuarios.gestionar')): ?>
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">Administración</a>
          <ul class="dropdown-menu">
            <li><a class="dropdown-item" href="<?= url('usuarios') ?>">Usuarios</a></li>
            <li><a class="dropdown-item" href="<?= url('notificaciones') ?>">Notificaciones</a></li>
            <li><a class="dropdown-item" href="<?= url('configuracion') ?>">Configuración</a></li>
            <li><a class="dropdown-item" href="<?= url('actividad') ?>">Registro de actividad</a></li>
          </ul>
        </li>
        <?php endif; ?>
      </ul>
      <?php if ($usuarioActual): ?>
      <div class="dropdown me-3" id="campana" data-url="<?= url('avisos/json') ?>" data-url-leer="<?= url('avisos/todos/leer') ?>">
        <a class="btn btn-outline-light btn-sm position-relative" href="<?= url('avisos') ?>" data-bs-toggle="dropdown" title="Avisos">&#128276;
          <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger d-none" id="campana-num">0</span></a>
        <ul class="dropdown-menu dropdown-menu-end" id="campana-lista" style="min-width:20rem"><li class="dropdown-item text-muted small">Sin avisos pendientes.</li></ul>
      </div>
      <span class="navbar-text me-3"><?= e($usuarioActual['nombre']) ?> <span class="badge bg-light text-primary"><?= e($usuarioActual['rol']) ?></span></span>
      <form method="post" action="<?= url('logout') ?>" class="d-inline"><?= csrf_field() ?><button class="btn btn-outline-light btn-sm">Salir</button></form>
      <?php endif; ?>
    </div>
  </div>
</nav>
<main class="container-fluid px-4">
  <?php foreach ($flash as $f): ?>
    <div class="alert alert-<?= e($f['tipo']) ?> alert-dismissible fade show"><?= e($f['mensaje']) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
  <?php endforeach; ?>
  <?= $contenido ?>
</main>
<footer class="text-center text-muted small py-4">Aplicación de gestión de reparaciones · Proyecto intermodular DAW</footer>
<script src="<?= url('assets/vendor/bootstrap.bundle.min.js') ?>"></script>
<script src="<?= url('assets/vendor/chart.umd.min.js') ?>"></script>
<script src="<?= url('assets/js/app.js') ?>"></script>
</body>
</html>
