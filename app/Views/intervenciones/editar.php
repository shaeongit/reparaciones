<h1 class="h3 mb-3">Corregir intervención <small class="text-muted fs-6">· <a href="<?= url('reparaciones/' . $i['reparacion_id']) ?>"><?= e($i['codigo']) ?></a></small></h1>
<div class="row"><div class="col-lg-7">
<form method="post" action="<?= url('intervenciones/' . $i['id']) ?>" class="card mb-3"><div class="card-body"><?= csrf_field() ?>
  <p class="small text-muted">Registrada por <?= e($i['tecnico']) ?>. Solo el técnico que la registró o administración pueden corregirla; la corrección queda anotada con tu usuario y fecha.</p>
  <div class="row g-3">
    <div class="col-md-6"><label class="form-label">Inicio</label><input type="datetime-local" name="inicio" class="form-control" value="<?= e(date('Y-m-d\TH:i', strtotime($i['inicio']))) ?>" required></div>
    <div class="col-md-6"><label class="form-label">Fin</label><input type="datetime-local" name="fin" class="form-control" value="<?= e(date('Y-m-d\TH:i', strtotime($i['fin']))) ?>" required></div>
    <div class="col-12"><label class="form-label">Descripción</label><textarea name="descripcion" rows="4" class="form-control" required minlength="5"><?= e($i['descripcion']) ?></textarea></div>
  </div>
  <div class="mt-3 d-flex gap-2">
    <button class="btn btn-primary">Guardar corrección</button>
    <a class="btn btn-link" href="<?= url('reparaciones/' . $i['reparacion_id']) ?>">Cancelar</a>
  </div>
</div></form>
<form method="post" action="<?= url('intervenciones/' . $i['id'] . '/borrar') ?>" onsubmit="return confirm('¿Eliminar esta intervención? Quedará constancia en el registro de actividad.')"><?= csrf_field() ?>
  <button class="btn btn-outline-danger btn-sm">Eliminar intervención</button>
</form>
</div></div>
