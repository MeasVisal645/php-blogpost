<?php
declare(strict_types=1);

/**
 * Dependency-free test runner:  php tests/run.php
 * Every test gets a fresh in-memory SQLite database.
 */
putenv('DB_PATH=:memory:');
require dirname(__DIR__) . '/src/bootstrap.php';

use App\{Auth, Comment, Csrf, Database, Post, Taxonomy, Text, Upload, Validator};

$tests = [];
function test(string $name, callable $fn): void { global $tests; $tests[$name] = $fn; }
function check(bool $cond, string $msg = 'assertion failed'): void { if (!$cond) { throw new RuntimeException($msg); } }
function same(mixed $a, mixed $b, string $msg = ''): void { check($a === $b, $msg ?: 'expected ' . var_export($b, true) . ', got ' . var_export($a, true)); }

function makeUser(string $role, string $email): int
{
    $pdo = Database::pdo();
    $pdo->prepare('INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)')
        ->execute([ucfirst($role), $email, password_hash('secret123', PASSWORD_DEFAULT), $role]);
    return (int)$pdo->lastInsertId();
}
function makePost(int $uid, string $title, string $status = 'published', array $tags = [], ?int $cat = null): int
{
    return Post::create($uid, ['title' => $title, 'body' => str_repeat('Lorem ipsum body. ', 5), 'status' => $status, 'category_id' => $cat ?? ''], $tags, null);
}
function user(int $id, string $role): array { return ['id' => $id, 'role' => $role]; }

// ---------- authentication ----------
test('registration stores a hashed password, never plain text', function () {
    [$errors, $id] = Auth::register(['name' => 'Ann', 'email' => 'ann@x.com', 'password' => 'supersecret', 'password_confirm' => 'supersecret', 'role' => 'author']);
    same($errors, []);
    $hash = Database::pdo()->query("SELECT password_hash FROM users WHERE id = {$id}")->fetchColumn();
    check($hash !== 'supersecret' && str_starts_with($hash, '$'), 'password must be hashed');
    check(password_verify('supersecret', $hash));
});

test('registration validates input and refuses the admin role', function () {
    [$e] = Auth::register(['name' => '', 'email' => 'nope', 'password' => 'short', 'password_confirm' => 'x', 'role' => 'admin']);
    foreach (['name', 'email', 'password', 'password_confirm', 'role'] as $f) {
        check(isset($e[$f]), "expected an error for {$f}");
    }
});

test('duplicate email is rejected and creates no row', function () {
    $in = ['name' => 'Ann', 'email' => 'ann@x.com', 'password' => 'supersecret', 'password_confirm' => 'supersecret', 'role' => 'reader'];
    Auth::register($in);
    [$e, $id] = Auth::register($in);
    check(isset($e['email']) && $id === null);
    same((int)Database::pdo()->query('SELECT COUNT(*) FROM users')->fetchColumn(), 1);
});

test('login works with the right password and fails with the wrong one', function () {
    makeUser('reader', 'r@x.com');
    check(!Auth::attempt('r@x.com', 'wrong-pass'));
    check(Auth::attempt('r@x.com', 'secret123'));
    same(Auth::user()['email'], 'r@x.com');
    Auth::logout();
    same(Auth::user(), null);
});

// ---------- posts, search, relations ----------
test('guests only ever see published posts', function () {
    $a = makeUser('author', 'a@x.com');
    makePost($a, 'Public one');
    makePost($a, 'Secret draft', 'draft');
    $r = Post::search([]);
    same($r['total'], 1);
    same($r['items'][0]['title'], 'Public one');
    same(Post::search(['include_drafts' => true])['total'], 2);
});

test('search by term, category and tag (one-to-many + many-to-many)', function () {
    $a = makeUser('author', 'a@x.com');
    [, $php] = Taxonomy::create('categories', 'PHP');
    [, $css] = Taxonomy::create('categories', 'CSS');
    [, $sec] = Taxonomy::create('tags', 'security');
    [, $fun] = Taxonomy::create('tags', 'fun');
    makePost($a, 'Hashing passwords', 'published', [$sec], $php);
    makePost($a, 'Flexbox tricks', 'published', [$fun], $css);
    makePost($a, 'Sanitising output', 'published', [$sec, $fun], $php);
    same(Post::search(['q' => 'flex'])['total'], 1);
    same(Post::search(['category' => 'php'])['total'], 2);
    same(Post::search(['tag' => 'security'])['total'], 2);
    same(Post::search(['tag' => 'fun', 'category' => 'php'])['total'], 1);
    same(count(Post::tags((int)Post::search(['q' => 'Sanitising'])['items'][0]['id'])), 2);
});

test('SQL-injection payloads in search are treated as plain text', function () {
    $a = makeUser('author', 'a@x.com');
    makePost($a, 'Normal post');
    foreach (["' OR 1=1 --", "'; DROP TABLE posts; --", '" OR ""="'] as $payload) {
        same(Post::search(['q' => $payload])['total'], 0, "payload leaked rows: {$payload}");
        same(Post::search(['category' => $payload, 'tag' => $payload])['total'], 0);
    }
    same(Post::search([])['total'], 1, 'posts table must still exist');
});

test('LIKE wildcards typed by the user are escaped', function () {
    $a = makeUser('author', 'a@x.com');
    makePost($a, 'Plain title');
    same(Post::search(['q' => '%'])['total'], 0);
    same(Post::search(['q' => '_____'])['total'], 0);
});

test('post validation rejects bad input; valid input passes', function () {
    check(count(Post::validate(['title' => 'ab', 'body' => 'short', 'status' => 'hacked'])) === 3);
    same(Post::validate(['title' => 'A good title', 'body' => str_repeat('x', 30), 'status' => 'draft']), []);
    check(isset(Post::validate(['title' => 'A good title', 'body' => str_repeat('x', 30), 'status' => 'draft', 'category_id' => '999'])['category_id']));
});

