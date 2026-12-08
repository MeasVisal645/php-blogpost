<?php
declare(strict_types=1);

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

function flash(?string $type = null, ?string $message = null): ?array
{
    if ($type !== null && $message !== null) {
        $_SESSION['flash'] = ['type' => $type, 'message' => $message];
        return null;
    }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}


function view(string $name, array $data = [], bool $layout = true): string
{
    $render = static function (string $__file, array $__data): string {
        extract($__data, EXTR_SKIP);
        ob_start();
        require $__file;
        return (string)ob_get_clean();
    };
    $content = $render(dirname(__DIR__) . "/views/{$name}.php", $data);
    if (!$layout) {
        return $content;
    }
    return $render(dirname(__DIR__) . '/views/layout.php', $data + ['content' => $content]);
}

function json_response(array $payload, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function wants_json(): bool
{
    return str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');
}

function abort(int $code, string $message = ''): never
{
    http_response_code($code);
    if (wants_json()) {
        json_response(['ok' => false, 'error' => $message ?: "HTTP {$code}"], $code);
    }
    echo view('error', ['code' => $code, 'message' => $message, 'title' => (string)$code]);
    exit;
}

function slugify(string $text): string
{
    $text = strtolower(trim(preg_replace('/[^A-Za-z0-9]+/', '-', $text) ?? '', '-'));
    return $text !== '' ? $text : 'item';
}
