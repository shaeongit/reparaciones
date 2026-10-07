<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h3 mb-0"><?= e(trim($equipo['tipo'] . ' ' . $equipo['marca'] . ' ' . $equipo['modelo'])) ?></h1>
  <div>
    <?php if (\App\Core\Auth::tiene('clientes.editar')): ?><a class="btn btn-outline-primary btn-sm" href="<?= url('equipos/' . $equipo['id'] . '/editar') ?>">Editar</a><?php endif; ?>
    <?php if (\App\Core\Auth::tiene('reparaciones.crear')): ?><a class="btn btn-primary btn-sm" href="<?= url('equipos/' . $equipo['id'] . '/reparaciones/nueva') ?>">Nueva reparación</a><?php endif; ?>
  </div>
</div>
<div class="card mb-3"><div class="card-body">
  <p class="mb-1"><strong>Cliente:</strong> <a href="<?= url('clientes/' . $equipo['cliente_id']) ?>"><?= e($equipo['cliente_nombre']) ?></a> · <strong>Nº serie:</strong> <?= e($equipo['num_serie'] ?: '—') ?></p>
  <p class="mb-0"><strong>Observaciones:</strong> <?= e($equipo['observaciones'] ?: '—') ?></p>
</div></div>
<h2 class="h5">Historial de reparaciones</h2>
<div class="table-responsive"><table class="table table-hover bg-white">
  <thead><tr><th>Código</th><th>Estado</th><th>Problema</th><th>Entrada</th><th>Entrega</th></tr></thead>
  <tbody>
  <?php if (!$reparaciones): ?><tr><td colspan="5" class="text-muted">Sin reparaciones.</td></tr><?php endif; ?>
  <?php foreach ($reparaciones as $r): ?>
    <tr><td><a href="<?= url('reparaciones/' . $r['id']) ?>"><?= e($r['codigo']) ?></a></td><td><?= e($r['estado_nombre']) ?></td><td><?= e(mb_strimwidth($r['problema'], 0, 80, '…')) ?></td><td><?= fecha($r['fecha_entrada']) ?></td><td><?= fecha($r['fecha_entrega']) ?></td></tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
