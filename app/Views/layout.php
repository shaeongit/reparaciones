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
        <?php if (\App\Core\Auth::tiene('usuarios.gestionar')): ?><li class="nav-item"><a class="nav-link" href="<?= url('usuarios') ?>">Usuarios</a></li><?php endif; ?>
        <?php if (\App\Core\Auth::tiene('actividad.ver')): ?><li class="nav-item"><a class="nav-link" href="<?= url('actividad') ?>">Actividad</a></li><?php endif; ?>
      </ul>
      <?php if ($usuarioActual): ?>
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
<script src="<?= url('assets/js/app.js') ?>"></script>
</body>
</html>
