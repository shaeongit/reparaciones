<h1 class="h3 mb-3">Configuración</h1>
<form method="post" action="<?= url('configuracion') ?>" class="card"><div class="card-body"><?= csrf_field() ?>
  <?php foreach ($parametros as $clave => $p): ?>
    <div class="row mb-3">
      <label class="col-md-4 col-form-label" for="<?= e($clave) ?>"><?= e($p['descripcion']) ?><br><small class="text-muted"><code><?= e($clave) ?></code> · por defecto: <?= e(mb_strimwidth($p['por_defecto'], 0, 40, '…')) ?></small></label>
      <div class="col-md-8">
        <?php if ($p['tipo'] === 'texto_largo'): ?>
          <textarea class="form-control <?= isset($errores[$clave]) ? 'is-invalid' : '' ?>" id="<?= e($clave) ?>" name="<?= e($clave) ?>" rows="3"><?= e($p['valor']) ?></textarea>
        <?php else: ?>
          <input class="form-control <?= isset($errores[$clave]) ? 'is-invalid' : '' ?>" id="<?= e($clave) ?>" name="<?= e($clave) ?>" type="<?= $p['tipo'] === 'numero' ? 'number' : ($p['tipo'] === 'email' ? 'email' : 'text') ?>" <?= $p['tipo'] === 'numero' ? 'min="0" step="any"' : '' ?> value="<?= e($p['valor']) ?>">
        <?php endif; ?>
        <?php if (isset($errores[$clave])): ?><div class="invalid-feedback"><?= e($errores[$clave]) ?></div><?php endif; ?>
      </div>
    </div>
  <?php endforeach; ?>
  <button class="btn btn-primary">Guardar</button>
</div></form>
