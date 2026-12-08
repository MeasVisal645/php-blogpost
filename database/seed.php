<?php
declare(strict_types=1);

require dirname(__DIR__) . '/src/bootstrap.php';

use App\Database;

$pdo = Database::pdo();
$pdo->exec('PRAGMA foreign_keys = OFF');
foreach (['post_tag', 'comments', 'posts', 'tags', 'categories', 'users'] as $t) {
    $pdo->exec("DELETE FROM {$t}");
}
$pdo->exec("DELETE FROM sqlite_sequence");
$pdo->exec('PRAGMA foreign_keys = ON');

$hash = password_hash('password', PASSWORD_DEFAULT);
$user = $pdo->prepare('INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)');
foreach ([
    ['Admin', 'admin@example.com', 'admin'],
    ['Visal Author', 'visal@example.com', 'author'],
    ['Bob Author', 'bob@example.com', 'author'],
    ['Rita Reader', 'reader@example.com', 'reader'],
] as [$n, $e, $r]) {
    $user->execute([$n, $e, $hash, $r]);
}

$cat = $pdo->prepare('INSERT INTO categories (name, slug) VALUES (?, ?)');
foreach (['PHP', 'Web Design', 'Databases', 'Career'] as $c) {
    $cat->execute([$c, slugify($c)]);
}
$tag = $pdo->prepare('INSERT INTO tags (name, slug) VALUES (?, ?)');
foreach (['security', 'beginner', 'ajax', 'tips', 'sql', 'css', 'tutorial', 'opinion'] as $t) {
    $tag->execute([$t, slugify($t)]);
}

$body = "This is a sample article written for the demo data. It has several sentences so the search box has something to find.\n\n"
      . "A second paragraph explains **why** the topic matters and shows an *italic* word. Try searching for it!\n\n"
      . "A third paragraph wraps up with a short conclusion and a call to action.";

$posts = [
    // [author, category, title, excerpt, status, [tag ids]]
    [2, 1, 'Getting started with PHP 8', 'Install PHP, run the built-in server and write your first script.', 'published', [2, 7]],
    [2, 1, 'Password hashing done right', 'Why password_hash() beats MD5 every single time.', 'published', [1, 4]],
    [2, 1, 'Preventing SQL injection with PDO', 'Prepared statements explained with a real example.', 'published', [1, 5]],
    [3, 2, 'A responsive grid with Bootstrap 5', 'Twelve columns, five breakpoints, zero headaches.', 'published', [6, 2]],
    [3, 2, 'CSS tips for cleaner layouts', 'Five small CSS habits that pay off.', 'published', [6, 4]],
    [3, 3, 'SQLite vs MySQL for small projects', 'When a single file database is all you need.', 'published', [5, 8]],
    [2, 1, 'Live search with fetch()', 'Build search-as-you-type without a framework.', 'published', [3, 7]],
    [3, 4, 'How to prepare for a junior developer interview', 'What interviewers really look for.', 'published', [4, 8]],
    [2, 3, 'Designing many-to-many relations', 'Pivot tables, foreign keys and cascading deletes.', 'published', [5, 7]],
    [2, 1, 'Draft: CSRF tokens explained', 'Work in progress — not public yet.', 'draft', [1]],
    [3, 2, 'Draft: dark mode with CSS variables', 'Work in progress — not public yet.', 'draft', [6]],
];
$insPost = $pdo->prepare('INSERT INTO posts (user_id, category_id, title, slug, excerpt, body, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
$insTag = $pdo->prepare('INSERT INTO post_tag (post_id, tag_id) VALUES (?, ?)');
foreach ($posts as $i => [$author, $category, $title, $excerpt, $status, $tagIds]) {
    $insPost->execute([$author, $category, $title, slugify($title), $excerpt, $body, $status, date('Y-m-d H:i:s', time() - ($i * 86400))]);
    $pid = (int)$pdo->lastInsertId();
    foreach ($tagIds as $tid) {
        $insTag->execute([$pid, $tid]);
    }
}

$com = $pdo->prepare('INSERT INTO comments (post_id, user_id, body) VALUES (?, ?, ?)');
$com->execute([1, 4, 'Great introduction, thank you!']);
$com->execute([1, 3, 'Nice and clear. Looking forward to more.']);
$com->execute([2, 4, 'Finally someone says it: never use MD5.']);
$com->execute([3, 4, 'The prepared statement example helped me a lot.']);

echo "Seeded: 4 users, 4 categories, 8 tags, " . count($posts) . " posts, 4 comments.\n";
echo "Login with admin@example.com / visal@example.com / bob@example.com / reader@example.com — password: password\n";
