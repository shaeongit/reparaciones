<?php /** @var array $p @var array $rep @var array $lineas */ ?>
<table class="datos">
  <tr><td class="k">Cliente</td><td><?= e($rep['cliente_nombre']) ?> · <?= e($rep['cliente_telefono']) ?></td></tr>
  <tr><td class="k">Reparación</td><td><?= e($rep['codigo']) ?> · <?= e(trim($rep['equipo_tipo'] . ' ' . $rep['equipo_marca'] . ' ' . $rep['equipo_modelo'])) ?><?= $rep['equipo_serie'] ? ' (S/N ' . e($rep['equipo_serie']) . ')' : '' ?></td></tr>
  <tr><td class="k">Fecha / validez</td><td><?= fecha($p['creado_en'], false) ?> · válido hasta el <?= fecha($p['valido_hasta'], false) ?></td></tr>
  <?php if (!empty($rep['diagnostico'])): ?><tr><td class="k">Diagnóstico</td><td><?= nl2br(e($rep['diagnostico'])) ?></td></tr><?php endif; ?>
</table>
<table class="lineas">
  <thead><tr><th>Concepto</th><th>Tipo</th><th class="num">Cantidad</th><th class="num">Precio</th><th class="num">Importe</th></tr></thead>
  <tbody>
  <?php foreach ($lineas as $l): ?>
    <tr><td><?= e($l['concepto']) ?></td><td><?= e(str_replace('_', ' ', $l['tipo'])) ?></td><td class="num"><?= number_format((float) $l['cantidad'], 2, ',', '.') ?></td><td class="num"><?= euros($l['precio_unitario']) ?></td><td class="num"><?= euros((float) $l['cantidad'] * (float) $l['precio_unitario']) ?></td></tr>
  <?php endforeach; ?>
  </tbody>
  <tfoot>
    <tr><td colspan="4" class="num">Base imponible</td><td class="num"><?= euros($p['base']) ?></td></tr>
    <tr><td colspan="4" class="num">IVA <?= number_format((float) $p['iva_pct'], 0) ?> %</td><td class="num"><?= euros((float) $p['total'] - (float) $p['base']) ?></td></tr>
    <tr><td colspan="4" class="num"><strong>Total</strong></td><td class="num"><strong><?= euros($p['total']) ?></strong></td></tr>
  </tfoot>
</table>
<p class="peq" style="margin-top:6mm">Estado del presupuesto: <strong><?= e($p['estado']) ?></strong><?= $p['respuesta_medio'] ? ' · respuesta por ' . e($p['respuesta_medio']) . ' el ' . fecha($p['respuesta_fecha']) : '' ?>.
Precios con IVA incluido en el total. Las piezas sustituidas quedan a disposición del cliente durante 15 días.</p>
