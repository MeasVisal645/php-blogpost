<?php
declare(strict_types=1);

namespace App;

final class Post
{
    public const PER_PAGE = 6;

    private const BASE = 'SELECT p.*, u.name AS author_name, c.name AS category_name, c.slug AS category_slug,
        (SELECT COUNT(*) FROM comments cm WHERE cm.post_id = p.id) AS comment_count
        FROM posts p
        JOIN users u ON u.id = p.user_id
        LEFT JOIN categories c ON c.id = p.category_id';

    public static function search(array $f, int $page = 1, int $perPage = self::PER_PAGE): array
    {
        $where = [];
        $params = [];

        if (empty($f['include_drafts'])) {
            $where[] = "p.status = 'published'";
        }
        if (!empty($f['user_id'])) {
            $where[] = 'p.user_id = :uid';
            $params['uid'] = (int)$f['user_id'];
        }
        $q = trim((string)($f['q'] ?? ''));
        if ($q !== '') {
            $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q) . '%';
            $where[] = "(p.title LIKE :q ESCAPE '\\' OR p.excerpt LIKE :q ESCAPE '\\' OR p.body LIKE :q ESCAPE '\\')";
            $params['q'] = $like;
        }
        if (!empty($f['category'])) {
            $where[] = 'c.slug = :cat';
            $params['cat'] = (string)$f['category'];
        }
        if (!empty($f['tag'])) {
            $where[] = 'EXISTS (SELECT 1 FROM post_tag pt JOIN tags t ON t.id = pt.tag_id WHERE pt.post_id = p.id AND t.slug = :tag)';
            $params['tag'] = (string)$f['tag'];
        }
        $w = $where ? ' WHERE ' . implode(' AND ', $where) : '';
        $pdo = Database::pdo();

        $count = $pdo->prepare('SELECT COUNT(*) FROM posts p LEFT JOIN categories c ON c.id = p.category_id' . $w);
        $count->execute($params);
        $total = (int)$count->fetchColumn();

        $pages = max(1, (int)ceil($total / $perPage));
        $page = min(max(1, $page), $pages);
        $stmt = $pdo->prepare(self::BASE . $w . ' ORDER BY p.created_at DESC, p.id DESC LIMIT :lim OFFSET :off');
        foreach ($params as $k => $v) {
            $stmt->bindValue(':' . $k, $v);
        }
        $stmt->bindValue(':lim', $perPage, \PDO::PARAM_INT);
        $stmt->bindValue(':off', ($page - 1) * $perPage, \PDO::PARAM_INT);
        $stmt->execute();

        return ['items' => $stmt->fetchAll(), 'total' => $total, 'pages' => $pages, 'page' => $page];
    }

    public static function findBySlug(string $slug): ?array
    {
        $stmt = Database::pdo()->prepare(self::BASE . ' WHERE p.slug = :s');
        $stmt->execute(['s' => $slug]);
        return $stmt->fetch() ?: null;
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::pdo()->prepare(self::BASE . ' WHERE p.id = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public static function tags(int $postId): array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT t.* FROM tags t JOIN post_tag pt ON pt.tag_id = t.id WHERE pt.post_id = :id ORDER BY t.name'
        );
        $stmt->execute(['id' => $postId]);
        return $stmt->fetchAll();
    }

    public static function validate(array $in): array
    {
        $errors = Validator::validate($in, [
            'title'   => 'required|min:3|max:150',
            'excerpt' => 'max:300',
            'body'    => 'required|min:20',
            'status'  => 'required|in:draft,published',
        ]);
        $cat = (string)($in['category_id'] ?? '');
        if ($cat !== '') {
            $stmt = Database::pdo()->prepare('SELECT 1 FROM categories WHERE id = :id');
            $stmt->execute(['id' => (int)$cat]);
            if (!$stmt->fetchColumn()) {
                $errors['category_id'] = 'Unknown category.';
            }
        }
        return $errors;
    }

    public static function create(int $userId, array $in, array $tagIds, ?string $cover): int
    {
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $pdo->prepare(
                'INSERT INTO posts (user_id, category_id, title, slug, excerpt, body, cover_image, status)
                 VALUES (:u, :c, :t, :s, :x, :b, :i, :st)'
            )->execute([
                'u' => $userId,
                'c' => ($in['category_id'] ?? '') !== '' ? (int)$in['category_id'] : null,
                't' => trim($in['title']),
                's' => self::uniqueSlug(trim($in['title'])),
                'x' => trim((string)($in['excerpt'] ?? '')),
                'b' => trim($in['body']),
                'i' => $cover,
                'st' => $in['status'],
            ]);
            $id = (int)$pdo->lastInsertId();
            self::syncTags($id, $tagIds);
            $pdo->commit();
            return $id;
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    public static function update(int $id, array $in, array $tagIds, ?string $cover): void
    {
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $sql = 'UPDATE posts SET category_id = :c, title = :t, excerpt = :x, body = :b, status = :st,
                    updated_at = CURRENT_TIMESTAMP' . ($cover !== null ? ', cover_image = :i' : '') . ' WHERE id = :id';
            $params = [
                'c' => ($in['category_id'] ?? '') !== '' ? (int)$in['category_id'] : null,
                't' => trim($in['title']),
                'x' => trim((string)($in['excerpt'] ?? '')),
                'b' => trim($in['body']),
                'st' => $in['status'],
                'id' => $id,
            ];
            if ($cover !== null) {
                $params['i'] = $cover;
            }
            $pdo->prepare($sql)->execute($params);
            self::syncTags($id, $tagIds);
            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    public static function delete(int $id): void
    {
        Database::pdo()->prepare('DELETE FROM posts WHERE id = :id')->execute(['id' => $id]);
    }

    public static function canEdit(?array $user, array $post): bool
    {
        if ($user === null) {
            return false;
        }
        return $user['role'] === 'admin'
            || ($user['role'] === 'author' && (int)$post['user_id'] === (int)$user['id']);
    }

    private static function syncTags(int $postId, array $tagIds): void
    {
        $pdo = Database::pdo();
        $pdo->prepare('DELETE FROM post_tag WHERE post_id = :p')->execute(['p' => $postId]);
        $ins = $pdo->prepare('INSERT OR IGNORE INTO post_tag (post_id, tag_id)
                              SELECT :p, id FROM tags WHERE id = :t');   // ignores unknown tag ids
        foreach (array_unique(array_map('intval', $tagIds)) as $t) {
            $ins->execute(['p' => $postId, 't' => $t]);
        }
    }

    private static function uniqueSlug(string $title): string
    {
        $base = slugify($title);
        $slug = $base;
        $stmt = Database::pdo()->prepare('SELECT 1 FROM posts WHERE slug = :s');
        for ($i = 2; ; $i++) {
            $stmt->execute(['s' => $slug]);
            if (!$stmt->fetchColumn()) {
                return $slug;
            }
            $slug = "{$base}-{$i}";
        }
    }
}
