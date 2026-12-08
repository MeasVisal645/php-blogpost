<?php use App\Csrf; ?>
<h1 class="h3 mb-4">Administration</h1>
<div class="row g-4">
<?php foreach (['categories' => $categories, 'tags' => $tags] as $table => $rows): ?>
  <div class="col-md-6">
    <div class="card shadow-sm h-100"><div class="card-body">
      <h2 class="h5 text-capitalize"><?= e($table) ?></h2>
      <form method="post" action="/admin/<?= e($table) ?>" class="input-group mb-3"><?= Csrf::field() ?>
        <input class="form-control" name="name" placeholder="New <?= e(rtrim($table, 's')) ?> name" required maxlength="40">
        <button class="btn btn-primary">Add</button></form>
      <ul class="list-group">
        <?php foreach ($rows as $r): ?>
          <li class="list-group-item d-flex justify-content-between align-items-center"><?= e($r['name']) ?>
            <form method="post" action="/admin/<?= e($table) ?>/<?= (int)$r['id'] ?>/delete" onsubmit="return confirm('Delete?')"><?= Csrf::field() ?>
              <button class="btn btn-sm btn-outline-danger">✕</button></form></li>
        <?php endforeach; ?>
      </ul>
    </div></div>
  </div>
<?php endforeach; ?>
  <div class="col-12">
    <div class="card shadow-sm"><div class="card-body">
      <h2 class="h5">Users</h2>
      <div class="table-responsive"><table class="table align-middle mb-0">
        <thead><tr><th>Name</th><th>Email</th><th>Role</th></tr></thead><tbody>
        <?php foreach ($users as $u): ?>
          <tr><td><?= e($u['name']) ?></td><td><?= e($u['email']) ?></td><td>
            <form method="post" action="/admin/users/<?= (int)$u['id'] ?>/role" class="d-flex gap-2"><?= Csrf::field() ?>
              <select name="role" class="form-select form-select-sm w-auto">
                <?php foreach (['reader', 'author', 'admin'] as $r): ?>
                  <option <?= $u['role'] === $r ? 'selected' : '' ?>><?= $r ?></option>
                <?php endforeach; ?>
              </select><button class="btn btn-sm btn-outline-primary">Save</button></form></td></tr>
        <?php endforeach; ?>
        </tbody></table></div>
    </div></div>
  </div>
</div>
