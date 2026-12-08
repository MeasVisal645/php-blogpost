<?php use App\Csrf;
$field = static function (string $name, string $label, string $type = 'text') use ($errors, $old): string {
    $val = $type === 'password' ? '' : e($old[$name] ?? '');
    $err = isset($errors[$name]) ? '<div class="invalid-feedback">' . e($errors[$name]) . '</div>' : '';
    $cls = isset($errors[$name]) ? ' is-invalid' : '';
    return "<div class=\"mb-3\"><label class=\"form-label\" for=\"{$name}\">{$label}</label>"
         . "<input type=\"{$type}\" class=\"form-control{$cls}\" id=\"{$name}\" name=\"{$name}\" value=\"{$val}\">{$err}</div>";
};
?>
<div class="row justify-content-center"><div class="col-md-7 col-lg-5">
  <div class="card shadow-sm"><div class="card-body p-4">
    <h1 class="h3 mb-3">Create an account</h1>
    <form method="post" action="/register" novalidate>
      <?= Csrf::field() ?>
      <?= $field('name', 'Name') ?>
      <?= $field('email', 'Email', 'email') ?>
      <?= $field('password', 'Password (min 8 characters)', 'password') ?>
      <?= $field('password_confirm', 'Confirm password', 'password') ?>
      <div class="mb-3">
        <label class="form-label" for="role">I want to…</label>
        <select class="form-select<?= isset($errors['role']) ? ' is-invalid' : '' ?>" id="role" name="role">
          <option value="reader" <?= ($old['role'] ?? '') === 'reader' ? 'selected' : '' ?>>Read and comment</option>
          <option value="author" <?= ($old['role'] ?? '') === 'author' ? 'selected' : '' ?>>Write posts (author)</option>
        </select>
      </div>
      <button class="btn btn-primary w-100">Register</button>
    </form>
  </div></div>
</div></div>
