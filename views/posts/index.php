<div class="mb-4">
  <h1 class="h3 mb-3">Latest posts</h1>
  <form id="search-form" method="get" action="/" class="row g-2">
    <div class="col-12 col-md-5">
      <input type="search" class="form-control" id="search-q" name="q" placeholder="Search posts as you type…" value="<?= e($filters['q']) ?>" autocomplete="off" aria-label="Search">
    </div>
    <div class="col-6 col-md-3">
      <select class="form-select" name="category" aria-label="Category">
        <option value="">All categories</option>
        <?php foreach ($categories as $c): ?>
          <option value="<?= e($c['slug']) ?>" <?= $filters['category'] === $c['slug'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-6 col-md-2">
      <select class="form-select" name="tag" aria-label="Tag">
        <option value="">Any tag</option>
        <?php foreach ($tags as $t): ?>
          <option value="<?= e($t['slug']) ?>" <?= $filters['tag'] === $t['slug'] ? 'selected' : '' ?>>#<?= e($t['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-12 col-md-2 d-grid"><button class="btn btn-dark">Search</button></div>
  </form>
  <div id="search-status" class="small text-muted mt-2" aria-live="polite"></div>
</div>
<div id="results"><?= view('posts/_list', ['result' => $result, 'filters' => $filters], false) ?></div>
