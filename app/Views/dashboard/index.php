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
<div class="row g-3 mb-4">
  <div class="col-lg-7">
    <div class="card h-100"><div class="card-body">
      <h2 class="h6">Reparaciones en curso por estado</h2>
      <canvas id="grafico-estados" height="120" data-grafico='<?= e(json_encode($grafico, JSON_UNESCAPED_UNICODE)) ?>'></canvas>
    </div></div>
  </div>
  <div class="col-lg-5">
    <div class="card h-100"><div class="card-body">
      <h2 class="h6">Avisos pendientes</h2>
      <?php if (!$avisos): ?><p class="text-muted small mb-0">No tienes avisos pendientes.</p><?php endif; ?>
      <ul class="list-unstyled small mb-0">
        <?php foreach ($avisos as $a): ?><li class="border-bottom py-1"><?= $a['reparacion_id'] ? '<a href="' . url('reparaciones/' . $a['reparacion_id']) . '">' . e($a['codigo']) . '</a> · ' : '' ?><?= e($a['mensaje']) ?> <span class="text-muted">· <?= fecha($a['creado_en']) ?></span></li><?php endforeach; ?>
      </ul>
      <?php if ($avisos): ?><a class="small" href="<?= url('avisos') ?>">Ver todos</a><?php endif; ?>
    </div></div>
  </div>
</div>
<h2 class="h5">Últimas reparaciones</h2>
<?php $reparaciones = $recientes; require BASE_PATH . '/app/Views/reparaciones/_tabla.php'; ?>
