<?php
declare(strict_types=1);

namespace App;

final class Auth
{
    private static ?array $cached = null;

    public static function user(): ?array
    {
        $id = $_SESSION['user_id'] ?? null;
        if ($id === null) {
            return null;
        }
        if (self::$cached === null || (int)self::$cached['id'] !== (int)$id) {
            $stmt = Database::pdo()->prepare('SELECT id, name, email, role FROM users WHERE id = :id');
            $stmt->execute(['id' => $id]);
            self::$cached = $stmt->fetch() ?: null;
        }
        return self::$cached;
    }

    public static function is(string ...$roles): bool
    {
        $u = self::user();
        return $u !== null && in_array($u['role'], $roles, true);
    }

    public static function register(array $in): array
    {
        $errors = Validator::validate($in, [
            'name'     => 'required|min:2|max:60',
            'email'    => 'required|email|max:120',
            'password' => 'required|min:8|max:100',
            'role'     => 'required|in:reader,author',
        ]);
        if (($in['password'] ?? '') !== ($in['password_confirm'] ?? '')) {
            $errors['password_confirm'] = 'Passwords do not match.';
        }
        $pdo = Database::pdo();
        if (!isset($errors['email'])) {
            $stmt = $pdo->prepare('SELECT 1 FROM users WHERE email = :e');
            $stmt->execute(['e' => strtolower(trim($in['email']))]);
            if ($stmt->fetchColumn()) {
                $errors['email'] = 'That email is already registered.';
            }
        }
        if ($errors) {
            return [$errors, null];
        }
        $stmt = $pdo->prepare('INSERT INTO users (name, email, password_hash, role) VALUES (:n, :e, :p, :r)');
        $stmt->execute([
            'n' => trim($in['name']),
            'e' => strtolower(trim($in['email'])),
            'p' => password_hash($in['password'], PASSWORD_DEFAULT),
            'r' => $in['role'],
        ]);
        return [[], (int)$pdo->lastInsertId()];
    }

    public static function attempt(string $email, string $password): bool
    {
        $stmt = Database::pdo()->prepare('SELECT id, password_hash FROM users WHERE email = :e');
        $stmt->execute(['e' => strtolower(trim($email))]);
        $row = $stmt->fetch();
        if (!$row || !password_verify($password, $row['password_hash'])) {
            return false;
        }
        self::login((int)$row['id']);
        return true;
    }

    public static function login(int $id): void
    {
        if (PHP_SAPI !== 'cli') {
            session_regenerate_id(true);
        }
        $_SESSION['user_id'] = $id;
        self::$cached = null;
    }

    public static function logout(): void
    {
        $_SESSION = [];
        self::$cached = null;
        if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
    }
}
