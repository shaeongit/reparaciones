<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h3 mb-0"><?= e($cliente['nombre']) ?></h1>
  <div>
    <?php if (\App\Core\Auth::tiene('clientes.editar')): ?>
      <a class="btn btn-outline-primary btn-sm" href="<?= url('clientes/' . $cliente['id'] . '/editar') ?>">Editar</a>
      <a class="btn btn-primary btn-sm" href="<?= url('clientes/' . $cliente['id'] . '/equipos/nuevo') ?>">Nuevo equipo</a>
    <?php endif; ?>
  </div>
</div>
<div class="card mb-3"><div class="card-body">
  <p class="mb-1"><strong>Teléfono:</strong> <?= e($cliente['telefono']) ?> · <strong>Email:</strong> <?= e($cliente['email'] ?: '—') ?> · <strong>NIF:</strong> <?= e($cliente['nif'] ?: '—') ?></p>
  <p class="mb-0"><strong>Dirección:</strong> <?= e($cliente['direccion'] ?: '—') ?> · <strong>Código:</strong> <?= e($cliente['codigo'] ?: '—') ?> · <span class="text-muted small">origen <?= e($cliente['origen']) ?>, alta <?= fecha($cliente['creado_en'], false) ?></span></p>
</div></div>
<h2 class="h5">Equipos</h2>
<div class="table-responsive"><table class="table table-hover bg-white">
  <thead><tr><th>Tipo</th><th>Marca / modelo</th><th>Nº serie</th><th>Reparaciones</th><th></th></tr></thead>
  <tbody>
  <?php if (!$equipos): ?><tr><td colspan="5" class="text-muted">Este cliente aún no tiene equipos registrados.</td></tr><?php endif; ?>
  <?php foreach ($equipos as $eq): ?>
    <tr>
      <td><a href="<?= url('equipos/' . $eq['id']) ?>"><?= e($eq['tipo']) ?></a></td>
      <td><?= e(trim($eq['marca'] . ' ' . $eq['modelo'])) ?></td>
      <td><?= e($eq['num_serie']) ?></td>
      <td><?= (int) $eq['num_reparaciones'] ?></td>
      <td class="text-end"><?php if (\App\Core\Auth::tiene('reparaciones.crear')): ?><a class="btn btn-sm btn-outline-primary" href="<?= url('equipos/' . $eq['id'] . '/reparaciones/nueva') ?>">Nueva reparación</a><?php endif; ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
