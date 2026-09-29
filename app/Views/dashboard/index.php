<h1 class="h3 mb-3">Panel<?= $esTecnico ? ' · mis reparaciones' : '' ?></h1>
<div class="row g-3 mb-4">
  <?php foreach ($contadores as $c): ?>
  <div class="col-6 col-md-3 col-xl-2">
    <a class="card text-decoration-none h-100" href="<?= url('reparaciones?estado=' . e($c['codigo'])) ?>">
      <div class="card-body text-center">
        <div class="display-6"><?= (int) $c['total'] ?></div>
        <div class="small text-muted"><?= e($c['nombre']) ?></div>
      </div>
    </a>
  </div>
  <?php endforeach; ?>
</div>
<h2 class="h5">Últimas reparaciones</h2>
<?php $reparaciones = $recientes; require BASE_PATH . '/app/Views/reparaciones/_tabla.php'; ?>
