<?php
use App\{Auth, Csrf};
$authUser = Auth::user();
$flash = flash();
?><!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="<?= e(Csrf::token()) ?>">
  <title><?= e($title ?? 'PHP Blog') ?> · PHP Blog</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="/assets/style.css" rel="stylesheet">
</head>
<body class="bg-body-tertiary">
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
  <div class="container">
    <a class="navbar-brand fw-bold" href="/">✍️ PHP Blog</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="nav">
      <ul class="navbar-nav me-auto">
        <li class="nav-item"><a class="nav-link" href="/">Home</a></li>
        <?php if ($authUser && in_array($authUser['role'], ['author', 'admin'], true)): ?>
          <li class="nav-item"><a class="nav-link" href="/dashboard">Dashboard</a></li>
          <li class="nav-item"><a class="nav-link" href="/posts/create">New post</a></li>
        <?php endif; ?>
        <?php if ($authUser && $authUser['role'] === 'admin'): ?>
          <li class="nav-item"><a class="nav-link" href="/admin">Admin</a></li>
        <?php endif; ?>
      </ul>
      <ul class="navbar-nav align-items-lg-center gap-lg-2">
        <?php if ($authUser): ?>
          <li class="nav-item text-light small me-lg-2"><?= e($authUser['name']) ?> <span class="badge text-bg-secondary"><?= e($authUser['role']) ?></span></li>
          <li class="nav-item">
            <form method="post" action="/logout" class="d-inline"><?= Csrf::field() ?>
              <button class="btn btn-outline-light btn-sm">Log out</button></form>
          </li>
        <?php else: ?>
          <li class="nav-item"><a class="nav-link" href="/login">Log in</a></li>
          <li class="nav-item"><a class="btn btn-warning btn-sm" href="/register">Register</a></li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>
<main class="container py-4">
  <?php if ($flash): ?>
    <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show" role="alert">
      <?= e($flash['message']) ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
  <?php endif; ?>
  <?= $content ?>
</main>
<footer class="container text-center text-muted small py-4">PHP Blog · capstone project (Topic B)</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="/assets/app.js"></script>
</body>
</html>
