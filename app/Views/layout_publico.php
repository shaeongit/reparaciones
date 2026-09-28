<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Presupuesto</title>
  <link rel="stylesheet" href="<?= url('assets/vendor/bootstrap.min.css') ?>">
  <link rel="stylesheet" href="<?= url('assets/css/app.css') ?>">
</head>
<body class="bg-light">
<main class="container py-5" style="max-width:720px">
  <h1 class="h4 mb-4"><?= e(\App\Core\Config::get('APP_NOMBRE_EMPRESA', 'Servicio técnico')) ?></h1>
  <?= $contenido ?>
</main>
</body>
</html>
