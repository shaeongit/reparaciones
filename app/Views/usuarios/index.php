<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h3 mb-0">Usuarios</h1>
  <a class="btn btn-primary" href="<?= url('usuarios/nuevo') ?>">Nuevo usuario</a>
</div>
<div class="table-responsive"><table class="table table-hover bg-white">
  <thead><tr><th>Nombre</th><th>Email</th><th>Rol</th><th>Activo</th><th>Alta</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($usuarios as $u): ?>
    <tr><td><?= e($u['nombre']) ?></td><td><?= e($u['email']) ?></td><td><?= e($u['rol']) ?></td><td><?= $u['activo'] ? 'Sí' : '<span class="text-danger">No</span>' ?></td><td><?= fecha($u['creado_en'], false) ?></td><td class="text-end"><a class="btn btn-sm btn-outline-primary" href="<?= url('usuarios/' . $u['id'] . '/editar') ?>">Editar</a></td></tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
