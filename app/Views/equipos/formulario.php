<?php $editar = !empty($equipo['id']); ?>
<h1 class="h3 mb-3"><?= $editar ? 'Editar equipo' : 'Nuevo equipo' ?> <small class="text-muted fs-6">de <?= e($cliente['nombre']) ?></small></h1>
<form method="post" action="<?= url($editar ? 'equipos/' . $equipo['id'] : 'clientes/' . $cliente['id'] . '/equipos') ?>" class="card"><div class="card-body">
  <?= csrf_field() ?>
  <div class="row">
    <div class="col-md-4 mb-3">
      <label class="form-label">Tipo *</label>
      <select name="tipo" class="form-select <?= isset($errores['tipo']) ? 'is-invalid' : '' ?>" required>
        <option value="">Selecciona...</option>
        <?php foreach ($tipos as $t): ?><option <?= ($equipo['tipo'] ?? '') === $t ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?>
      </select>
      <div class="invalid-feedback"><?= e($errores['tipo'] ?? '') ?></div>
    </div>
    <div class="col-md-4 mb-3"><label class="form-label">Marca</label><input name="marca" class="form-control" value="<?= e($equipo['marca'] ?? '') ?>"></div>
    <div class="col-md-4 mb-3"><label class="form-label">Modelo</label><input name="modelo" class="form-control" value="<?= e($equipo['modelo'] ?? '') ?>"></div>
    <div class="col-md-6 mb-3">
      <label class="form-label">Número de serie</label>
      <input name="num_serie" class="form-control <?= isset($errores['num_serie']) ? 'is-invalid' : '' ?>" value="<?= e($equipo['num_serie'] ?? '') ?>">
      <div class="invalid-feedback"><?= e($errores['num_serie'] ?? '') ?></div>
    </div>
    <div class="col-12 mb-3"><label class="form-label">Observaciones</label><textarea name="observaciones" class="form-control" rows="2"><?= e($equipo['observaciones'] ?? '') ?></textarea></div>
  </div>
  <button class="btn btn-primary">Guardar</button>
  <a class="btn btn-link" href="<?= url('clientes/' . $cliente['id']) ?>">Cancelar</a>
</div></form>