test('updating a post re-syncs its tags', function () {
    $a = makeUser('author', 'a@x.com');
    [, $t1] = Taxonomy::create('tags', 'one');
    [, $t2] = Taxonomy::create('tags', 'two');
    $id = makePost($a, 'Taggy post', 'published', [$t1]);
    Post::update($id, ['title' => 'Taggy post', 'body' => str_repeat('b', 30), 'status' => 'published'], [$t2], null);
    $names = array_column(Post::tags($id), 'name');
    same($names, ['two']);
});

test('deleting a category keeps posts (category becomes NULL)', function () {
    $a = makeUser('author', 'a@x.com');
    [, $c] = Taxonomy::create('categories', 'Temp');
    $id = makePost($a, 'Orphan', 'published', [], $c);
    Taxonomy::delete('categories', $c);
    same(Post::find($id)['category_id'], null);
});

// ---------- authorization ----------
test('authors edit only their own posts; admin edits all; readers and guests none', function () {
    $alice = makeUser('author', 'alice@x.com');
    $bob = makeUser('author', 'bob@x.com');
    $admin = makeUser('admin', 'admin@x.com');
    $reader = makeUser('reader', 'rita@x.com');
    $post = Post::find(makePost($alice, 'Alice post'));
    check(Post::canEdit(user($alice, 'author'), $post), 'owner may edit');
    check(!Post::canEdit(user($bob, 'author'), $post), 'other author must be refused');
    check(Post::canEdit(user($admin, 'admin'), $post), 'admin may edit');
    check(!Post::canEdit(user($reader, 'reader'), $post), 'reader must be refused');
    check(!Post::canEdit(null, $post), 'guest must be refused');
});

// ---------- comments ----------
test('comments are validated, stored and deletable only by the right people', function () {
    $alice = makeUser('author', 'alice@x.com');
    $rita = makeUser('reader', 'rita@x.com');
    $eve = makeUser('reader', 'eve@x.com');
    $admin = makeUser('admin', 'admin@x.com');
    $pid = makePost($alice, 'Commentable');
    [$err] = Comment::create($pid, $rita, ' ');
    check(isset($err['body']), 'blank comment must fail');
    [$err, $c] = Comment::create($pid, $rita, 'Nice post!');
    same($err, []);
    same(count(Comment::forPost($pid)), 1);
    $post = Post::find($pid);
    check(Comment::canDelete(user($rita, 'reader'), $c, $post), 'comment author');
    check(Comment::canDelete(user($alice, 'author'), $c, $post), 'post author');
    check(Comment::canDelete(user($admin, 'admin'), $c, $post), 'admin');
    check(!Comment::canDelete(user($eve, 'reader'), $c, $post), 'stranger must be refused');
});

// ---------- security helpers ----------
test('CSRF check rejects missing and wrong tokens, accepts the session token', function () {
    $_SESSION = [];
    $token = Csrf::token();
    check(Csrf::verify($token));
    check(!Csrf::verify(null));
    check(!Csrf::verify('forged'));
    check(!Csrf::verify(''));
});

test('output formatter escapes HTML but keeps simple formatting', function () {
    $html = Text::render("<script>alert(1)</script>\n\n**bold** and *it*");
    check(!str_contains($html, '<script>'), 'script tag must be escaped');
    check(str_contains($html, '&lt;script&gt;'));
    check(str_contains($html, '<strong>bold</strong>') && str_contains($html, '<em>it</em>'));
    same(substr_count($html, '<p>'), 2);
    same(e('<b onclick="x">'), '&lt;b onclick=&quot;x&quot;&gt;');
});

test('upload validation rejects PHP files, fake images and oversized files; accepts a real PNG', function () {
    $php = tempnam(sys_get_temp_dir(), 'up');
    file_put_contents($php, '<?php echo "pwned";');
    check(Upload::validate(UPLOAD_ERR_OK, filesize($php), $php) !== null, '.php content must be refused');

    $fake = tempnam(sys_get_temp_dir(), 'up');   // text pretending to be an image is refused
    file_put_contents($fake, 'just plain text, not an image');
    check(Upload::validate(UPLOAD_ERR_OK, filesize($fake), $fake) !== null, 'non-image must be refused');

    check(Upload::validate(UPLOAD_ERR_OK, Upload::MAX_BYTES + 1, $php) !== null, 'oversized must be refused');
    check(Upload::validate(UPLOAD_ERR_INI_SIZE, 0, $php) !== null);

    $png = tempnam(sys_get_temp_dir(), 'up');
    file_put_contents($png, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='));
    same(Upload::validate(UPLOAD_ERR_OK, filesize($png), $png), null);
    array_map('unlink', [$php, $fake, $png]);
});

test('validator rules', function () {
    $e = Validator::validate(['a' => '', 'b' => 'x', 'c' => 'bad', 'd' => 'z'], ['a' => 'required', 'b' => 'min:3', 'c' => 'email', 'd' => 'in:x,y']);
    same(array_keys($e), ['a', 'b', 'c', 'd']);
});

// ---------- run ----------
$passed = 0;
$failed = 0;
foreach ($tests as $name => $fn) {
    Database::reset();
    $_SESSION = [];
    try {
        $fn();
        echo "  \033[32m✓\033[0m {$name}\n";
        $passed++;
    } catch (Throwable $t) {
        echo "  \033[31m✗\033[0m {$name}\n      " . $t->getMessage() . ' (' . basename($t->getFile()) . ':' . $t->getLine() . ")\n";
        $failed++;
    }
}
echo "\nTests: {$passed} passed, {$failed} failed\n";
exit($failed > 0 ? 1 : 0);
