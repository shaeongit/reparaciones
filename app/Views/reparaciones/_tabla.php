<div class="table-responsive">
<table class="table table-hover bg-white align-middle">
  <?php $cab = $cabeceras ?? ['Código', 'Cliente', 'Equipo', 'Estado', 'Técnico', 'Entrada']; ?>
  <thead><tr><?php foreach ($cab as $c): ?><th><?= $c ?></th><?php endforeach; ?></tr></thead>
  <tbody>
  <?php if (!$reparaciones): ?><tr><td colspan="6" class="text-muted">No hay reparaciones.</td></tr><?php endif; ?>
  <?php foreach ($reparaciones as $r): ?>
    <tr>
      <td><a href="<?= url('reparaciones/' . $r['id']) ?>"><?= e($r['codigo']) ?></a></td>
      <td><?= e($r['cliente_nombre']) ?></td>
      <td><?= e(trim($r['equipo_tipo'] . ' ' . $r['equipo_marca'] . ' ' . $r['equipo_modelo'])) ?></td>
      <td><span class="badge estado-<?= e($r['estado_codigo']) ?>"><?= e($r['estado_nombre']) ?></span></td>
      <td><?= e($r['tecnico_nombre'] ?? '—') ?></td>
      <td><?= fecha($r['fecha_entrada']) ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
