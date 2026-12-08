<?php
declare(strict_types=1);

// With `php -S ... public/index.php`, let the server deliver real files (css, js, uploads) itself.
if (PHP_SAPI === 'cli-server') {
    $file = __DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if (is_file($file) && !str_ends_with($file, '.php')) {
        return false;
    }
}

require dirname(__DIR__) . '/src/bootstrap.php';

use App\Controllers\{AdminController, ApiController, AuthController, CommentController, PostController};
use App\Csrf;

$routes = [
    ['GET',  '#^/$#',                                   [PostController::class, 'index']],
    ['GET',  '#^/post/(?<slug>[a-z0-9-]+)$#',           [PostController::class, 'show']],
    ['GET',  '#^/register$#',                           [AuthController::class, 'showRegister']],
    ['POST', '#^/register$#',                           [AuthController::class, 'register']],
    ['GET',  '#^/login$#',                              [AuthController::class, 'showLogin']],
    ['POST', '#^/login$#',                              [AuthController::class, 'login']],
    ['POST', '#^/logout$#',                             [AuthController::class, 'logout']],
    ['GET',  '#^/dashboard$#',                          [PostController::class, 'dashboard']],
    ['GET',  '#^/posts/create$#',                       [PostController::class, 'create']],
    ['POST', '#^/posts$#',                              [PostController::class, 'store']],
    ['GET',  '#^/posts/(?<id>\d+)/edit$#',              [PostController::class, 'edit']],
    ['POST', '#^/posts/(?<id>\d+)/update$#',            [PostController::class, 'update']],
    ['POST', '#^/posts/(?<id>\d+)/delete$#',            [PostController::class, 'destroy']],
    ['POST', '#^/posts/(?<id>\d+)/comments$#',          [CommentController::class, 'store']],
    ['POST', '#^/comments/(?<id>\d+)/delete$#',         [CommentController::class, 'destroy']],
    ['GET',  '#^/api/search$#',                         [ApiController::class, 'search']],
    ['GET',  '#^/api/posts$#',                          [ApiController::class, 'feed']],
    ['GET',  '#^/admin$#',                              [AdminController::class, 'index']],
    ['POST', '#^/admin/(?<table>categories|tags)$#',    [AdminController::class, 'createTerm']],
    ['POST', '#^/admin/(?<table>categories|tags)/(?<id>\d+)/delete$#', [AdminController::class, 'deleteTerm']],
    ['POST', '#^/admin/users/(?<id>\d+)/role$#',        [AdminController::class, 'setRole']],
];

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$path = rtrim((string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/') ?: '/';

// CSRF protection for EVERY state-changing request (form field or X-CSRF-Token header for fetch()).
if ($method === 'POST') {
    $token = $_POST['_csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
    if (!Csrf::verify(is_string($token) ? $token : null)) {
        abort(419, 'Invalid or missing CSRF token. Reload the page and try again.');
    }
}

foreach ($routes as [$m, $pattern, [$class, $action]]) {
    if ($m === $method && preg_match($pattern, $path, $matches)) {
        $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
        (new $class())->$action($params);
        exit;
    }
}
abort(404, 'Page not found.');
