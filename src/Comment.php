<?php
declare(strict_types=1);

namespace App;

final class Comment
{
    public static function forPost(int $postId): array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT c.*, u.name AS author_name FROM comments c JOIN users u ON u.id = c.user_id
             WHERE c.post_id = :p ORDER BY c.created_at ASC, c.id ASC'
        );
        $stmt->execute(['p' => $postId]);
        return $stmt->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT c.*, u.name AS author_name FROM comments c JOIN users u ON u.id = c.user_id WHERE c.id = :id'
        );
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public static function create(int $postId, int $userId, string $body): array
    {
        $errors = Validator::validate(['body' => $body], ['body' => 'required|min:2|max:1000']);
        if ($errors) {
            return [$errors, null];
        }
        $pdo = Database::pdo();
        $pdo->prepare('INSERT INTO comments (post_id, user_id, body) VALUES (:p, :u, :b)')
            ->execute(['p' => $postId, 'u' => $userId, 'b' => trim($body)]);
        return [[], self::find((int)$pdo->lastInsertId())];
    }

    public static function delete(int $id): void
    {
        Database::pdo()->prepare('DELETE FROM comments WHERE id = :id')->execute(['id' => $id]);
    }

    public static function canDelete(?array $user, array $comment, array $post): bool
    {
        if ($user === null) {
            return false;
        }
        return $user['role'] === 'admin'
            || (int)$comment['user_id'] === (int)$user['id']
            || (int)$post['user_id'] === (int)$user['id'];
    }
}
