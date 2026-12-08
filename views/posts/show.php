<?php use App\{Csrf, Post, Text}; ?>
<article class="card shadow-sm mb-4">
  <?php if ($post['cover_image']): ?>
    <img src="/uploads/<?= e($post['cover_image']) ?>" class="card-img-top post-cover-lg" alt="">
  <?php endif; ?>
  <div class="card-body p-4">
    <?php if ($post['status'] === 'draft'): ?><span class="badge text-bg-warning mb-2">Draft — only you can see this</span><?php endif; ?>
    <h1 class="h2"><?= e($post['title']) ?></h1>
    <p class="text-muted small">
      by <?= e($post['author_name']) ?> · <?= e(substr($post['created_at'], 0, 10)) ?>
      <?php if ($post['category_name']): ?> · <a href="/?category=<?= e($post['category_slug']) ?>"><?= e($post['category_name']) ?></a><?php endif; ?>
    </p>
    <div class="post-body"><?= Text::render($post['body']) /* escaped inside Text::render */ ?></div>
    <div class="mt-3">
      <?php foreach ($tags as $t): ?>
        <a class="badge rounded-pill text-bg-light border text-decoration-none" href="/?tag=<?= e($t['slug']) ?>">#<?= e($t['name']) ?></a>
      <?php endforeach; ?>
    </div>
    <?php if (Post::canEdit($user, $post)): ?>
      <div class="mt-4 d-flex gap-2">
        <a class="btn btn-outline-primary btn-sm" href="/posts/<?= (int)$post['id'] ?>/edit">Edit</a>
      </div>
    <?php endif; ?>
  </div>
</article>

<section id="comments" class="card shadow-sm">
  <div class="card-body p-4">
    <h2 class="h5 mb-3">Comments (<span id="comment-count"><?= count($comments) ?></span>)</h2>
    <div id="comment-list">
      <?php foreach ($comments as $c): ?>
        <?= view('comments/_item', ['c' => $c, 'post' => $post, 'user' => $user], false) ?>
      <?php endforeach; ?>
      <p id="no-comments" class="text-muted <?= $comments ? 'd-none' : '' ?>">Be the first to comment.</p>
    </div>
    <?php if ($post['status'] === 'published'): ?>
      <?php if ($user): ?>
        <form id="comment-form" method="post" action="/posts/<?= (int)$post['id'] ?>/comments" class="mt-3" novalidate>
          <?= Csrf::field() ?>
          <label for="body" class="form-label">Add a comment</label>
          <textarea class="form-control" id="body" name="body" rows="3" maxlength="1000"></textarea>
          <div class="invalid-feedback" id="comment-error"></div>
          <button class="btn btn-primary mt-2">Post comment</button>
        </form>
      <?php else: ?>
        <p class="mt-3 mb-0"><a href="/login">Log in</a> or <a href="/register">register</a> to comment.</p>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</section>
