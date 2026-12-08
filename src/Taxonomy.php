<?php
declare(strict_types=1);

namespace App;

/** Categories (one-to-many with posts) and tags (many-to-many via post_tag). */
final class Taxonomy
{
    public static function all(string $table): array
    {
        if (!in_array($table, ['categories', 'tags'], true)) {
            throw new \InvalidArgumentException('Bad table');
        }
        return Database::pdo()->query("SELECT * FROM {$table} ORDER BY name")->fetchAll();
    }

    public static function create(string $table, string $name): array
    {
        if (!in_array($table, ['categories', 'tags'], true)) {
            throw new \InvalidArgumentException('Bad table');
        }
        $errors = Validator::validate(['name' => $name], ['name' => 'required|min:2|max:40']);
        if ($errors) {
            return [$errors['name'], null];
        }
        $pdo = Database::pdo();
        $slug = slugify($name);
        $stmt = $pdo->prepare("SELECT 1 FROM {$table} WHERE slug = :s OR name = :n");
        $stmt->execute(['s' => $slug, 'n' => trim($name)]);
        if ($stmt->fetchColumn()) {
            return ['That name already exists.', null];
        }
        $pdo->prepare("INSERT INTO {$table} (name, slug) VALUES (:n, :s)")->execute(['n' => trim($name), 's' => $slug]);
        return [null, (int)$pdo->lastInsertId()];
    }

    public static function delete(string $table, int $id): void
    {
        if (!in_array($table, ['categories', 'tags'], true)) {
            throw new \InvalidArgumentException('Bad table');
        }
        Database::pdo()->prepare("DELETE FROM {$table} WHERE id = :id")->execute(['id' => $id]);
    }
}
