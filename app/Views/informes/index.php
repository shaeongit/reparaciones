<?php $qs = 'desde=' . e($desde) . '&hasta=' . e($hasta); ?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
  <h1 class="h3 mb-0">Informes</h1>
  <form class="d-flex gap-2 align-items-center" method="get" action="<?= url('informes') ?>">
    <input type="date" name="desde" class="form-control form-control-sm" value="<?= e($desde) ?>"> <span>a</span>
    <input type="date" name="hasta" class="form-control form-control-sm" value="<?= e($hasta) ?>">
    <button class="btn btn-sm btn-primary">Aplicar</button>
  </form>
</div>
<p class="small text-muted">Periodo por fecha de entrada de la reparación. Exportar CSV:
  <a href="<?= url('informes/csv/reparaciones?' . $qs) ?>">reparaciones</a> ·
  <a href="<?= url('informes/csv/presupuestos?' . $qs) ?>">presupuestos</a> ·
  <a href="<?= url('informes/csv/clientes') ?>">clientes</a></p>

<div class="row g-3 mb-3">
  <?php $kpis = [
    ['Reparaciones', (int) $resumen['total']], ['Entregadas', (int) $resumen['entregadas']],
    ['Días medios hasta entrega', $resumen['dias_medios'] ?? '—'], ['En garantía', (int) $resumen['garantia']],
    ['Presupuestos', (int) $presupuestos['total']], ['Aprobados', (int) $presupuestos['aprobados'] . ($presupuestos['total'] ? ' (' . round(100 * $presupuestos['aprobados'] / $presupuestos['total']) . ' %)' : '')],
    ['Importe aprobado', euros($presupuestos['importe_aprobado'])], ['Presupuesto medio', $presupuestos['importe_medio'] !== null ? euros($presupuestos['importe_medio']) : '—'],
  ]; ?>
  <?php foreach ($kpis as [$t, $v]): ?><div class="col-6 col-md-3"><div class="card h-100"><div class="card-body text-center"><div class="h4 mb-0"><?= e((string) $v) ?></div><div class="small text-muted"><?= e($t) ?></div></div></div></div><?php endforeach; ?>
</div>

<div class="row g-3">
  <div class="col-lg-6"><div class="card h-100"><div class="card-body">
    <h2 class="h6">Por estado actual</h2>
    <canvas id="grafico-estados" height="140" data-grafico='<?= e(json_encode($grafico, JSON_UNESCAPED_UNICODE)) ?>'></canvas>
  </div></div></div>
  <div class="col-lg-6"><div class="card h-100"><div class="card-body">
    <h2 class="h6">Por técnico</h2>
    <table class="table table-sm mb-0"><thead><tr><th>Técnico</th><th class="text-end">Reparaciones</th><th class="text-end">Cerradas</th><th class="text-end">Días medios</th><th class="text-end">Horas intervención</th></tr></thead><tbody>
      <?php foreach ($porTecnico as $t): ?><tr><td><?= e($t['tecnico']) ?></td><td class="text-end"><?= (int) $t['total'] ?></td><td class="text-end"><?= (int) $t['cerradas'] ?></td><td class="text-end"><?= $t['dias_medios'] ?? '—' ?></td><td class="text-end"><?= round($t['minutos'] / 60, 1) ?></td></tr><?php endforeach; ?>
    </tbody></table>
  </div></div></div>
  <div class="col-lg-6"><div class="card h-100"><div class="card-body">
    <h2 class="h6">Por tipo de equipo</h2>
    <table class="table table-sm mb-0"><thead><tr><th>Tipo</th><th class="text-end">Reparaciones</th><th class="text-end">Días medios</th></tr></thead><tbody>
      <?php foreach ($porTipo as $t): ?><tr><td><?= e($t['tipo']) ?></td><td class="text-end"><?= (int) $t['total'] ?></td><td class="text-end"><?= $t['dias_medios'] ?? '—' ?></td></tr><?php endforeach; ?>
    </tbody></table>
  </div></div></div>
  <div class="col-lg-6"><div class="card h-100"><div class="card-body">
    <h2 class="h6">Por mes</h2>
    <table class="table table-sm mb-0"><thead><tr><th>Mes</th><th class="text-end">Entradas</th><th class="text-end">Entregadas</th></tr></thead><tbody>
      <?php foreach ($porMes as $m): ?><tr><td><?= e($m['mes']) ?></td><td class="text-end"><?= (int) $m['entradas'] ?></td><td class="text-end"><?= (int) $m['entregadas'] ?></td></tr><?php endforeach; ?>
    </tbody></table>
  </div></div></div>
</div>
