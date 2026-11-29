<?php if ($resultado === 'invalido'): ?>
  <div class="alert alert-danger">El enlace no es válido.</div>
<?php elseif ($resultado === 'error'): ?>
  <div class="alert alert-warning">No se ha podido registrar su respuesta en este momento. Por favor, póngase en contacto con el servicio técnico.</div>
<?php elseif ($resultado === 'caducado'): ?>
  <div class="alert alert-warning">Este enlace ha caducado. Póngase en contacto con el servicio técnico.</div>
<?php elseif ($resultado === 'usado'): ?>
  <div class="alert alert-info">Este presupuesto ya tiene una respuesta registrada. Gracias.</div>
<?php elseif ($resultado === 'aprobado'): ?>
  <div class="alert alert-success"><strong>Presupuesto aprobado.</strong> Procederemos con la reparación de <?= e($rep['codigo']) ?>. Gracias.</div>
<?php elseif ($resultado === 'rechazado'): ?>
  <div class="alert alert-secondary"><strong>Presupuesto rechazado.</strong> Prepararemos el equipo <?= e($rep['codigo']) ?> para su recogida.</div>
<?php else: ?>
  <?php if (!empty($aviso)): ?>
  <div class="alert alert-warning"><?= e($aviso) ?></div>
  <?php endif; ?>
  <div class="card"><div class="card-body">
    <h2 class="h5">Presupuesto <?= e($p['numero']) ?></h2>
    <p class="text-muted">Reparación <?= e($rep['codigo']) ?> · <?= e(trim($rep['equipo_tipo'] . ' ' . $rep['equipo_marca'] . ' ' . $rep['equipo_modelo'])) ?> · válido hasta el <?= fecha($p['valido_hasta'], false) ?></p>
    <table class="table table-sm">
      <tbody>
      <?php foreach ($lineas as $l): ?>
        <tr><td><?= e($l['concepto']) ?></td><td class="text-end"><?= e($l['cantidad']) ?> × <?= euros($l['precio_unitario']) ?></td><td class="text-end"><?= euros($l['cantidad'] * $l['precio_unitario']) ?></td></tr>
      <?php endforeach; ?>
      </tbody>
      <tfoot>
        <tr><td colspan="2" class="text-end">Base</td><td class="text-end"><?= euros($p['base']) ?></td></tr>
        <tr><td colspan="2" class="text-end">IVA <?= e($p['iva_pct']) ?> %</td><td class="text-end"><?= euros($p['total'] - $p['base']) ?></td></tr>
        <tr class="fw-bold fs-5"><td colspan="2" class="text-end">Total</td><td class="text-end"><?= euros($p['total']) ?></td></tr>
      </tfoot>
    </table>
    <form method="post" action="<?= url('p/' . $token) ?>" class="d-flex gap-2">
      <?= csrf_field() ?>
      <button class="btn btn-success w-100" name="respuesta" value="aprobar">Aprobar presupuesto</button>
      <button class="btn btn-outline-danger w-100" name="respuesta" value="rechazar" onclick="return confirm('¿Seguro que desea rechazar el presupuesto?')">Rechazar</button>
    </form>
    <p class="small text-muted mt-3 mb-0">Al responder quedará registrada la fecha y la dirección IP como constancia de su decisión.</p>
  </div></div>
<?php endif; ?>
