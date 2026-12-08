<?php use App\Csrf;
$isEdit = $post !== null;
$action = $isEdit ? '/posts/' . (int)$post['id'] . '/update' : '/posts';
$v = static fn(string $k, string $d = ''): string => e((string)($values[$k] ?? $d));
$err = static fn(string $k): string => isset($errors[$k]) ? '<div class="invalid-feedback d-block">' . e($errors[$k]) . '</div>' : '';
$cls = static fn(string $k): string => isset($errors[$k]) ? ' is-invalid' : '';
?>
<h1 class="h3 mb-3"><?= e($title) ?></h1>
<form method="post" action="<?= e($action) ?>" enctype="multipart/form-data" class="card shadow-sm" novalidate>
  <div class="card-body p-4">
    <?= Csrf::field() ?>
    <div class="mb-3"><label class="form-label" for="title_f">Title</label>
      <input class="form-control<?= $cls('title') ?>" id="title_f" name="title" maxlength="150" value="<?= $v('title') ?>"><?= $err('title') ?></div>
    <div class="mb-3"><label class="form-label" for="excerpt">Excerpt (optional, shown on cards)</label>
      <input class="form-control<?= $cls('excerpt') ?>" id="excerpt" name="excerpt" maxlength="300" value="<?= $v('excerpt') ?>"><?= $err('excerpt') ?></div>
    <div class="mb-3"><label class="form-label" for="body">Body</label>
      <textarea class="form-control<?= $cls('body') ?>" id="body" name="body" rows="12"><?= $v('body') ?></textarea>
      <div class="form-text">Blank line = new paragraph. Use **bold** and *italic*. HTML is never executed.</div><?= $err('body') ?></div>
    <div class="row">
      <div class="col-md-6 mb-3"><label class="form-label" for="category_id">Category</label>
        <select class="form-select<?= $cls('category_id') ?>" id="category_id" name="category_id">
          <option value="">— none —</option>
          <?php foreach ($categories as $c): ?>
            <option value="<?= (int)$c['id'] ?>" <?= (string)($values['category_id'] ?? '') === (string)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
          <?php endforeach; ?>
        </select><?= $err('category_id') ?></div>
      <div class="col-md-6 mb-3"><label class="form-label" for="status">Status</label>
        <select class="form-select" id="status" name="status">
          <option value="draft" <?= ($values['status'] ?? 'draft') === 'draft' ? 'selected' : '' ?>>Draft</option>
          <option value="published" <?= ($values['status'] ?? '') === 'published' ? 'selected' : '' ?>>Published</option>
        </select><?= $err('status') ?></div>
    </div>
    <div class="mb-3"><span class="form-label d-block">Tags</span>
      <?php foreach ($tags as $t): ?>
        <div class="form-check form-check-inline">
          <input class="form-check-input" type="checkbox" name="tags[]" id="tag<?= (int)$t['id'] ?>" value="<?= (int)$t['id'] ?>" <?= in_array((int)$t['id'], $selectedTags, true) ? 'checked' : '' ?>>
          <label class="form-check-label" for="tag<?= (int)$t['id'] ?>">#<?= e($t['name']) ?></label>
        </div>
      <?php endforeach; ?>
    </div>
    <div class="mb-3"><label class="form-label" for="cover_image">Cover image (JPG/PNG/WebP/GIF, max 2 MB)</label>
      <input type="file" class="form-control<?= $cls('cover_image') ?>" id="cover_image" name="cover_image" accept="image/jpeg,image/png,image/webp,image/gif">
      <?= $err('cover_image') ?>
      <?php if ($isEdit && $post['cover_image']): ?><div class="mt-2"><img src="/uploads/<?= e($post['cover_image']) ?>" alt="" style="height:80px" class="img-thumbnail"> <span class="small text-muted">current cover</span></div><?php endif; ?>
    </div>
    <button class="btn btn-primary"><?= $isEdit ? 'Save changes' : 'Create post' ?></button>
    <a class="btn btn-link" href="/dashboard">Cancel</a>
  </div>
</form>
<?php if ($isEdit): ?>
<form method="post" action="/posts/<?= (int)$post['id'] ?>/delete" class="mt-3" onsubmit="return confirm('Delete this post and its comments?')">
  <?= Csrf::field() ?><button class="btn btn-outline-danger btn-sm">Delete post</button>
</form>
<?php endif; ?>
