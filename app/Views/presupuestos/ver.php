<?php $puede = function (string $p): bool { return \App\Core\Auth::tiene($p); }; ?>
<h1 class="h3 mb-3">Presupuesto <?= e($p['numero']) ?> <span class="badge pres-<?= e($p['estado']) ?> fs-6"><?= e($p['estado']) ?></span></h1>
<?php if ($enlace): ?>
<div class="alert alert-info">
  <strong>Enlace de aprobación para el cliente</strong> (se muestra una sola vez; si el cliente tiene email se le ha enviado):<br>
  <code class="user-select-all"><?= e($enlace) ?></code>
</div>
<?php endif; ?>
<div class="row g-3">
  <div class="col-lg-8">
    <div class="card mb-3"><div class="card-body">
      <p class="mb-2"><strong>Reparación:</strong> <a href="<?= url('reparaciones/' . $rep['id']) ?>"><?= e($rep['codigo']) ?></a> · <strong>Cliente:</strong> <?= e($rep['cliente_nombre']) ?> · <strong>Válido hasta:</strong> <?= fecha($p['valido_hasta'], false) ?></p>
      <table class="table table-sm">
        <thead><tr><th>Tipo</th><th>Concepto</th><th class="text-end">Cantidad</th><th class="text-end">Precio</th><th class="text-end">Importe</th></tr></thead>
        <tbody>
        <?php foreach ($lineas as $l): ?>
          <tr><td><?= e($l['tipo']) ?></td><td><?= e($l['concepto']) ?></td><td class="text-end"><?= e($l['cantidad']) ?></td><td class="text-end"><?= euros($l['precio_unitario']) ?></td><td class="text-end"><?= euros($l['cantidad'] * $l['precio_unitario']) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot>
          <tr><td colspan="4" class="text-end">Base</td><td class="text-end"><?= euros($p['base']) ?></td></tr>
          <tr><td colspan="4" class="text-end">IVA <?= e($p['iva_pct']) ?> %</td><td class="text-end"><?= euros($p['total'] - $p['base']) ?></td></tr>
          <tr class="fw-bold"><td colspan="4" class="text-end">Total</td><td class="text-end"><?= euros($p['total']) ?></td></tr>
        </tfoot>
      </table>
      <?php if ($p['respuesta_medio']): ?>
        <p class="mb-0 text-muted small">Respuesta registrada el <?= fecha($p['respuesta_fecha']) ?> por <?= e($p['respuesta_medio']) ?><?= $p['respuesta_ip'] ? ' desde ' . e($p['respuesta_ip']) : '' ?>.</p>
      <?php endif; ?>
    </div></div>
  </div>
  <div class="col-lg-4">
    <?php if ($p['estado'] === 'borrador' && $puede('presupuestos.editar')): ?>
    <div class="card mb-3"><div class="card-body">
      <h2 class="h6">Borrador</h2>
      <p class="small text-muted">Mientras no se envíe, el técnico asignado y administración pueden corregir líneas y precios.</p>
      <a class="btn btn-outline-primary w-100" href="<?= url('presupuestos/' . $p['id'] . '/editar') ?>">Modificar presupuesto</a>
    </div></div>
    <?php endif; ?>
    <?php if ($p['estado'] !== 'borrador' && $p['estado'] !== 'aprobado' && $puede('presupuestos.editar') && !in_array($rep['estado_codigo'], ['ENTREGADO', 'ABANDONADO', 'CERRADO'], true)): ?>
    <div class="card mb-3"><div class="card-body">
      <h2 class="h6">Nueva versión</h2>
      <p class="small text-muted">Un presupuesto enviado no se modifica: se crea una nueva versión en borrador con las mismas líneas, para corregirla y volver a enviarla.</p>
      <form method="post" action="<?= url('presupuestos/' . $p['id'] . '/nueva-version') ?>"><?= csrf_field() ?><button class="btn btn-outline-secondary w-100">Crear nueva versión</button></form>
    </div></div>
    <?php endif; ?>
    <?php if ($p['estado'] === 'borrador' && $puede('presupuestos.enviar') && !\App\Services\PresupuestoService::reparacionPermiteEnvio($rep)): ?>
    <div class="card mb-3"><div class="card-body">
      <h2 class="h6">Enviar al cliente</h2>
      <p class="small text-muted mb-0">Para enviarlo, la reparación tiene que estar en "Pendiente de presupuesto" (ahora está en "<?= e($rep['estado_nombre']) ?>"). Cambia antes el estado desde la ficha de la reparación.</p>
    </div></div>
    <?php elseif ($p['estado'] === 'borrador' && $puede('presupuestos.enviar')): ?>
    <div class="card mb-3 border-primary"><div class="card-body">
      <h2 class="h6">Enviar al cliente</h2>
      <p class="small text-muted">Se generará un enlace seguro de un solo uso y la reparación pasará a "Pendiente de aprobación".</p>
      <form method="post" action="<?= url('presupuestos/' . $p['id'] . '/enviar') ?>"><?= csrf_field() ?><button class="btn btn-primary w-100">Enviar presupuesto</button></form>
    </div></div>
    <?php endif; ?>
    <?php if ($p['estado'] === 'enviado' && $puede('presupuestos.aprobar')): ?>
    <div class="card mb-3"><div class="card-body">
      <h2 class="h6">Registrar respuesta manual</h2>
      <p class="small text-muted">Si el cliente responde por teléfono o en persona, regístralo aquí: quedará en el historial con tu usuario, la fecha y el medio.</p>
      <form method="post" action="<?= url('presupuestos/' . $p['id'] . '/respuesta-manual') ?>"><?= csrf_field() ?>
        <select name="medio" class="form-select mb-2" required><option value="">Medio...</option><option value="telefono">Teléfono</option><option value="presencial">Presencial</option></select>
        <input name="observaciones" class="form-control mb-2" placeholder="Observaciones (opcional)">
        <div class="d-flex gap-2">
          <button class="btn btn-success w-100" name="respuesta" value="aprobar">Aprobado</button>
          <button class="btn btn-outline-danger w-100" name="respuesta" value="rechazar">Rechazado</button>
        </div>
      </form>
    </div></div>
    <?php endif; ?>
  </div>
</div>
