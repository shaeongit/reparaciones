<?php $editar = !empty($usuario['id']); ?>
<h1 class="h3 mb-3"><?= $editar ? 'Editar usuario' : 'Nuevo usuario' ?></h1>
<form method="post" action="<?= url($editar ? 'usuarios/' . $usuario['id'] : 'usuarios') ?>" class="card"><div class="card-body">
  <?= csrf_field() ?>
  <div class="row">
    <div class="col-md-6 mb-3"><label class="form-label">Nombre *</label><input name="nombre" class="form-control <?= isset($errores['nombre']) ? 'is-invalid' : '' ?>" value="<?= e($usuario['nombre'] ?? '') ?>" required><div class="invalid-feedback"><?= e($errores['nombre'] ?? '') ?></div></div>
    <div class="col-md-6 mb-3"><label class="form-label">Email *</label><input type="email" name="email" class="form-control <?= isset($errores['email']) ? 'is-invalid' : '' ?>" value="<?= e($usuario['email'] ?? '') ?>" required><div class="invalid-feedback"><?= e($errores['email'] ?? '') ?></div></div>
    <div class="col-md-6 mb-3">
      <label class="form-label">Rol *</label>
      <select name="rol_id" class="form-select <?= isset($errores['rol_id']) ? 'is-invalid' : '' ?>" required>
        <option value="">Selecciona...</option>
        <?php foreach ($roles as $r): ?><option value="<?= (int) $r['id'] ?>" <?= (int) ($usuario['rol_id'] ?? 0) === (int) $r['id'] ? 'selected' : '' ?>><?= e($r['nombre']) ?></option><?php endforeach; ?>
      </select>
      <div class="invalid-feedback"><?= e($errores['rol_id'] ?? '') ?></div>
    </div>
    <div class="col-md-6 mb-3"><label class="form-label">Contraseña <?= $editar ? '(dejar en blanco para no cambiarla)' : '*' ?></label><input type="password" name="password" class="form-control <?= isset($errores['password']) ? 'is-invalid' : '' ?>" <?= $editar ? '' : 'required' ?> minlength="8"><div class="invalid-feedback"><?= e($errores['password'] ?? '') ?></div></div>
    <div class="col-12 mb-3"><div class="form-check"><input class="form-check-input" type="checkbox" name="activo" value="1" id="activo" <?= !isset($usuario['activo']) || $usuario['activo'] ? 'checked' : '' ?>><label class="form-check-label" for="activo">Usuario activo</label></div></div>
  </div>
  <button class="btn btn-primary">Guardar</button>
  <a class="btn btn-link" href="<?= url('usuarios') ?>">Cancelar</a>
</div></form>
