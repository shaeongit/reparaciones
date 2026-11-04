<?php /** @var array $rep @var string $qr */ ?>
<table style="width:100%"><tr>
<td style="width:78%">
<h2>Cliente</h2>
<table class="datos">
  <tr><td class="k">Nombre</td><td><?= e($rep['cliente_nombre']) ?></td></tr>
  <tr><td class="k">Teléfono / email</td><td><?= e($rep['cliente_telefono']) ?><?= $rep['cliente_email'] ? ' · ' . e($rep['cliente_email']) : '' ?></td></tr>
</table>
<h2>Equipo</h2>
<table class="datos">
  <tr><td class="k">Equipo</td><td><?= e(trim($rep['equipo_tipo'] . ' ' . $rep['equipo_marca'] . ' ' . $rep['equipo_modelo'])) ?></td></tr>
  <tr><td class="k">Número de serie</td><td><?= e($rep['equipo_serie'] ?: '—') ?></td></tr>
  <tr><td class="k">Accesorios entregados</td><td><?= e($rep['accesorios'] ?: 'Ninguno') ?></td></tr>
  <tr><td class="k">Fecha de entrada</td><td><?= fecha($rep['fecha_entrada']) ?></td></tr>
  <tr><td class="k">En garantía</td><td><?= $rep['garantia'] ? 'Sí' : 'No' ?></td></tr>
</table>
</td>
<td style="width:22%; text-align:center; vertical-align:top"><?= $qr ?><div class="peq"><?= e($rep['codigo']) ?></div></td>
</tr></table>
<h2>Avería descrita por el cliente</h2>
<p><?= nl2br(e($rep['problema'])) ?></p>
<h2>Condiciones del servicio</h2>
<p class="peq"><?= nl2br(e(\App\Models\Parametro::get('texto_consentimiento'))) ?></p>
<h2>Protección de datos</h2>
<p class="peq"><?= nl2br(e(\App\Models\Parametro::get('texto_rgpd'))) ?></p>
<table class="firma"><tr><td>Firma del cliente</td><td>Por <?= e($empresa['nombre']) ?></td></tr></table>
