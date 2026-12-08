<?php
$qs = static fn(int $page): string => '?' . http_build_query(array_filter($filters + ['page' => $page], static fn($v) => $v !== '' && $v !== null));
?>
<?php if (!$result['items']): ?>
  <div class="alert alert-info">No posts match your search.</div>
<?php endif; ?>
<div class="row g-4">
<?php foreach ($result['items'] as $post): ?>
  <div class="col-12 col-md-6 col-lg-4">
    <article class="card h-100 shadow-sm">
      <?php if ($post['cover_image']): ?>
        <img src="/uploads/<?= e($post['cover_image']) ?>" class="card-img-top post-cover" alt="">
      <?php else: ?>
        <div class="card-img-top post-cover placeholder-cover"></div>
      <?php endif; ?>
      <div class="card-body d-flex flex-column">
        <?php if ($post['category_name']): ?>
          <a class="badge text-bg-primary align-self-start text-decoration-none mb-2" href="/?category=<?= e($post['category_slug']) ?>"><?= e($post['category_name']) ?></a>
        <?php endif; ?>
        <h2 class="h5"><a class="text-decoration-none stretched-link" href="/post/<?= e($post['slug']) ?>"><?= e($post['title']) ?></a></h2>
        <p class="card-text text-muted flex-grow-1"><?= e($post['excerpt'] ?: mb_substr(strip_tags($post['body']), 0, 120) . '…') ?></p>
        <small class="text-muted">by <?= e($post['author_name']) ?> · <?= e(substr($post['created_at'], 0, 10)) ?> · 💬 <?= (int)$post['comment_count'] ?></small>
      </div>
    </article>
  </div>
<?php endforeach; ?>
</div>
<?php if ($result['pages'] > 1): ?>
  <nav class="mt-4" aria-label="Pagination"><ul class="pagination justify-content-center flex-wrap">
    <?php for ($i = 1; $i <= $result['pages']; $i++): ?>
      <li class="page-item <?= $i === $result['page'] ? 'active' : '' ?>"><a class="page-link" href="/<?= e($qs($i)) ?>"><?= $i ?></a></li>
    <?php endfor; ?>
  </ul></nav>
<?php endif; ?>
