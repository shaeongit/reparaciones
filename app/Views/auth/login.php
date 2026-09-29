<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Acceso · Reparaciones</title>
  <link rel="stylesheet" href="<?= url('assets/vendor/bootstrap.min.css') ?>">
</head>
<body class="bg-light d-flex align-items-center" style="min-height:100vh">
<div class="container" style="max-width:400px">
  <div class="card shadow-sm">
    <div class="card-body p-4">
      <h1 class="h4 mb-3 text-center">🔧 Gestión de reparaciones</h1>
      <?php foreach ($flash as $f): ?><div class="alert alert-<?= e($f['tipo']) ?>"><?= e($f['mensaje']) ?></div><?php endforeach; ?>
      <form method="post" action="<?= url('login') ?>">
        <?= csrf_field() ?>
        <div class="mb-3"><label class="form-label">Email</label><input type="email" name="email" class="form-control" required autofocus></div>
        <div class="mb-3"><label class="form-label">Contraseña</label><input type="password" name="password" class="form-control" required></div>
        <button class="btn btn-primary w-100">Entrar</button>
      </form>
    </div>
  </div>
</div>
</body>
</html>
