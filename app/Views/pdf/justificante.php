<?php /** @var array $rep @var array $presupuesto|null @var int $minutos */ ?>
<table class="datos">
  <tr><td class="k">Cliente</td><td><?= e($rep['cliente_nombre']) ?> · <?= e($rep['cliente_telefono']) ?></td></tr>
  <tr><td class="k">Reparación</td><td><?= e($rep['codigo']) ?></td></tr>
  <tr><td class="k">Equipo</td><td><?= e(trim($rep['equipo_tipo'] . ' ' . $rep['equipo_marca'] . ' ' . $rep['equipo_modelo'])) ?><?= $rep['equipo_serie'] ? ' (S/N ' . e($rep['equipo_serie']) . ')' : '' ?></td></tr>
  <tr><td class="k">Entrada / entrega</td><td><?= fecha($rep['fecha_entrada']) ?> → <?= fecha($rep['fecha_entrega'] ?: date('Y-m-d H:i:s')) ?></td></tr>
  <tr><td class="k">Avería</td><td><?= nl2br(e($rep['problema'])) ?></td></tr>
  <?php if (!empty($rep['diagnostico'])): ?><tr><td class="k">Diagnóstico y trabajo realizado</td><td><?= nl2br(e($rep['diagnostico'])) ?></td></tr><?php endif; ?>
  <tr><td class="k">Tiempo de intervención</td><td><?= intdiv($minutos, 60) ?> h <?= $minutos % 60 ?> min</td></tr>
  <?php if ($presupuesto): ?><tr><td class="k">Presupuesto aceptado</td><td><?= e($presupuesto['numero']) ?> · <?= euros($presupuesto['total']) ?> (IVA incl.)</td></tr><?php endif; ?>
  <tr><td class="k">Resultado</td><td><?= $rep['estado_codigo'] === 'ABANDONADO' ? 'Equipo abandonado' : ($presupuesto || $rep['garantia'] ? 'Equipo reparado' : 'Equipo devuelto sin reparar') ?></td></tr>
</table>
<p class="peq" style="margin-top:5mm">El cliente declara recibir el equipo descrito con los accesorios indicados en la hoja de consentimiento. Garantía de 3 meses sobre la mano de obra realizada.</p>
<table class="firma"><tr><td>Recibí: firma del cliente</td><td>Entregó: <?= e($empresa['nombre']) ?></td></tr></table>
