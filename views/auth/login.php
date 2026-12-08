<?php use App\Csrf; ?>
<div class="row justify-content-center"><div class="col-md-6 col-lg-5">
  <div class="card shadow-sm"><div class="card-body p-4">
    <h1 class="h3 mb-3">Log in</h1>
    <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
    <form method="post" action="/login" novalidate>
      <?= Csrf::field() ?>
      <div class="mb-3"><label class="form-label" for="email">Email</label>
        <input type="email" class="form-control" id="email" name="email" value="<?= e($old['email'] ?? '') ?>" required></div>
      <div class="mb-3"><label class="form-label" for="password">Password</label>
        <input type="password" class="form-control" id="password" name="password" required></div>
      <button class="btn btn-primary w-100">Log in</button>
    </form>
    <p class="mt-3 mb-0 small">No account? <a href="/register">Register</a></p>
  </div></div>
</div></div>
