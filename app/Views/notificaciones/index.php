<h1 class="h3 mb-3">Notificaciones por correo</h1>
<div class="row g-3">
  <div class="col-lg-7">
    <div class="card mb-3"><div class="card-body">
      <h2 class="h6">Reglas: qué correo se envía al entrar en cada estado</h2>
      <table class="table table-sm align-middle">
        <thead><tr><th>Estado</th><th>Destinatario</th><th>Plantilla</th><th>Activa</th><th></th></tr></thead>
        <tbody>
        <?php if (!$reglas): ?><tr><td colspan="5" class="text-muted">Sin reglas.</td></tr><?php endif; ?>
        <?php foreach ($reglas as $g): ?>
          <tr class="<?= $g['activa'] ? '' : 'text-muted' ?>">
            <td><span class="badge estado-<?= e($g['estado_codigo']) ?>"><?= e($g['estado']) ?></span></td>
            <td><?= e($g['destinatario']) ?></td>
            <td><a href="<?= url('notificaciones/plantillas/' . $g['plantilla_id']) ?>"><?= e($g['plantilla']) ?></a></td>
            <td><form method="post" action="<?= url('notificaciones/reglas/' . $g['id'] . '/alternar') ?>"><?= csrf_field() ?><button class="btn btn-sm <?= $g['activa'] ? 'btn-success' : 'btn-outline-secondary' ?>"><?= $g['activa'] ? 'Sí' : 'No' ?></button></form></td>
            <td><form method="post" action="<?= url('notificaciones/reglas/' . $g['id'] . '/borrar') ?>" onsubmit="return confirm('¿Eliminar la regla?')"><?= csrf_field() ?><button class="btn btn-sm btn-outline-danger">×</button></form></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      <form method="post" action="<?= url('notificaciones/reglas') ?>" class="row g-2"><?= csrf_field() ?>
        <div class="col-md-4"><select name="estado_id" class="form-select form-select-sm" required><?php foreach ($estados as $s): ?><option value="<?= (int) $s['id'] ?>"><?= e($s['nombre']) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-3"><select name="destinatario" class="form-select form-select-sm"><option value="cliente">Cliente</option><option value="tecnico">Técnico</option><option value="administracion">Administración</option></select></div>
        <div class="col-md-3"><select name="plantilla_id" class="form-select form-select-sm" required><?php foreach ($plantillas as $p): ?><option value="<?= (int) $p['id'] ?>"><?= e($p['nombre']) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-2 d-grid"><button class="btn btn-sm btn-primary">Añadir regla</button></div>
      </form>
    </div></div>
    <div class="card"><div class="card-body">
      <h2 class="h6">Plantillas</h2>
      <ul class="mb-2"><?php foreach ($plantillas as $p): ?><li><a href="<?= url('notificaciones/plantillas/' . $p['id']) ?>"><?= e($p['nombre']) ?></a> <span class="text-muted small">— <?= e($p['asunto']) ?></span></li><?php endforeach; ?></ul>
      <a class="btn btn-sm btn-outline-primary" href="<?= url('notificaciones/plantillas/nueva') ?>">Nueva plantilla</a>
    </div></div>
  </div>
  <div class="col-lg-5">
    <div class="card"><div class="card-body">
      <h2 class="h6">Últimos correos de la cola</h2>
      <p class="small text-muted">Los envía <code>scripts/cron/procesar_correos.php</code> cada pocos minutos.</p>
      <table class="table table-sm small">
        <thead><tr><th>Fecha</th><th>Destinatario</th><th>Asunto</th><th>Estado</th></tr></thead>
        <tbody>
        <?php foreach ($envios as $c): ?>
          <tr><td><?= fecha($c['creado_en']) ?></td><td><?= e($c['destinatario']) ?></td><td><?= e($c['asunto']) ?></td>
            <td><span class="badge <?= $c['estado'] === 'enviado' ? 'bg-success' : ($c['estado'] === 'error' ? 'bg-danger' : 'bg-warning text-dark') ?>" title="<?= e($c['ultimo_error'] ?? '') ?>"><?= e($c['estado']) ?> (<?= (int) $c['intentos'] ?>)</span></td></tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div></div>
  </div>
</div>
