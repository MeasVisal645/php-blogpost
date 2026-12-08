<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Post;

final class ApiController
{
    /** Live search returns the rendered list as JSON. */
    public function search(array $p = []): void
    {
        $filters = PostController::filters();
        $result = Post::search($filters, (int)($_GET['page'] ?? 1));
        json_response([
            'ok' => true,
            'total' => $result['total'],
            'html' => view('posts/_list', ['result' => $result, 'filters' => $filters], false),
        ]);
    }

    public function feed(array $p = []): void
    {
        $result = Post::search([], 1, 10);
        json_response(['ok' => true, 'data' => array_map(static fn(array $r): array => [
            'title' => $r['title'],
            'slug' => $r['slug'],
            'excerpt' => $r['excerpt'],
            'author' => $r['author_name'],
            'category' => $r['category_name'],
            'published' => $r['created_at'],
            'url' => '/post/' . $r['slug'],
        ], $result['items'])]);
    }
}
