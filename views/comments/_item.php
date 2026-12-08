<?php use App\{Comment, Csrf}; ?>
<div class="border-bottom py-2 comment-item">
  <div class="d-flex justify-content-between">
    <strong><?= e($c['author_name']) ?></strong>
    <small class="text-muted"><?= e(substr($c['created_at'], 0, 16)) ?></small>
  </div>
  <div style="white-space: pre-line;"><?= e($c['body']) ?></div>
  <?php if (Comment::canDelete($user, $c, $post)): ?>
    <form method="post" action="/comments/<?= (int)$c['id'] ?>/delete" class="mt-1" onsubmit="return confirm('Delete this comment?')">
      <?= Csrf::field() ?><button class="btn btn-link btn-sm text-danger p-0">Delete</button>
    </form>
  <?php endif; ?>
</div>
