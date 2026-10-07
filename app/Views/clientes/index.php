<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h3 mb-0">Clientes</h1>
  <?php if (\App\Core\Auth::tiene('clientes.editar')): ?><a class="btn btn-primary" href="<?= url('clientes/nuevo') ?>">Nuevo cliente</a><?php endif; ?>
</div>
<form class="row g-2 mb-3" method="get" action="<?= url('clientes') ?>">
  <div class="col-md-6"><input class="form-control" name="q" value="<?= e($q) ?>" placeholder="Nombre, teléfono, email, NIF o código"></div>
  <div class="col-md-2 d-grid"><button class="btn btn-outline-primary">Buscar</button></div>
</form>
<div class="table-responsive"><table class="table table-hover bg-white">
  <thead><tr><th>Nombre</th><th>Teléfono</th><th>Email</th><th>NIF</th><th>Código</th></tr></thead>
  <tbody>
  <?php if (!$clientes): ?><tr><td colspan="5" class="text-muted">Sin resultados.</td></tr><?php endif; ?>
  <?php foreach ($clientes as $c): ?>
    <tr><td><a href="<?= url('clientes/' . $c['id']) ?>"><?= e($c['nombre']) ?></a></td><td><?= e($c['telefono']) ?></td><td><?= e($c['email']) ?></td><td><?= e($c['nif']) ?></td><td><?= e($c['codigo']) ?></td></tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
