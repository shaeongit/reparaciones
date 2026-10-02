<?php $puede = function (string $p): bool { return \App\Core\Auth::tiene($p); }; ?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h3 mb-0"><?= e($rep['codigo']) ?> <span class="badge estado-<?= e($rep['estado_codigo']) ?> fs-6"><?= e($rep['estado_nombre']) ?></span></h1>
  <div class="d-flex gap-1 flex-wrap">
    <?php if ($puede('presupuestos.editar') && !in_array($rep['estado_codigo'], ['ENTREGADO','ABANDONADO','CERRADO'], true)): ?>
      <a class="btn btn-outline-primary btn-sm" href="<?= url('reparaciones/' . $rep['id'] . '/presupuestos/nuevo') ?>">Nuevo presupuesto</a>
    <?php endif; ?>
  </div>
</div>

<div class="row g-3">
  <div class="col-lg-8">
    <div class="card mb-3"><div class="card-body">
      <div class="row">
        <div class="col-md-6">
          <h2 class="h6 text-muted">Cliente</h2>
          <p class="mb-1"><a href="<?= url('clientes/' . $rep['cliente_id']) ?>"><?= e($rep['cliente_nombre']) ?></a><br><?= e($rep['cliente_telefono']) ?> <?= $rep['cliente_email'] ? '· ' . e($rep['cliente_email']) : '' ?></p>
        </div>
        <div class="col-md-6">
          <h2 class="h6 text-muted">Equipo</h2>
          <p class="mb-1"><a href="<?= url('equipos/' . $rep['equipo_id']) ?>"><?= e(trim($rep['equipo_tipo'] . ' ' . $rep['equipo_marca'] . ' ' . $rep['equipo_modelo'])) ?></a><br>S/N <?= e($rep['equipo_serie'] ?: '—') ?></p>
        </div>
      </div>
      <hr>
      <p><strong>Problema:</strong> <?= nl2br(e($rep['problema'])) ?></p>
      <p class="mb-1"><strong>Accesorios:</strong> <?= e($rep['accesorios'] ?: '—') ?> · <strong>Garantía:</strong> <?= $rep['garantia'] ? '<span class="badge bg-success">Sí</span>' : '<span class="badge bg-secondary">No</span>' ?><?= $rep['garantia_motivo'] ? ' <small class="text-muted">(' . e($rep['garantia_motivo']) . ')</small>' : '' ?> · <strong>Entrada:</strong> <?= fecha($rep['fecha_entrada']) ?><?= $rep['fecha_entrega'] ? ' · <strong>Entrega:</strong> ' . fecha($rep['fecha_entrega']) : '' ?></p>
      <?php if (($puede('reparaciones.diagnostico') || $puede('reparaciones.estado')) && in_array($rep['estado_codigo'], ['RECIBIDO', 'DIAGNOSTICO', 'PTE_PRESUP', 'PTE_APROB'], true)): ?>
      <details class="mb-2"><summary class="small text-primary" style="cursor:pointer"><?= $rep['garantia'] ? 'La garantía no procede…' : 'Conceder garantía…' ?></summary>
        <form method="post" action="<?= url('reparaciones/' . $rep['id'] . '/garantia') ?>" class="row g-2 mt-1"><?= csrf_field() ?>
          <input type="hidden" name="garantia" value="<?= $rep['garantia'] ? '0' : '1' ?>">
          <div class="col-md-9"><input name="motivo" class="form-control form-control-sm" required maxlength="255" placeholder="<?= $rep['garantia'] ? 'Motivo por el que no procede (daño físico, líquidos, manipulación, fuera de plazo…)' : 'Motivo por el que se concede (defecto de fabricación cubierto…)' ?>"></div>
          <div class="col-md-3 d-grid"><button class="btn btn-sm <?= $rep['garantia'] ? 'btn-outline-danger' : 'btn-outline-success' ?>"><?= $rep['garantia'] ? 'Denegar garantía' : 'Conceder garantía' ?></button></div>
        </form>
        <p class="small text-muted mb-0 mt-1">Queda registrado en el historial con tu usuario. <?= $rep['garantia'] ? 'Después hará falta un presupuesto aprobado para reparar.' : 'Después podrá pasar a reparación sin presupuesto.' ?></p>
      </details>
      <?php endif; ?>
      <p class="mb-0 text-muted small">Código público (QR): <code><?= e($rep['codigo_publico']) ?></code></p>
    </div></div>

    <div class="card mb-3"><div class="card-body">
      <h2 class="h6">Diagnóstico</h2>
      <?php if ($puede('reparaciones.diagnostico')): ?>
      <form method="post" action="<?= url('reparaciones/' . $rep['id'] . '/diagnostico') ?>"><?= csrf_field() ?>
        <textarea name="diagnostico" class="form-control mb-2" rows="3"><?= e($rep['diagnostico'] ?? '') ?></textarea>
        <button class="btn btn-sm btn-outline-primary">Guardar diagnóstico</button>
      </form>
      <?php else: ?><p class="mb-0"><?= $rep['diagnostico'] ? nl2br(e($rep['diagnostico'])) : '<span class="text-muted">Sin diagnóstico.</span>' ?></p><?php endif; ?>
    </div></div>

    <div class="card mb-3"><div class="card-body">
      <h2 class="h6">Intervenciones <span class="text-muted fw-normal">(<?= intdiv($minutosTotales, 60) ?> h <?= $minutosTotales % 60 ?> min en total)</span></h2>
      <table class="table table-sm mb-3">
        <thead><tr><th>Técnico</th><th>Inicio</th><th>Fin</th><th>Duración</th><th>Descripción</th><th></th></tr></thead>
        <tbody>
        <?php if (!$intervenciones): ?><tr><td colspan="6" class="text-muted">Sin intervenciones.</td></tr><?php endif; ?>
        <?php foreach ($intervenciones as $i): ?>
          <tr><td><?= e($i['tecnico']) ?></td><td><?= fecha($i['inicio']) ?></td><td><?= fecha($i['fin']) ?></td><td><?= (int) $i['minutos'] ?> min</td>
            <td><?= e($i['descripcion']) ?><?= $i['modificado_en'] ? ' <small class="text-muted">(corregida por ' . e($i['modificado_por_nombre']) . ' el ' . fecha($i['modificado_en']) . ')</small>' : '' ?></td>
            <td class="text-end text-nowrap"><?php if (\App\Controllers\IntervencionController::puedeEditar($i)): ?><a class="btn btn-sm btn-link p-0" href="<?= url('intervenciones/' . $i['id'] . '/editar') ?>">Corregir</a><?php endif; ?></td></tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      <?php if ($puede('reparaciones.diagnostico')): ?>
      <form method="post" action="<?= url('reparaciones/' . $rep['id'] . '/intervenciones') ?>" class="row g-2"><?= csrf_field() ?>
        <div class="col-md-3"><input type="datetime-local" name="inicio" class="form-control form-control-sm" required></div>
        <div class="col-md-3"><input type="datetime-local" name="fin" class="form-control form-control-sm" required></div>
        <div class="col-md-4"><input name="descripcion" class="form-control form-control-sm" placeholder="Qué se ha hecho" required></div>
        <div class="col-md-2 d-grid"><button class="btn btn-sm btn-outline-primary">Añadir</button></div>
      </form>
      <?php endif; ?>
    </div></div>

    <div class="card mb-3"><div class="card-body">
      <h2 class="h6">Presupuestos</h2>
      <table class="table table-sm mb-0">
        <thead><tr><th>Número</th><th>Estado</th><th>Total</th><th>Válido hasta</th><th>Respuesta</th></tr></thead>
        <tbody>
        <?php if (!$presupuestos): ?><tr><td colspan="5" class="text-muted">Sin presupuestos.</td></tr><?php endif; ?>
        <?php foreach ($presupuestos as $p): ?>
          <tr><td><a href="<?= url('presupuestos/' . $p['id']) ?>"><?= e($p['numero']) ?></a></td><td><span class="badge pres-<?= e($p['estado']) ?>"><?= e($p['estado']) ?></span></td><td><?= euros($p['total']) ?></td><td><?= fecha($p['valido_hasta'], false) ?></td><td><?= $p['respuesta_medio'] ? e($p['respuesta_medio']) . ' · ' . fecha($p['respuesta_fecha']) : '—' ?></td></tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div></div>

  <div class="col-lg-4">
    <?php if ($destinos): ?>
    <div class="card mb-3 border-primary"><div class="card-body">
      <h2 class="h6">Cambiar estado</h2>
      <form method="post" action="<?= url('reparaciones/' . $rep['id'] . '/estado') ?>"><?= csrf_field() ?>
        <select name="estado" class="form-select mb-2" required>
          <?php foreach ($destinos as $d): ?><option value="<?= e($d['codigo']) ?>"><?= e($d['nombre']) ?></option><?php endforeach; ?>
        </select>
        <input name="observaciones" class="form-control mb-2" placeholder="Observaciones (opcional)">
        <button class="btn btn-primary w-100">Aplicar</button>
      </form>
      <p class="small text-muted mt-2 mb-0">Solo se muestran las transiciones permitidas para tu rol; el servidor las vuelve a comprobar.</p>
    </div></div>
    <?php endif; ?>

    <?php if ($puede('reparaciones.asignar')): ?>
    <div class="card mb-3"><div class="card-body">
      <h2 class="h6">Técnico</h2>
      <form method="post" action="<?= url('reparaciones/' . $rep['id'] . '/tecnico') ?>" class="d-flex gap-2"><?= csrf_field() ?>
        <select name="tecnico_id" class="form-select"><option value="">Sin asignar</option>
          <?php foreach ($tecnicos as $t): ?><option value="<?= (int) $t['id'] ?>" <?= (int) $rep['tecnico_id'] === (int) $t['id'] ? 'selected' : '' ?>><?= e($t['nombre']) ?></option><?php endforeach; ?>
        </select>
        <button class="btn btn-outline-primary">Asignar</button>
      </form>
    </div></div>
    <?php else: ?>
    <div class="card mb-3"><div class="card-body"><h2 class="h6">Técnico</h2><?= e($rep['tecnico_nombre'] ?? 'Sin asignar') ?></div></div>
    <?php endif; ?>

    <div class="card"><div class="card-body">
      <h2 class="h6">Historial</h2>
      <ul class="list-unstyled mb-0 small">
        <?php foreach ($historial as $h): ?>
          <li class="border-bottom py-2">
            <div><strong><?= e($h['nuevo']) ?></strong><?= $h['anterior'] && $h['anterior'] !== $h['nuevo'] ? ' <span class="text-muted">(desde ' . e($h['anterior']) . ')</span>' : '' ?></div>
            <div class="text-muted"><?= fecha($h['fecha']) ?> · <?= e($h['usuario'] ?? 'sistema') ?> · <?= e($h['medio']) ?></div>
            <?php if ($h['observaciones']): ?><div><?= e($h['observaciones']) ?></div><?php endif; ?>
          </li>
        <?php endforeach; ?>
      </ul>
    </div></div>
  </div>
</div>
