<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h3 mb-0">Reparaciones <small class="text-muted fs-6">(<?= (int) $total ?>)</small></h1>
</div>
<form class="row g-2 mb-3 align-items-end" method="get" action="<?= url('reparaciones') ?>">
  <div class="col-md-3"><label class="form-label small mb-0">Buscar</label><input class="form-control form-control-sm" name="q" value="<?= e($filtros['q']) ?>" placeholder="Código, cliente, marca, modelo o nº de serie"></div>
  <div class="col-md-2"><label class="form-label small mb-0">Estado</label>
    <select class="form-select form-select-sm" name="estado"><option value="">Todos</option>
      <?php foreach ($estados as $s): ?><option value="<?= e($s['codigo']) ?>" <?= $filtros['estado'] === $s['codigo'] ? 'selected' : '' ?>><?= e($s['nombre']) ?></option><?php endforeach; ?>
    </select></div>
  <?php if (\App\Core\Auth::rol() !== 'tecnico'): ?>
  <div class="col-md-2"><label class="form-label small mb-0">Técnico</label>
    <select class="form-select form-select-sm" name="tecnico_id"><option value="">Todos</option>
      <?php foreach ($tecnicos as $t): ?><option value="<?= (int) $t['id'] ?>" <?= (int) $filtros['tecnico_id'] === (int) $t['id'] ? 'selected' : '' ?>><?= e($t['nombre']) ?></option><?php endforeach; ?>
    </select></div>
  <?php else: ?><input type="hidden" name="tecnico_id" value="<?= (int) $filtros['tecnico_id'] ?>"><?php endif; ?>
  <div class="col-md-1"><label class="form-label small mb-0">Tipo</label>
    <select class="form-select form-select-sm" name="tipo"><option value="">Todos</option>
      <?php foreach ($tipos as $t): ?><option value="<?= e($t) ?>" <?= $filtros['tipo'] === $t ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?>
    </select></div>
  <div class="col-md-1"><label class="form-label small mb-0">Desde</label><input type="date" class="form-control form-control-sm" name="desde" value="<?= e($filtros['desde']) ?>"></div>
  <div class="col-md-1"><label class="form-label small mb-0">Hasta</label><input type="date" class="form-control form-control-sm" name="hasta" value="<?= e($filtros['hasta']) ?>"></div>
  <div class="col-md-1"><div class="form-check small"><input class="form-check-input" type="checkbox" name="abiertas" value="1" id="abiertas" <?= $filtros['abiertas'] ? 'checked' : '' ?>><label class="form-check-label" for="abiertas">Solo abiertas</label></div></div>
  <div class="col-md-1 d-grid"><button class="btn btn-primary btn-sm">Filtrar</button></div>
  <div class="col-auto"><a class="btn btn-link btn-sm" href="<?= url('reparaciones?limpiar=1') ?>">Limpiar</a></div>
  <input type="hidden" name="orden" value="<?= e($filtros['orden']) ?>"><input type="hidden" name="dir" value="<?= e($filtros['dir']) ?>">
</form>
<?php
$ordenar = function (string $campo, string $texto) use ($filtros): string {
    $activo = $filtros['orden'] === $campo || ($filtros['orden'] === '' && $campo === 'fecha_entrada');
    $dir = ($activo && $filtros['dir'] !== 'asc') ? 'asc' : 'desc';
    $flecha = $activo ? ($filtros['dir'] === 'asc' ? ' ▲' : ' ▼') : '';
    return '<a class="text-decoration-none text-dark" href="' . url('reparaciones?orden=' . $campo . '&dir=' . $dir) . '">' . e($texto) . $flecha . '</a>';
};
$cabeceras = [$ordenar('codigo', 'Código'), $ordenar('cliente', 'Cliente'), 'Equipo', $ordenar('estado', 'Estado'), 'Técnico', $ordenar('fecha_entrada', 'Entrada')];
require BASE_PATH . '/app/Views/reparaciones/_tabla.php';
if ($paginas > 1): ?>
<nav><ul class="pagination pagination-sm">
  <?php for ($i = 1; $i <= $paginas; $i++): ?><li class="page-item <?= $i === $pagina ? 'active' : '' ?>"><a class="page-link" href="<?= url('reparaciones?pagina=' . $i) ?>"><?= $i ?></a></li><?php endfor; ?>
</ul></nav>
<?php endif; ?>
