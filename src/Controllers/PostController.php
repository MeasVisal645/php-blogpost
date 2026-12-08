<?php
declare(strict_types=1);

namespace App\Controllers;

use App\{Auth, Comment, Post, Taxonomy, Upload};

final class PostController
{
    public function index(array $p = []): void
    {
        $filters = self::filters();
        $result = Post::search($filters, (int)($_GET['page'] ?? 1));
        echo view('posts/index', [
            'title' => 'Latest posts',
            'result' => $result,
            'filters' => $filters,
            'categories' => Taxonomy::all('categories'),
            'tags' => Taxonomy::all('tags'),
        ]);
    }

    public function show(array $p): void
    {
        $post = Post::findBySlug($p['slug']);
        if (!$post || ($post['status'] !== 'published' && !Post::canEdit(Auth::user(), $post))) {
            abort(404, 'Post not found.');
        }
        echo view('posts/show', [
            'title' => $post['title'],
            'post' => $post,
            'tags' => Post::tags((int)$post['id']),
            'comments' => Comment::forPost((int)$post['id']),
            'user' => Auth::user(),
        ]);
    }

    public function dashboard(array $p = []): void
    {
        $user = $this->requireWriter();
        $filters = ['include_drafts' => true, 'q' => $_GET['q'] ?? ''];
        if ($user['role'] === 'author') {
            $filters['user_id'] = $user['id'];
        }
        echo view('posts/dashboard', [
            'title' => 'Dashboard',
            'result' => Post::search($filters, (int)($_GET['page'] ?? 1), 10),
            'q' => $filters['q'],
        ]);
    }

    public function create(array $p = []): void
    {
        $this->requireWriter();
        echo view('posts/form', $this->formData('New post', [], [], []));
    }

    public function store(array $p = []): void
    {
        $user = $this->requireWriter();
        $errors = Post::validate($_POST);
        [$cover, $uploadError] = Upload::storeCover($_FILES['cover_image'] ?? null, UPLOAD_DIR);
        if ($uploadError) {
            $errors['cover_image'] = $uploadError;
        }
        if ($errors) {
            Upload::delete($cover, UPLOAD_DIR);
            http_response_code(422);
            echo view('posts/form', $this->formData('New post', $_POST, $errors, array_map('intval', (array)($_POST['tags'] ?? []))));
            return;
        }
        Post::create((int)$user['id'], $_POST, (array)($_POST['tags'] ?? []), $cover);
        flash('success', 'Post created.');
        redirect('/dashboard');
    }

    public function edit(array $p): void
    {
        $post = $this->ownedPost((int)$p['id']);
        $tagIds = array_map(static fn($t) => (int)$t['id'], Post::tags((int)$post['id']));
        echo view('posts/form', $this->formData('Edit post', $post, [], $tagIds, $post));
    }

    public function update(array $p): void
    {
        $post = $this->ownedPost((int)$p['id']);
        $errors = Post::validate($_POST);
        [$cover, $uploadError] = Upload::storeCover($_FILES['cover_image'] ?? null, UPLOAD_DIR);
        if ($uploadError) {
            $errors['cover_image'] = $uploadError;
        }
        if ($errors) {
            Upload::delete($cover, UPLOAD_DIR);
            http_response_code(422);
            echo view('posts/form', $this->formData('Edit post', $_POST, $errors, array_map('intval', (array)($_POST['tags'] ?? [])), $post));
            return;
        }
        Post::update((int)$post['id'], $_POST, (array)($_POST['tags'] ?? []), $cover);
        if ($cover !== null) {
            Upload::delete($post['cover_image'], UPLOAD_DIR);   // remove the replaced file
        }
        flash('success', 'Post updated.');
        redirect('/dashboard');
    }

    public function destroy(array $p): void
    {
        $post = $this->ownedPost((int)$p['id']);
        Post::delete((int)$post['id']);
        Upload::delete($post['cover_image'], UPLOAD_DIR);
        flash('success', 'Post deleted.');
        redirect('/dashboard');
    }

    public static function filters(): array
    {
        return [
            'q' => (string)($_GET['q'] ?? ''),
            'category' => (string)($_GET['category'] ?? ''),
            'tag' => (string)($_GET['tag'] ?? ''),
        ];
    }

    private function requireWriter(): array
    {
        $user = Auth::user();
        if ($user === null) {
            flash('warning', 'Please log in first.');
            redirect('/login');
        }
        if (!in_array($user['role'], ['author', 'admin'], true)) {
            abort(403, 'Only authors and admins can write posts.');
        }
        return $user;
    }

    private function ownedPost(int $id): array
    {
        $this->requireWriter();
        $post = Post::find($id);
        if (!$post) {
            abort(404, 'Post not found.');
        }
        if (!Post::canEdit(Auth::user(), $post)) {
            abort(403, 'You can only change your own posts.');
        }
        return $post;
    }

    private function formData(string $title, array $values, array $errors, array $tagIds, ?array $post = null): array
    {
        return [
            'title' => $title,
            'values' => $values,
            'errors' => $errors,
            'selectedTags' => $tagIds,
            'post' => $post,
            'categories' => Taxonomy::all('categories'),
            'tags' => Taxonomy::all('tags'),
        ];
    }
}
