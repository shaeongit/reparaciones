<h1 class="h3 mb-3">Registro de actividad</h1>
<form class="row g-2 mb-3" method="get" action="<?= url('actividad') ?>">
  <div class="col-md-3"><select name="usuario_id" class="form-select"><option value="">Todos los usuarios</option><?php foreach ($usuarios as $u): ?><option value="<?= (int) $u['id'] ?>" <?= (int) $filtros['usuario_id'] === (int) $u['id'] ? 'selected' : '' ?>><?= e($u['nombre']) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-3"><input name="tipo" class="form-control" value="<?= e($filtros['tipo']) ?>" placeholder="Tipo (login, reparacion, presupuesto...)"></div>
  <div class="col-md-2"><input type="date" name="desde" class="form-control" value="<?= e($filtros['desde']) ?>"></div>
  <div class="col-md-2"><input type="date" name="hasta" class="form-control" value="<?= e($filtros['hasta']) ?>"></div>
  <div class="col-md-2 d-grid"><button class="btn btn-primary">Filtrar</button></div>
</form>
<div class="table-responsive"><table class="table table-sm table-hover bg-white">
  <thead><tr><th>Fecha</th><th>Usuario</th><th>Tipo</th><th>Descripción</th><th>IP</th></tr></thead>
  <tbody>
  <?php if (!$registros): ?><tr><td colspan="5" class="text-muted">Sin registros.</td></tr><?php endif; ?>
  <?php foreach ($registros as $l): ?>
    <tr><td><?= fecha($l['fecha']) ?></td><td><?= e($l['usuario'] ?? '—') ?></td><td><code><?= e($l['tipo']) ?></code></td><td><?= e($l['descripcion']) ?></td><td><?= e($l['ip']) ?></td></tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
