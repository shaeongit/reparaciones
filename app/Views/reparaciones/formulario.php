<h1 class="h3 mb-3">Nueva reparación</h1>
<div class="card mb-3"><div class="card-body">
  <strong>Cliente:</strong> <?= e($equipo['cliente_nombre']) ?> ·
  <strong>Equipo:</strong> <?= e(trim($equipo['tipo'] . ' ' . $equipo['marca'] . ' ' . $equipo['modelo'])) ?>
  <?= $equipo['num_serie'] ? '(S/N ' . e($equipo['num_serie']) . ')' : '' ?>
</div></div>
<form method="post" action="<?= url('equipos/' . $equipo['id'] . '/reparaciones') ?>" class="card"><div class="card-body">
  <?= csrf_field() ?>
  <div class="mb-3">
    <label class="form-label">Problema descrito por el cliente *</label>
    <textarea name="problema" class="form-control <?= isset($errores['problema']) ? 'is-invalid' : '' ?>" rows="4" required><?= e($datos['problema'] ?? '') ?></textarea>
    <div class="invalid-feedback"><?= e($errores['problema'] ?? '') ?></div>
  </div>
  <div class="mb-3"><label class="form-label">Accesorios entregados</label><input name="accesorios" class="form-control" value="<?= e($datos['accesorios'] ?? '') ?>" placeholder="Cargador, funda, cable..."></div>
  <div class="row">
    <div class="col-md-6 mb-3">
      <label class="form-label">Técnico asignado</label>
      <select name="tecnico_id" class="form-select"><option value="">Sin asignar</option>
        <?php foreach ($tecnicos as $t): ?><option value="<?= (int) $t['id'] ?>" <?= (int) ($datos['tecnico_id'] ?? 0) === (int) $t['id'] ? 'selected' : '' ?>><?= e($t['nombre']) ?></option><?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-6 mb-3 d-flex align-items-end">
      <div class="form-check"><input class="form-check-input" type="checkbox" name="garantia" value="1" id="garantia" <?= !empty($datos['garantia']) ? 'checked' : '' ?>><label class="form-check-label" for="garantia">Reparación en garantía (sin presupuesto)</label></div>
    </div>
  </div>
  <button class="btn btn-primary">Dar de alta</button>
  <a class="btn btn-link" href="<?= url('equipos/' . $equipo['id']) ?>">Cancelar</a>
</div></form>
