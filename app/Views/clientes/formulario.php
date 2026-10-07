<?php $editar = !empty($cliente['id']); $campo = function (string $n, string $etiqueta, string $tipo = 'text', bool $req = false) use ($cliente, $errores): string {
    return sprintf('<div class="col-md-6 mb-3"><label class="form-label">%s%s</label><input type="%s" name="%s" class="form-control %s" value="%s" %s><div class="invalid-feedback">%s</div></div>',
        e($etiqueta), $req ? ' *' : '', $tipo, $n, isset($errores[$n]) ? 'is-invalid' : '', e($cliente[$n] ?? ''), $req ? 'required' : '', e($errores[$n] ?? ''));
}; ?>
<h1 class="h3 mb-3"><?= $editar ? 'Editar cliente' : 'Nuevo cliente' ?></h1>
<form method="post" action="<?= url($editar ? 'clientes/' . $cliente['id'] : 'clientes') ?>" class="card"><div class="card-body">
  <?= csrf_field() ?>
  <div class="row">
    <?= $campo('nombre', 'Nombre o razón social', 'text', true) ?>
    <?= $campo('nif', 'NIF / CIF') ?>
    <?= $campo('telefono', 'Teléfono', 'tel', true) ?>
    <?= $campo('email', 'Email', 'email') ?>
    <?= $campo('direccion', 'Dirección') ?>
    <?= $campo('codigo', 'Código de cliente (opcional, p. ej. del ERP)') ?>
  </div>
  <button class="btn btn-primary">Guardar</button>
  <a class="btn btn-link" href="<?= url('clientes') ?>">Cancelar</a>
</div></form>
