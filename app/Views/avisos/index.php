<?php $volver = url('avisos' . ($filtro === 'noleidos' ? '?filtro=noleidos' : '')); $pendientes = count(array_filter($avisos, function ($a) { return !$a['leido']; })); ?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
  <h1 class="h3 mb-0">Avisos</h1>
  <div class="d-flex gap-2 align-items-center">
    <div class="btn-group btn-group-sm" role="group">
      <a class="btn <?= $filtro === 'todos' ? 'btn-primary' : 'btn-outline-primary' ?>" href="<?= url('avisos') ?>">Todos</a>
      <a class="btn <?= $filtro === 'noleidos' ? 'btn-primary' : 'btn-outline-primary' ?>" href="<?= url('avisos?filtro=noleidos') ?>">No leídos<?= $filtro === 'todos' && $pendientes ? " ($pendientes)" : '' ?></a>
    </div>
    <form method="post" action="<?= url('avisos/todos/leer') ?>"><?= csrf_field() ?><input type="hidden" name="volver" value="<?= e($volver) ?>"><button class="btn btn-outline-secondary btn-sm" <?= $pendientes ? '' : 'disabled' ?>>Marcar todos como leídos</button></form>
  </div>
</div>
<div class="card"><div class="list-group list-group-flush">
  <?php if (!$avisos): ?><div class="list-group-item text-muted">No hay avisos<?= $filtro === 'noleidos' ? ' sin leer' : '' ?>.</div><?php endif; ?>
  <?php foreach ($avisos as $a): ?>
    <div class="list-group-item d-flex justify-content-between align-items-center gap-3 <?= $a['leido'] ? '' : 'bg-light' ?>">
      <div class="d-flex align-items-start gap-2">
        <span class="mt-2 rounded-circle d-inline-block <?= $a['leido'] ? 'bg-secondary-subtle' : 'bg-primary' ?>" style="width:.6rem;height:.6rem" title="<?= $a['leido'] ? 'Leído' : 'No leído' ?>"></span>
        <div>
          <div class="<?= $a['leido'] ? 'text-muted' : 'fw-semibold' ?>"><?= $a['reparacion_id'] ? '<a href="' . url('reparaciones/' . $a['reparacion_id']) . '">' . e($a['codigo']) . '</a> · ' : '' ?><?= e($a['mensaje']) ?></div>
          <small class="text-muted"><?= fecha($a['creado_en']) ?></small>
        </div>
      </div>
      <form method="post" action="<?= url('avisos/' . $a['id'] . ($a['leido'] ? '/noleido' : '/leer')) ?>"><?= csrf_field() ?><input type="hidden" name="volver" value="<?= e($volver) ?>">
        <button class="btn btn-sm <?= $a['leido'] ? 'btn-outline-secondary' : 'btn-outline-primary' ?>" title="<?= $a['leido'] ? 'Volver a marcar como no leído' : 'Marcar como leído' ?>"><?= $a['leido'] ? 'Marcar no leído' : 'Marcar leído' ?></button>
      </form>
    </div>
  <?php endforeach; ?>
</div></div>
<p class="small text-muted mt-2">Los avisos de la campanita se marcan como leídos automáticamente al abrirla; desde aquí puedes volver a marcarlos como no leídos para que no se te olviden.</p>
