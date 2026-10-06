<h1 class="h3 mb-3"><?= $p ? 'Modificar presupuesto ' . e($p['numero']) : 'Nuevo presupuesto' ?> <small class="text-muted fs-6"><?= e($rep['codigo']) ?> · <?= e($rep['cliente_nombre']) ?></small></h1>
<form method="post" action="<?= $p ? url('presupuestos/' . $p['id'] . '/actualizar') : url('reparaciones/' . $rep['id'] . '/presupuestos') ?>" class="card" id="form-presupuesto" data-iva="<?= e($ivaPct) ?>" data-lineas='<?= e(json_encode(array_map(function ($l) { return ['tipo' => $l['tipo'], 'concepto' => $l['concepto'], 'cantidad' => $l['cantidad'], 'precio_unitario' => $l['precio_unitario']]; }, $lineas), JSON_UNESCAPED_UNICODE)) ?>'><div class="card-body">
  <?= csrf_field() ?>
  <table class="table align-middle" id="lineas">
    <thead><tr><th style="width:130px">Tipo</th><th>Concepto</th><th style="width:100px">Cantidad</th><th style="width:130px">Precio (€)</th><th style="width:120px" class="text-end">Importe</th><th style="width:40px"></th></tr></thead>
    <tbody></tbody>
    <tfoot>
      <tr><td colspan="4" class="text-end">Base imponible</td><td class="text-end" id="base">0,00 €</td><td></td></tr>
      <tr><td colspan="4" class="text-end">IVA <?= e($ivaPct) ?> %</td><td class="text-end" id="iva">0,00 €</td><td></td></tr>
      <tr class="fw-bold"><td colspan="4" class="text-end">Total</td><td class="text-end" id="total">0,00 €</td><td></td></tr>
    </tfoot>
  </table>
  <button type="button" class="btn btn-outline-secondary btn-sm mb-3" id="add-linea">+ Añadir línea</button>
  <p class="small text-muted">Los totales se muestran en pantalla como ayuda; el importe definitivo se calcula en el servidor.</p>
  <button class="btn btn-primary"><?= $p ? 'Guardar cambios' : 'Crear presupuesto' ?></button>
  <a class="btn btn-link" href="<?= $p ? url('presupuestos/' . $p['id']) : url('reparaciones/' . $rep['id']) ?>">Cancelar</a>
</div></form>
<template id="tpl-linea">
  <tr>
    <td><select name="lineas[__i__][tipo]" class="form-select form-select-sm"><option value="pieza">Pieza</option><option value="mano_obra">Mano de obra</option><option value="otro">Otro</option></select></td>
    <td><input name="lineas[__i__][concepto]" class="form-control form-control-sm" required></td>
    <td><input name="lineas[__i__][cantidad]" type="number" step="0.01" min="0.01" value="1" class="form-control form-control-sm cantidad" required></td>
    <td><input name="lineas[__i__][precio_unitario]" type="number" step="0.01" min="0" value="0" class="form-control form-control-sm precio" required></td>
    <td class="text-end importe">0,00 €</td>
    <td><button type="button" class="btn btn-sm btn-outline-danger quitar" title="Quitar">×</button></td>
  </tr>
</template>
