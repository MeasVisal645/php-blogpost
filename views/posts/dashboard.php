<?php use App\Csrf; ?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
  <h1 class="h3 mb-0">Dashboard</h1>
  <a class="btn btn-primary" href="/posts/create">+ New post</a>
</div>
<form method="get" class="mb-3"><input type="search" class="form-control" name="q" placeholder="Filter my posts…" value="<?= e($q) ?>"></form>
<div class="card shadow-sm"><div class="table-responsive">
<table class="table table-hover align-middle mb-0">
  <thead><tr><th>Title</th><th>Author</th><th>Category</th><th>Status</th><th>Date</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($result['items'] as $p): ?>
    <tr>
      <td><a href="/post/<?= e($p['slug']) ?>"><?= e($p['title']) ?></a></td>
      <td><?= e($p['author_name']) ?></td>
      <td><?= e($p['category_name'] ?? '—') ?></td>
      <td><span class="badge text-bg-<?= $p['status'] === 'published' ? 'success' : 'secondary' ?>"><?= e($p['status']) ?></span></td>
      <td><?= e(substr($p['created_at'], 0, 10)) ?></td>
      <td class="text-end text-nowrap">
        <a class="btn btn-sm btn-outline-primary" href="/posts/<?= (int)$p['id'] ?>/edit">Edit</a>
        <form class="d-inline" method="post" action="/posts/<?= (int)$p['id'] ?>/delete" onsubmit="return confirm('Delete this post?')">
          <?= Csrf::field() ?><button class="btn btn-sm btn-outline-danger">Delete</button></form>
      </td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$result['items']): ?><tr><td colspan="6" class="text-center text-muted py-4">No posts yet.</td></tr><?php endif; ?>
  </tbody>
</table></div></div>
<?php if ($result['pages'] > 1): ?>
  <ul class="pagination mt-3">
    <?php for ($i = 1; $i <= $result['pages']; $i++): ?>
      <li class="page-item <?= $i === $result['page'] ? 'active' : '' ?>"><a class="page-link" href="/dashboard?page=<?= $i ?>&amp;q=<?= e(urlencode($q)) ?>"><?= $i ?></a></li>
    <?php endfor; ?>
  </ul>
<?php endif; ?>
