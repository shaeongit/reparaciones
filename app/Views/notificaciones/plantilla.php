<h1 class="h3 mb-3"><?= $p['id'] ? 'Editar plantilla' : 'Nueva plantilla' ?></h1>
<form method="post" action="<?= url('notificaciones/plantillas/' . ($p['id'] ?? 'nueva')) ?>" class="card"><div class="card-body"><?= csrf_field() ?>
  <div class="mb-3"><label class="form-label">Nombre interno</label><input name="nombre" class="form-control <?= isset($errores['nombre']) ? 'is-invalid' : '' ?>" value="<?= e($p['nombre']) ?>" required></div>
  <div class="mb-3"><label class="form-label">Asunto</label><input name="asunto" class="form-control <?= isset($errores['asunto']) ? 'is-invalid' : '' ?>" value="<?= e($p['asunto']) ?>" required></div>
  <div class="mb-3"><label class="form-label">Cuerpo</label><textarea name="cuerpo" rows="8" class="form-control <?= isset($errores['cuerpo']) ? 'is-invalid' : '' ?>" required><?= e($p['cuerpo']) ?></textarea></div>
  <p class="small text-muted">Variables: <code>{cliente}</code> <code>{codigo}</code> <code>{equipo}</code> <code>{estado}</code> <code>{tecnico}</code> <code>{empresa}</code> <code>{telefono_empresa}</code> <code>{enlace}</code></p>
  <button class="btn btn-primary">Guardar</button> <a class="btn btn-link" href="<?= url('notificaciones') ?>">Volver</a>
</div></form>
